if (!window.WPPostGrid) window.WPPostGrid = {};

if (!window.WPPostGrid.escHTML) {
  window.WPPostGrid.escHTML = function escHTML(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  };
}

if (!window.WPPostGrid.safeURL) {
  window.WPPostGrid.safeURL = function safeURL(url) {
    try {
      const u = new URL(String(url), window.location.origin);
      if (u.protocol === 'http:' || u.protocol === 'https:') return u.toString();
    } catch (e) {}
    return '#';
  };
}

window.FPGAjaxRecovery = window.FPGAjaxRecovery || {};

window.FPGAjaxRecovery.isNonceExpired = function (xhr) {
  return xhr && String(xhr.responseText || '').trim() === '-1';
};

window.FPGAjaxRecovery.refreshNonce = function (callback, onFailure) {
  jQuery.ajax({
    type: 'POST',
    url: flexipostgridbuilder_params.ajax_url,
    data: {
      action: 'flexipostgridbuilder_refresh_nonce'
    },
    success: function (response) {
      if (response && response.success && response.data && response.data.security) {
        flexipostgridbuilder_params.security = response.data.security;

        if (typeof callback === 'function') {
          callback();
        }
      } else if (typeof onFailure === 'function') {
        onFailure();
      }
    },
    error: function () {
      if (typeof onFailure === 'function') onFailure();
    }
  });
};


function fpgRegisterGridFrontend() {
  if (!window.elementorFrontend || !elementorFrontend.hooks || fpgRegisterGridFrontend.hooks === elementorFrontend.hooks) return;
  fpgRegisterGridFrontend.hooks = elementorFrontend.hooks;
  const initializeGrid = function ($scope) {

    jQuery(document).ready(function ($) {

      // Handle expired WP session / nonce (Elementor safe)
      function fpgHandleExpiredSession(xhr) {
        const responseText = xhr && xhr.responseText ? String(xhr.responseText) : '';

        if (
          xhr.status === 401 ||
          xhr.status === 403 ||
          responseText === '-1' ||
          responseText.indexOf('wp-login.php') !== -1 ||
          responseText.indexOf('session has expired') !== -1
        ) {
          if (!window.fpgSessionReloading) {
            window.fpgSessionReloading = true;
            alert('Session expired. Editor will refresh.');
            window.location.reload();
          }
          return true;
        }

        return false;
      }

      $scope.find('.blog-grid-filter').each(function () {

        modifyGridStructure(); //Run on initial load

        const $this = $(this);
        const postsContainer = $this.find('.blog-posts-container');
        const inEditor = typeof elementorFrontend.isEditMode === 'function' && elementorFrontend.isEditMode();
        if (!postsContainer.length || (!inEditor && postsContainer.data('fpg-initialized'))) return;
        if (!inEditor) postsContainer.data('fpg-initialized', true);

        // Apply center-last-row (after initial render)
        setTimeout(function () {
          centerFpgLastRow(postsContainer.get(0));
        }, 100);

        const blogPosts = $this.find('.blog-post');
        const uniqueId = postsContainer.data('unique-id');
        const paginationContainer = $(`#pagination-${uniqueId}`);
        const filterContainer = $this.find(`.category-filter`);
        const paginationMode = (postsContainer.data('pagination-mode') || 'pagination'); // 'pagination' | 'load_more' | 'infinite'
        const showPaginationFlag = (postsContainer.data('show-pagination') === 'yes');
        const isElementorEditor = !!(
          (typeof elementorFrontend !== 'undefined' && typeof elementorFrontend.isEditMode === 'function' && elementorFrontend.isEditMode()) ||
          (typeof elementor !== 'undefined' && (elementor.editMode || (typeof elementor.isEditMode === 'function' && elementor.isEditMode())))
        );
        let lastLoadedPage = 1; // track page for load more / infinite
        let io = null;          // IntersectionObserver ref
        let infiniteTriggerNextPage = null;
        let currentAjaxRequest = null;
        let isGridLoading = false;
        let isAppendLoading = false;
        let requestSerial = 0;
        let infiniteRetryCount = 0;
        let infiniteRetryTimer = null;
        const seenPostIds = new Set();
        const savedSeed = parseInt(postsContainer.attr('data-random-seed'), 10);
        const randomSeed = savedSeed > 0 && savedSeed <= 2147483646 ? savedSeed : Math.floor(Math.random() * 2147483646) + 1;


        let initialReady = false;
        const firstLoadStarted = performance.now();
        let savedGridOpacity = null;
        let gridOpacityAnimation = null;
        let requestError = null;

        function stopGridOpacityAnimation() {
          const opacity = parseFloat(getComputedStyle(postsContainer[0]).opacity);
          if (gridOpacityAnimation) { gridOpacityAnimation.cancel(); gridOpacityAnimation = null; }
          return opacity;
        }

        function animateGridOpacity(from, to, duration) {
          const grid = postsContainer[0];
          if (isElementorEditor || typeof grid.animate !== 'function' || from === to ||
              (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) return;

          const animation = grid.animate([{ opacity: from }, { opacity: to }], { duration: duration, easing: 'ease-out' });
          gridOpacityAnimation = animation;
          animation.onfinish = function () {
            if (gridOpacityAnimation === animation) gridOpacityAnimation = null;
          };
        }

        function revealGrid(animateNew = false) {
          postsContainer.find('[data-fpg-initial-pending]').each(function () {
            this.style.removeProperty('opacity');
            this.style.removeProperty('visibility');
            this.removeAttribute('data-fpg-initial-pending');
          });

          const from = stopGridOpacityAnimation();
          const wasFaded = savedGridOpacity !== null;
          if (wasFaded) {
            postsContainer[0].style.setProperty('opacity', savedGridOpacity.value, savedGridOpacity.priority);
            savedGridOpacity = null;
          }

          $this.removeClass('loading');
          initialReady = true;

          if (wasFaded || animateNew) {
            const to = parseFloat(getComputedStyle(postsContainer[0]).opacity);
            animateGridOpacity(wasFaded ? from : to * 0.15, to, 400);
          }
        }

        function loadPosts(category = 'all', page = 1, initialResponse = null, nonceRetried = false) {
          const effectiveMode = showPaginationFlag ? paginationMode : 'none';
          const isAppend = (effectiveMode !== 'pagination' && effectiveMode !== 'none' && page > 1);
          const nextPage = page;

          // Static editor preview does not need the AJAX loading state.
          if (typeof elementor !== 'undefined' && elementor.editMode) {
            $this.removeClass('loading');
            return;
          }

          if (isAppend && (isGridLoading || isAppendLoading)) return;

          const thisRequestSerial = ++requestSerial;

          if (!isAppend && currentAjaxRequest && currentAjaxRequest.readyState !== 4) {
            currentAjaxRequest.abort();
          }

          if (!isAppend) {
            if (infiniteRetryTimer) {
              clearTimeout(infiniteRetryTimer);
              infiniteRetryTimer = null;
            }

            // Keep the current page, filter and observer state until a valid response arrives.
            isAppendLoading = false;
            $this.find('.fpg-loader-bottom').remove();
          }

          if (requestError) { requestError.remove(); requestError = null; }

          isGridLoading = true;
          if (isAppend) isAppendLoading = true;

          const firstLoad = !isElementorEditor && !initialReady;
          let waitingForInitialReveal = false;
          let waitingForNonce = false;
          let requestFailed = false;

          let postType = postsContainer.data('post-type');
          let gridStyle = postsContainer.data('grid-style'); // Get Grid Style
          let columns = postsContainer.data('columns'); // Get column data
          let showMeta = postsContainer.data('show-meta') === 'yes';
          // Ensure meta_options is always an array
          let metaOptions = postsContainer.attr('data-meta-options');

          /* [SECURITY] Safe JSON parse */
          try { metaOptions = metaOptions ? JSON.parse(metaOptions) : []; }
          catch (e) { metaOptions = []; }

          let showExcerpt = postsContainer.data('show-excerpt') === 'yes';
          let excerptLength = parseInt(postsContainer.data('excerpt-length')) || 20;
          let titleAlignment = postsContainer.data('title-alignment');
          let descriptionAlignment = postsContainer.data('description-alignment');
          let imageResolution = postsContainer.data('image-resolution');
          let customImageWidth = postsContainer.data('custom-image-width');
          let customImageHeight = postsContainer.data('custom-image-height');
          let showPagination = postsContainer.data('show-pagination');
          let showFilter = postsContainer.data('show-filter');
          let showImage = postsContainer.data('show-image');
          let postOrder = postsContainer.data('post-order'); // Get post order from data attributes
          let sortBy = postsContainer.data('sort-by'); // Get sort by from data attributes
          let showTitle = postsContainer.data('show-title') === 'yes';
          let titleTag = postsContainer.data('title-tag') || 'h3'; // Default to h3 if not set
          let fallbackImage = postsContainer.data('fallback-image') || ''; // Ensure fallback image is set
          var includeCategories = postsContainer.data('include-categories');
          var excludeCategories = postsContainer.data('exclude-categories');
          
          let includePosts = postsContainer.data('include-posts') || '';
          let excludePosts = postsContainer.data('exclude-posts') || '';
          let postOffset   = parseInt(postsContainer.data('post-offset'), 10) || 0;

          let hoverAnimation = postsContainer.data('hover-animation');

          if (!isAppend && !initialResponse) {
            $this.addClass('loading');

            // Keep existing cards and pagination in place while the next page is requested.
            if (initialReady && postsContainer.find('.blog-post').length && savedGridOpacity === null) {
              const from = stopGridOpacityAnimation();
              const style = postsContainer[0].style;
              savedGridOpacity = { value: style.getPropertyValue('opacity'), priority: style.getPropertyPriority('opacity') };
              const to = parseFloat(getComputedStyle(postsContainer[0]).opacity) * 0.15;
              style.setProperty('opacity', String(to), savedGridOpacity.priority);
              animateGridOpacity(from, to, 150);
            }
          } else if (isAppend && !$this.find('.fpg-loader-bottom').length) {
            postsContainer.after('<div class="fpg-loader-bottom"><div class="fpg-spinner"></div></div>');
          }

          function finishRequestError() {
            requestFailed = true;

            if (isAppend && effectiveMode === 'infinite' && infiniteTriggerNextPage && infiniteRetryCount < 3) {
              infiniteRetryCount++;
              infiniteRetryTimer = setTimeout(function () {
                infiniteRetryTimer = null;
                if (infiniteTriggerNextPage) infiniteTriggerNextPage();
              }, 600 * Math.pow(2, infiniteRetryCount - 1));
            } else {
              $this.find('.fpg-loader-bottom').remove();

              if (isAppend || postsContainer.find('.blog-post').length) {
                requestError = $('<p>', { role: 'status', text: 'Error loading posts.' }).appendTo($this);
              } else {
                postsContainer.html('<p>' + WPPostGrid.escHTML('Error loading posts.') + '</p>');
              }
            }

            if (!isAppend) {
              modifyGridStructure();
              centerFpgLastRow(postsContainer.get(0));
              revealGrid();
            }
          }

          function failAfterInitialHold() {
            const remaining = firstLoad ? 500 - (performance.now() - firstLoadStarted) : 0;
            if (remaining <= 0) { finishRequestError(); return; }

            waitingForInitialReveal = true;
            setTimeout(function () {
              if (thisRequestSerial !== requestSerial) return;
              waitingForInitialReveal = false;
              finishRequestError();
              requestOptions.complete(null, 'error');
            }, Math.ceil(remaining));
          }

          const requestOptions = {
            url: flexipostgridbuilder_params.ajax_url,
            type: 'POST',
            dataType: 'json',
            data: {
              action: 'flexipostgridbuilder_load_posts',
              category: category,
              post_type: postType,
              paged: page,
              post_order: postOrder,
              sort_by: sortBy, //Added sorting option
              random_seed: randomSeed,
              unique_id: uniqueId,
              posts_per_page: postsContainer.data('posts-per-page'),
              grid_style: gridStyle, // Send Grid Style in AJAX
              columns: columns, // Send column data
              show_meta: showMeta ? 'yes' : 'no',
              meta_options: JSON.stringify(metaOptions),
              // Existing data
              show_excerpt: showExcerpt ? 'yes' : 'no',
              excerpt_length: excerptLength,
              // Alignment data
              title_alignment: titleAlignment,
              description_alignment: descriptionAlignment,
              // Image Resolution
              image_resolution: imageResolution,
              custom_image_width: customImageWidth,
              custom_image_height: customImageHeight,
              fallback_image: postsContainer.data('fallback-image'),
              show_filter: showFilter,
              show_image: postsContainer.data('show-image'),
              gutter: postsContainer.data('gutter'),
              show_read_more: postsContainer.data('show-read-more'),
              read_more_text: postsContainer.data('read-more-text'),
              show_read_more2: postsContainer.data('show-read-more2'),
              read_more_text2: postsContainer.data('read-more-text2'),
              show_title: showTitle ? 'yes' : 'no',
              title_tag: titleTag,
              show_read_more_icon: postsContainer.data('show-read-more-icon') === 'yes',
              show_read_more_icon2: postsContainer.data('show-read-more-icon2') === 'yes',
              read_more_icon: postsContainer.data('read-more-icon') || '',
              read_more_icon2: postsContainer.data('read-more-icon2') || '',
              include_categories: includeCategories,
              exclude_categories: excludeCategories,
              include_posts: includePosts,
              exclude_posts: excludePosts,
              post_offset: postOffset,
              hover_animation: postsContainer.data('hover-animation'),
              security: flexipostgridbuilder_params.security
            },
            success: function (response) {

              if (thisRequestSerial !== requestSerial) return;

              const remaining = firstLoad ? 500 - (performance.now() - firstLoadStarted) : 0;

              if (remaining > 0) {
                waitingForInitialReveal = true;
                setTimeout(function () {
                  if (thisRequestSerial !== requestSerial) return;
                  waitingForInitialReveal = false;
                  requestOptions.success(response);
                  requestOptions.complete(null, 'success');
                }, Math.ceil(remaining));
                return;
              }

              if (!response || response.unique_id !== uniqueId || !Array.isArray(response.posts)) {
                finishRequestError();
                return;
              }

              infiniteRetryCount = 0;

              if (!isAppend) {
                if (io) { io.disconnect(); io = null; }
                $(window).off('scroll.fpgBottom-' + uniqueId);
                infiniteTriggerNextPage = null;
                if (infiniteRetryTimer) { clearTimeout(infiniteRetryTimer); infiniteRetryTimer = null; }
                seenPostIds.clear();

                filterContainer.find('li').removeClass('active').filter(function () {
                  return String($(this).data('category')) === String(category);
                }).addClass('active');
              }

              // Preserve the existing success handling for valid server responses.
              postsContainer.removeClass('loading');

              const showImageAttr = postsContainer.data('show-image');

              //---------------
              let gutter = parseInt(postsContainer.data('gutter'));
              if (isNaN(gutter)) gutter = 20;

              if (['news-grid-layout-2'].includes(postsContainer.data('grid-style')) && gutter === 20) {
                gutter = 0;
              }
              postsContainer.css('gap', gutter + 'px');
              //----------------

              if (response.error || !response.posts.length) {
                lastLoadedPage = isAppend ? lastLoadedPage : 1;
                postsContainer.data('total-pages', lastLoadedPage);
                $this.find('.fpg-load-more').prop('disabled', true).addClass('is-hidden');
                paginationContainer.empty();
                /* [SECURITY] Escape error text before inserting */
                if (io) { io.disconnect(); io = null; }
                infiniteTriggerNextPage = null;
                $this.find('.fpg-infinite-sentinel').remove();
                $this.find('.fpg-loader-bottom').remove();
                $(window).off('scroll.fpgBottom-' + uniqueId);

                if (!isAppend) {
                  postsContainer.html('<p>' + WPPostGrid.escHTML(String(response.error || 'No posts found.')) + '</p>');
                  revealGrid();
                }
              } else {
                let html = '';
                if (Array.isArray(response.posts)) {
                  response.posts.forEach(post => {

                    const postId = Math.max(0, parseInt(post.id, 10) || 0);
                    if (isAppend && postId && seenPostIds.has(postId)) return;
                    if (postId) seenPostIds.add(postId);
                    if (initialResponse) return; // Keep server-rendered cards; seed duplicate protection only.

                    // [SECURITY] sanitize frequently used values
                    const href = WPPostGrid.safeURL(post.link || '#');
                    const titleTxt = WPPostGrid.escHTML(post.title || '');
                    const excerptTxt = String(post.excerpt || '');
                    const altTxt = titleTxt; // reuse
                    const meta = post.meta || {};
                    const dateTxt = meta.date ? WPPostGrid.escHTML(meta.date) : '';
                    const authorTxt = meta.author ? WPPostGrid.escHTML(meta.author) : '';
                    const commentsTxt = meta.comments ? WPPostGrid.escHTML(meta.comments) : '';

                    html += `<div class="blog-post  blogPosts-${uniqueId}${isAppend ? '' : ' loaded'}">`;

                    // Image
                    if (showImageAttr === 'yes' && post.thumbnail) {
                      const thumb = WPPostGrid.safeURL(post.thumbnail);
                      html += `<div class="post-thumbnail"><a href="${href}"><img src="${thumb}" alt="${altTxt}"></a></div>`;
                    }

                    // Meta (keep category/tags markup coming from server — they’re already escaped server-side)
                    if (showMeta && post.meta) {
                      html += `<div class="post-meta">`;
                      if (metaOptions.includes('date') && dateTxt) {
                        html += `<span class="post-date">${dateTxt}</span>`;
                      }
                      if (metaOptions.includes('category') && post.meta.category) {
                        html += `<span class="post-category">${post.meta.category}</span>`;
                      }
                      if (metaOptions.includes('tags') && post.meta.tags) {
                        html += `<span class="post-tags">${post.meta.tags}</span>`;
                      }
                      if (metaOptions.includes('comments') && commentsTxt) {
                        html += `<span class="post-comments">${commentsTxt}</span>`;
                      }
                      if (metaOptions.includes('author') && authorTxt) {
                        html += `<span class="post-author">By ${authorTxt}</span>`;
                      }
                      html += `</div>`;
                    }

                    // Title
                    if (showTitle) {
                      const txtAlign = WPPostGrid.escHTML(String(titleAlignment || 'inherit'));
                      const safeTag = (String(titleTag || 'h3').match(/^[a-z0-9]+$/i) ? titleTag : 'h3'); // [SECURITY] simple tag allowlist
                      html += `<${safeTag} class="post-title" style="text-align: ${txtAlign};"><a href="${href}">${titleTxt}</a></${safeTag}>`;
                    }

                    // Excerpt
                    if (showExcerpt && excerptTxt) {
                      const descAlign = WPPostGrid.escHTML(String(descriptionAlignment || 'inherit'));
                      html += `<p class="post-excerpt" style="text-align: ${descAlign};">${excerptTxt}</p>`;
                    }

                    // Read More
                    if (postsContainer.data('show-read-more') === 'yes' || postsContainer.data('show-read-more2') === 'yes') {
                      const readMoreTextEnabled = postsContainer.data('show-read-more-text') === 'yes' || postsContainer.data('show-read-more-text2') === 'yes';
                      const readMoreTextRaw = postsContainer.data('read-more-text') || postsContainer.data('read-more-text2') || 'Read More';
                      const readMoreText = WPPostGrid.escHTML(String(readMoreTextRaw));

                      const showReadMoreIcon = postsContainer.data('show-read-more-icon') === 'yes' || postsContainer.data('show-read-more-icon2') === 'yes';
                      let iconPosition = postsContainer.data('read-more-icon-position') || postsContainer.data('read-more-icon-position2') || 'before';
                      iconPosition = (iconPosition === 'after') ? 'after' : 'before';

                      let iconData = postsContainer.data('read-more-icon') || postsContainer.data('read-more-icon2');
                      let readMoreIcon = '';
                      let isSvgInjected = false;

                      if (iconData && typeof iconData === 'string') {
                        try { iconData = JSON.parse(iconData); } catch (e) { iconData = null; }
                      }

                      if (showReadMoreIcon && iconData) {
                        if (iconData.library === 'svg' && iconData.value && iconData.value.url) {
                          // [SECURITY] safe URL for fetching SVG
                          const svgURL = WPPostGrid.safeURL(iconData.value.url);
                          readMoreIcon = `<i class="read-more-icon-svg" data-svg-url="${svgURL}"></i>`;
                          isSvgInjected = true;
                        } else if (iconData.value) {
                          const cls = WPPostGrid.escHTML(String(iconData.value));
                          readMoreIcon = `<i class="${cls}"></i> `;
                        }
                      }

                      const textPart = readMoreTextEnabled ? `<span class="read-more-text">${readMoreText}</span>` : '';
                      let readMoreHTML = (iconPosition === 'before') ? `${readMoreIcon} ${textPart}` : `${textPart} ${readMoreIcon}`;

                      const hov = WPPostGrid.escHTML(String(hoverAnimation || ''));
                      html += `<a class="read-more ${hov}" data-hover-animation="${hov}" href="${href}">${readMoreHTML}</a>`;

                      if (isSvgInjected) {
                        setTimeout(() => {
                          document.querySelectorAll('.read-more-icon-svg[data-svg-url]').forEach(icon => {
                            const url = icon.getAttribute('data-svg-url');
                            fetch(url)
                              .then(res => res.text())
                              .then(svg => {
                                svg = svg.replace(/fill="[^"]*"/g, 'fill="currentColor"');
                                icon.innerHTML = svg;
                              })
                              .catch(err => console.error('SVG load error:', err));
                          });
                        }, 0);
                      }
                    }

                    html += `</div>`;
                  });
                } else {
                  html = '<p>No posts found.</p>';
                }

                if (isAppend) {
                  postsContainer.append(html);

                  // Apply center-last-row (after append)
                  modifyGridStructure();
                  centerFpgLastRow(postsContainer.get(0));
                } else {
                  if (!initialResponse) postsContainer.html(html);

                  // Apply center-last-row (after append)
                  centerFpgLastRow(postsContainer.get(0));
                  
                  // Infinite scroll runs on the frontend, not inside Elementor editor.
                  if (!isElementorEditor && paginationMode === 'infinite' && showPaginationFlag) {

                    if (!$this.find('.fpg-infinite-sentinel').length) {
                      postsContainer.after('<div class="fpg-infinite-sentinel"></div>');
                    }

                    if (io) { io.disconnect(); io = null; }

                    infiniteTriggerNextPage = function () {
                      const totalPages = parseInt(postsContainer.data('total-pages') || 1, 10);
                      const nextPg = lastLoadedPage + 1;

                      if (isGridLoading || isAppendLoading || nextPg > totalPages) return;

                      const activeCategory = filterContainer.find('li.active').data('category') || 'all';
                      loadPosts(activeCategory, nextPg);
                    };

                    const triggerForPage = infiniteTriggerNextPage;
                    setTimeout(function () {
                      const $sentinel = $this.find('.fpg-infinite-sentinel');
                      if (triggerForPage !== infiniteTriggerNextPage || !$sentinel.length || !('IntersectionObserver' in window)) return;

                      io = new IntersectionObserver(function (entries) {
                        entries.forEach(function (entry) {
                          if (!entry.isIntersecting || !infiniteTriggerNextPage) return;

                          const rect = postsContainer[0].getBoundingClientRect();
                          const gridVisible = rect.top < window.innerHeight && rect.bottom > 0;

                          if (gridVisible) infiniteTriggerNextPage();
                        });
                      }, {
                        root: null,
                        rootMargin: '300px 0px',
                        threshold: 0.01
                      });

                      io.observe($sentinel[0]);
                    }, 100);

                    $(window)
                      .off('scroll.fpgBottom-' + uniqueId)
                      .on('scroll.fpgBottom-' + uniqueId, function () {
                        const sentinel = $this.find('.fpg-infinite-sentinel').get(0);
                        if (!sentinel || !infiniteTriggerNextPage) return;

                        const sentinelRect = sentinel.getBoundingClientRect();

                        if (sentinelRect.top <= window.innerHeight + 300 && sentinelRect.bottom >= -300) infiniteTriggerNextPage();
                      });
                  }


                }

                // === Insert Loader (bottom) if not exists ===
                if (isAppend && !$this.find('.fpg-loader-bottom').length) {
                    postsContainer.after('<div class="fpg-loader-bottom"><div class="fpg-spinner"></div></div>');
                }

                // Replace a complete page in one render, keeping the original layout calculation.
                if (!isAppend) {
                  modifyGridStructure();
                  centerFpgLastRow(postsContainer.get(0));
                  revealGrid(!firstLoad && !isElementorEditor);
                } else {
                  const blogPostsEls = postsContainer[0].querySelectorAll('.blog-post:not(.loaded)');

                  blogPostsEls.forEach((post, index) => {
                    setTimeout(() => {
                      post.classList.add('loaded');
                    }, index * 30);
                  });

                  // Keep the existing bottom loader for Load More and Infinite Scroll.
                  setTimeout(() => {
                    if (thisRequestSerial !== requestSerial) return;
                    if (!postsContainer.find('.blog-post:not(.loaded)').length) $this.find('.fpg-loader-bottom').remove();
                  }, blogPostsEls.length * 30 + 200);
                }

                
                // Pagination
                let paginationHtml = '<div class="pagination">';
                if (page > 1) {
                  paginationHtml += `<button class="prev-page" data-page="${page - 1}">Prev</button>`;
                }
                
                // ===== Pagination UI handling (mode-aware) =====
                const totalPages = parseInt(response.total_pages, 10) || 1;
                postsContainer.data('total-pages', totalPages);   // <-- NEW
                lastLoadedPage = nextPage;

                if (effectiveMode === 'pagination') {
                  let paginationHtml = '<div class="pagination">';
                  if (nextPage > 1) paginationHtml += `<button class="prev-page" data-page="${nextPage - 1}">Prev</button>`;

                  let startPage = Math.max(nextPage - 1, 1);
                  let endPage = Math.min(startPage + 3, totalPages);
                  if (endPage - startPage < 3) startPage = Math.max(endPage - 3, 1);

                  for (let i = startPage; i <= endPage; i++) {
                    paginationHtml += `<button class="page-number ${i === nextPage ? 'active' : ''}" data-page="${i}">${i}</button>`;
                  }

                  if (nextPage < totalPages) paginationHtml += `<button class="next-page" data-page="${nextPage + 1}">Next</button>`;
                  paginationHtml += '</div>';

                  paginationContainer.html(paginationHtml).toggle(showPaginationFlag);

                } else if (effectiveMode === 'load_more') {
                  const $btn = $this.find('.fpg-load-more');
                  if (nextPage >= totalPages) {
                    $btn.prop('disabled', true).addClass('is-hidden');
                  } else {
                    $btn.prop('disabled', false).removeClass('is-hidden');
                  }
                  paginationContainer.empty();

                } else if (effectiveMode === 'infinite') {
                  paginationContainer.empty();

                  if (nextPage >= totalPages) {
                    // all pages loaded → cleanup
                    if (io) { io.disconnect(); io = null; }
                    infiniteTriggerNextPage = null;
                    $this.find('.fpg-infinite-sentinel').remove();
                    $(window).off('scroll.fpgBottom-' + uniqueId);
                  }

                } else {
                  infiniteTriggerNextPage = null;
                  paginationContainer.empty();
                  $this.find('.fpg-load-more').closest('.fpg-load-more-wrap').remove();
                  $this.find('.fpg-infinite-sentinel').remove();
                }

              }

              //paginationContainer.toggle(showPagination === 'yes');
              paginationContainer.toggle(showPaginationFlag);

              if (showFilter === 'yes') {
                filterContainer.css("display", "flex").show();
              } else {
                filterContainer.hide();
              }

            },
            error: function (xhr, status, error) {
              if (thisRequestSerial !== requestSerial || status === 'abort') return;

              console.log("AJAX Error: ", xhr.responseText);

              if (!nonceRetried && window.FPGAjaxRecovery.isNonceExpired(xhr)) {
                waitingForNonce = true;

                window.FPGAjaxRecovery.refreshNonce(function () {
                  if (thisRequestSerial !== requestSerial) return;
                  waitingForNonce = false;
                  isGridLoading = false;
                  isAppendLoading = false;
                  currentAjaxRequest = null;
                  loadPosts(category, page, null, true);
                }, function () {
                  if (thisRequestSerial !== requestSerial) return;
                  waitingForNonce = false;
                  failAfterInitialHold();
                  requestOptions.complete(null, 'error');
                });

                return;
              }

              failAfterInitialHold();
            },
            complete: function (xhr, status) {
              if (thisRequestSerial !== requestSerial || waitingForInitialReveal || waitingForNonce) return;

              isGridLoading = false;
              isAppendLoading = false;
              currentAjaxRequest = null;

              if (!requestFailed && status === 'success' && isAppend && effectiveMode === 'infinite' && infiniteTriggerNextPage) {
                setTimeout(function () {
                  if (thisRequestSerial !== requestSerial) return;
                  const sentinel = $this.find('.fpg-infinite-sentinel').get(0);
                  if (!sentinel || !infiniteTriggerNextPage) return;

                  const sentinelRect = sentinel.getBoundingClientRect();
                  if (sentinelRect.top <= window.innerHeight + 300 && sentinelRect.bottom >= -300) infiniteTriggerNextPage();
                }, 100);
              }
            }
          };
          if (initialResponse) {
            requestOptions.success(initialResponse);
            requestOptions.complete(null, 'success');
          } else {
            currentAjaxRequest = $.ajax(requestOptions);
          }

        }

        //Listen for control changes and reload only the relevant grid
        $(document).on('change', '.blog-grid-filter select, .blog-grid-filter input', function () {
          let parentGrid = $(this).closest('.blog-grid-filter');
          let targetUniqueId = parentGrid.find('.blog-posts-container').data('unique-id');
          if ((initialReady || isElementorEditor) && uniqueId === targetUniqueId) {
            loadPosts();
          }
        });

        // Filter Click Event
        filterContainer.find('li').on('click', function () {
          if (!isElementorEditor && !initialReady) return;
          if (isElementorEditor) {
            filterContainer.find('li').removeClass('active');
            $(this).addClass('active');
          }
          let category = $(this).data('category');
          loadPosts(category, 1);
        });



        // Pagination click event
        $(document).on('click', `#pagination-${uniqueId} button`, function () {
          if (!isElementorEditor && !initialReady) return;
          let page = $(this).data('page');
          let category = filterContainer.find('li.active').data('category') || 'all';
          loadPosts(category, page);
        });
        
        // LOAD MORE (only when enabled)
        if (showPaginationFlag && paginationMode === 'load_more') {
          $this.off('click.fpg').on('click.fpg', '.fpg-load-more', function (e) {
            e.preventDefault();
            if (!isElementorEditor && !initialReady) return;
            const category = filterContainer.find('li.active').data('category') || 'all';
            loadPosts(category, lastLoadedPage + 1);
          });
        }

        // Hydrate existing cards; old cached pages still use AJAX.
        let initialResponse = null;
        try { initialResponse = JSON.parse(postsContainer.attr('data-fpg-initial') || 'null'); } catch (e) {}
        if (initialResponse && initialResponse.unique_id === uniqueId && Array.isArray(initialResponse.posts)) {
          loadPosts('all', 1, initialResponse);
        } else {
          loadPosts();
        }

      });

      //Run after AJAX completes
      $(document).ajaxComplete(function () {
        modifyGridStructure();
      });
    });
  };
  elementorFrontend.hooks.addAction('frontend/element_ready/blog_grid_filter.default', initializeGrid);
  if (!(typeof elementorFrontend.isEditMode === 'function' && elementorFrontend.isEditMode())) {
    initializeGrid(jQuery(document));
  }
  if (typeof elementorFrontend !== 'undefined') {

    elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($scope) {

      setTimeout(function () {
        if (typeof autoLoadVisibleCategoryFields === 'function') {
          autoLoadVisibleCategoryFields();
        }
      }, 1000);

      setTimeout(function () {
        if (typeof autoLoadVisibleCategoryFields === 'function') {
          autoLoadVisibleCategoryFields();
        }
      }, 2000);

    });

  }
}
jQuery(window).on('elementor/frontend/init', fpgRegisterGridFrontend);
jQuery(fpgRegisterGridFrontend);

// =========================================================
// Center Last Row Items
// Centers incomplete last row items in CSS Grid when enabled
// by Elementor control: data-center-last-row="yes"
// =========================================================

function centerFpgLastRow(container) {
  if (!container) return;

  const items = Array.from(container.querySelectorAll(':scope > .blog-post'));

  container.style.gridTemplateColumns = '';

  items.forEach(function (item) {
    item.style.gridColumn = '';
  });

  if (container.getAttribute('data-center-last-row') !== 'yes') {
    return;
  }

  if (
    container.getAttribute('data-slider-enable') === '1' ||
    container.getAttribute('data-slider-enable') === 'yes'
  ) {
    return;
  }

  if (!items.length) return;

  const style = window.getComputedStyle(container);
  const columns = style.gridTemplateColumns.split(' ').filter(Boolean).length;

  if (!columns || columns <= 1) return;

  const total = items.length;
  const lastRowItems = total % columns;

  if (lastRowItems === 0) return;

  container.style.gridTemplateColumns = `repeat(${columns * 2}, minmax(0, 1fr))`;

  items.forEach(function (item) {
    item.style.gridColumn = 'span 2';
  });

  const startColumn = columns - lastRowItems + 1;
  items[total - lastRowItems].style.gridColumn = `${startColumn} / span 2`;
}

// Apply center-last-row (on resize)
jQuery(window).on('resize.fpgCenterLastRow', function () {
  document.querySelectorAll('.blog-posts-container').forEach(function (container) {
    centerFpgLastRow(container);
  });
});

/* =========================================================
 * modifyGridStructure 
 * ========================================================= */

function modifyGridStructure() {
  document.querySelectorAll(".blog-posts-container").forEach(function (container) {
    let gridStyle = container.getAttribute("data-grid-style");

    if (gridStyle === "news-grid-layout" || gridStyle === "news-grid-layout-2" || gridStyle === "news-grid-layout-3" || gridStyle === "news-grid-layout-5" || gridStyle === "news-grid-layout-4" || gridStyle === "blog-grid-layout-1" || gridStyle === "list-layout" || gridStyle === "list-view" || gridStyle === "portfolio-grid-layout") {
      document.querySelectorAll(".news-grid-layout-2 .post-category").forEach(el => {
        el.innerHTML = el.innerHTML.replace(/,\s*/g, ""); // Removes all commas
      });

      document.querySelectorAll(".news-grid-layout-3 .post-category").forEach(el => {
        el.innerHTML = el.innerHTML.replace(/,\s*/g, ""); // Removes all commas
      });

      document.querySelectorAll(".blog-grid-layout-1 .post-category").forEach(el => {
        el.innerHTML = el.innerHTML.replace(/,\s*/g, ""); // Removes all commas
      });

      document.querySelectorAll(".list-view .post-category").forEach(el => {
        el.innerHTML = el.innerHTML.replace(/,\s*/g, ""); // Removes all commas
      });

      container.querySelectorAll(".blog-post").forEach(function (post) {
        let meta = post.querySelector(".post-meta") || null;
        let title = post.querySelector(".post-title") || null;
        let readMore = post.querySelector(".read-more") || null;
        let postExcerpt = post.querySelector(".post-excerpt") || null;
        let customFields = post.querySelector(".custom-fields") || null;

        //check if at least one element exists and is not already wrapped
        if ((meta || title || postExcerpt || customFields || readMore) && !post.querySelector(".news-grid-content")) {
          let wrapper = document.createElement("div");
          wrapper.classList.add("news-grid-content");

          if (meta) wrapper.appendChild(meta);
          if (title) wrapper.appendChild(title);
          if (postExcerpt) wrapper.appendChild(postExcerpt);
          if (customFields) wrapper.appendChild(customFields);
          if (readMore) wrapper.appendChild(readMore);

          post.appendChild(wrapper);
        }
      });
    }

    if (gridStyle === "blog-grid-layout") {
      const blogGridContainers = document.querySelectorAll('.blog-posts-container.blog-grid-layout');

      blogGridContainers.forEach(container => {
        const blogPosts = container.querySelectorAll(".blog-post");

        blogPosts.forEach(post => {
          const readMoreBtn = post.querySelector(".read-more");

          if (readMoreBtn) {
            const buttonHeight = readMoreBtn.offsetHeight || 0;
            const extraPadding = 15;
            const totalPadding = buttonHeight + extraPadding;

            post.style.paddingBottom = `${totalPadding}px`;
          }
        });
      });
    }
  });
}

jQuery(document).ready(function ($) {
  let currentModel = null;
  let latestCategoryRequest = 0;
  let fpgCategorySelectionMemory = {};

  function normalizeCategoryValues(value) {
    if (!value) return [];

    if (Array.isArray(value)) {
      return value.map(String).filter(Boolean);
    }

    if (typeof value === 'string') {
      return value.split(',').map(function (item) {
        return String(item).trim();
      }).filter(Boolean);
    }

    return [];
  }

  function getCategoryMemoryKey(model, postType, fieldName) {
    const widgetKey = model && model.cid ? model.cid : 'fpg-widget';
    return widgetKey + ':' + postType + ':' + fieldName;
  }

  function getPanelCategoryFields() {
    if (typeof elementor === 'undefined' || !elementor.getPanelView) {
      return {};
    }

    const panel = elementor.getPanelView();

    return {
      postTypeField: panel.$el.find('select[data-setting="post_type"]'),
      includeField: panel.$el.find('select[data-setting="include_categories"]'),
      excludeField: panel.$el.find('select[data-setting="exclude_categories"]')
    };
  }

  function clearCategoryFields(includeField, excludeField) {
    includeField.empty().val(null).trigger('change.select2');
    excludeField.empty().val(null).trigger('change.select2');
  }

  function updateCategoryOptions(postType, model = null) {
    if (!postType) return;

    const requestId = ++latestCategoryRequest;
    const fields = getPanelCategoryFields();

    if (!fields.includeField || !fields.includeField.length || !fields.excludeField || !fields.excludeField.length) {
      return;
    }

    const settings = model ? model.get('settings') : currentModel?.get('settings');

    const uiInclude = normalizeCategoryValues(fields.includeField.val());
    const uiExclude = normalizeCategoryValues(fields.excludeField.val());

    const savedInclude = settings ? normalizeCategoryValues(settings.get('include_categories')) : [];
    const savedExclude = settings ? normalizeCategoryValues(settings.get('exclude_categories')) : [];

    const includeMemoryKey = getCategoryMemoryKey(model || currentModel, postType, 'include_categories');
    const excludeMemoryKey = getCategoryMemoryKey(model || currentModel, postType, 'exclude_categories');

    let selectedInclude = savedInclude.length ? savedInclude : uiInclude;
    let selectedExclude = savedExclude.length ? savedExclude : uiExclude;

    if (!selectedInclude.length && fpgCategorySelectionMemory[includeMemoryKey]) {
      selectedInclude = fpgCategorySelectionMemory[includeMemoryKey];
    }

    if (!selectedExclude.length && fpgCategorySelectionMemory[excludeMemoryKey]) {
      selectedExclude = fpgCategorySelectionMemory[excludeMemoryKey];
    }

    fields.includeField.attr('data-fpg-loading-post-type', postType);
    fields.excludeField.attr('data-fpg-loading-post-type', postType);

    clearCategoryFields(fields.includeField, fields.excludeField);

    $.ajax({
      type: 'POST',
      url: flexipostgridbuilder_params.ajax_url,
      data: {
        action: 'flexipostgridbuilder_fetch_categories',
        post_type: postType,
        security: flexipostgridbuilder_params.security
      },
      success: function (response) {
        if (requestId !== latestCategoryRequest) {
          return;
        }

        const freshFields = getPanelCategoryFields();

        if (!freshFields.includeField || !freshFields.includeField.length || !freshFields.excludeField || !freshFields.excludeField.length) {
          return;
        }

        freshFields.includeField.empty();
        freshFields.excludeField.empty();

        if (response.success && response.data) {
          $.each(response.data, function (id, name) {
            freshFields.includeField.append($('<option>', {
              value: String(id),
              text: name
            }));

            freshFields.excludeField.append($('<option>', {
              value: String(id),
              text: name
            }));
          });
        }

        const availableIds = response.success && response.data
          ? Object.keys(response.data).map(String)
          : [];

        const finalInclude = selectedInclude.filter(function (id) {
          return availableIds.includes(id);
        });

        const finalExclude = selectedExclude.filter(function (id) {
          return availableIds.includes(id);
        });

        fpgCategorySelectionMemory[includeMemoryKey] = finalInclude;
        fpgCategorySelectionMemory[excludeMemoryKey] = finalExclude;

        freshFields.includeField
          .attr('data-fpg-loaded-post-type', postType)
          .removeAttr('data-fpg-loading-post-type')
          .val(finalInclude)
          .trigger('change.select2')
          .trigger('change');

        freshFields.excludeField
          .attr('data-fpg-loaded-post-type', postType)
          .removeAttr('data-fpg-loading-post-type')
          .val(finalExclude)
          .trigger('change.select2')
          .trigger('change');

        if (settings) {
          settings.set('include_categories', finalInclude);
          settings.set('exclude_categories', finalExclude);
        }
      },
      error: function (xhr) {
        if (window.FPGAjaxRecovery.isNonceExpired(xhr)) {
          window.FPGAjaxRecovery.refreshNonce(function () {
            updateCategoryOptions(postType, model);
          });

          return;
        }

        console.log('Category AJAX Error:', xhr.responseText);
      }
    });
  }

  function refreshCurrentPostTypeCategories(delay = 150) {
    setTimeout(function () {
      if (!currentModel || currentModel.get('widgetType') !== 'blog_grid_filter') return;

      const postType = currentModel.get('settings').get('post_type');

      if (postType) {
        updateCategoryOptions(postType, currentModel);
      }
    }, delay);
  }

  function initializeWidget(panel, model) {
    if (model.get('widgetType') !== 'blog_grid_filter') return;

    currentModel = model;

    refreshCurrentPostTypeCategories(150);
    refreshCurrentPostTypeCategories(500);
    setTimeout(autoLoadVisibleCategoryFields, 800);
    setTimeout(autoLoadVisibleCategoryFields, 1500);

    model.get('settings').off('change:post_type.fpgCategories').on('change:post_type.fpgCategories', function (settingsModel, newPostType) {
      updateCategoryOptions(newPostType, model);
    });
  }

  $(document).off('change.fpgPostTypeAuto').on('change.fpgPostTypeAuto', 'select[data-setting="post_type"]', function () {
    const newPostType = $(this).val();

    if (currentModel && currentModel.get('widgetType') === 'blog_grid_filter') {
      updateCategoryOptions(newPostType, currentModel);
    }
  });

  function autoLoadVisibleCategoryFields() {
    if (!currentModel || currentModel.get('widgetType') !== 'blog_grid_filter') return;

    const postType = currentModel.get('settings').get('post_type');
    if (!postType) return;

    const fields = getPanelCategoryFields();

    if (!fields.includeField || !fields.includeField.length || !fields.excludeField || !fields.excludeField.length) {
      return;
    }

    const includeLoaded = fields.includeField.attr('data-fpg-loaded-post-type');
    const excludeLoaded = fields.excludeField.attr('data-fpg-loaded-post-type');
    const includeLoading = fields.includeField.attr('data-fpg-loading-post-type');
    const excludeLoading = fields.excludeField.attr('data-fpg-loading-post-type');

    if (includeLoaded === postType && excludeLoaded === postType) {
      return;
    }

    if (includeLoading === postType || excludeLoading === postType) {
      return;
    }

    updateCategoryOptions(postType, currentModel);
  }

  // When Elementor opens/rebuilds Content controls, auto-load current post type categories.
  $(document).off('click.fpgContentSectionRefresh').on('click.fpgContentSectionRefresh', '.elementor-panel-heading, .elementor-control-section_content', function () {
    setTimeout(autoLoadVisibleCategoryFields, 100);
    setTimeout(autoLoadVisibleCategoryFields, 400);
    setTimeout(autoLoadVisibleCategoryFields, 900);
  });

  // Watch Elementor panel DOM rebuilds and load categories when Include/Exclude fields appear.
  if (typeof MutationObserver !== 'undefined') {
    const fpgPanelObserver = new MutationObserver(function () {
      setTimeout(autoLoadVisibleCategoryFields, 150);
    });

    fpgPanelObserver.observe(document.body, {
      childList: true,
      subtree: true
    });
  }

  if (typeof elementor !== 'undefined') {
    elementor.hooks.addAction('panel/open_editor/widget', initializeWidget);
  } else {
    $(window).on('elementor:init', function () {
      elementor.hooks.addAction('panel/open_editor/widget', initializeWidget);
    });
  }
});

(function($) {
  function applySeparatorToggles(container) {
    const showDateSeparator = container.data('show-date-separator');
    const showCategorySeparator = container.data('show-category-separator');

    if (showDateSeparator !== 'yes') {
      container.addClass('hide-date-separator');
    } else {
      container.removeClass('hide-date-separator');
    }

    if (showCategorySeparator !== 'yes') {
      container.addClass('hide-category-separator');
    } else {
      container.removeClass('hide-category-separator');
    }
  }

  $(document).ready(function() {
    $('.blog-posts-container').each(function() {
      applySeparatorToggles($(this));
    });
  });

  // Optional: re-check after AJAX load
  $(document).on('ajaxComplete', function() {
    $('.blog-posts-container').each(function() {
      applySeparatorToggles($(this));
    });
  });
})(jQuery);