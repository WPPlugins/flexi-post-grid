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

jQuery(window).on('elementor/frontend/init', function () {
  elementorFrontend.hooks.addAction('frontend/element_ready/blog_grid_filter.default', function ($scope) {

    jQuery(document).ready(function ($) {
      $scope.find('.blog-grid-filter').each(function () {

        modifyGridStructure(); //Run on initial load

        const $this = $(this);
        const postsContainer = $this.find('.blog-posts-container');
        const blogPosts = $this.find('.blog-post');
        const uniqueId = postsContainer.data('unique-id');
        const paginationContainer = $(`#pagination-${uniqueId}`);
        const filterContainer = $this.find(`.category-filter`);
        const paginationMode = (postsContainer.data('pagination-mode') || 'pagination'); // 'pagination' | 'load_more' | 'infinite'
        const showPaginationFlag = (postsContainer.data('show-pagination') === 'yes');
        let lastLoadedPage = 1; // track page for load more / infinite
        let io = null;          // IntersectionObserver ref


        function setContainerHeight() {
          const totalHeight = postsContainer.outerHeight() + paginationContainer.outerHeight(true); //Include pagination height
          postsContainer.height(totalHeight); //Lock height before load
        }

        function resetContainerHeight() {
          postsContainer.height('');
        }

        function loadPosts(category = 'all', page = 1) {
          const effectiveMode = showPaginationFlag ? paginationMode : 'none';
          const isAppend = (effectiveMode !== 'pagination' && effectiveMode !== 'none' && page > 1);
          const nextPage = page;
          // Prevent loading in Elementor editor preview mode
          if (typeof elementor !== 'undefined' && elementor.editMode) {
            return;
          }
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

          if (!isAppend) {
            setContainerHeight();
            $this.addClass('loading');
            postsContainer.html('');
            paginationContainer.html('');
          }

          $.ajax({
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

              // (We still keep this guard, though we rebuild HTML below)
              if (response.unique_id === uniqueId) {
                postsContainer.removeClass('loading');
              }

              const showImageAttr = postsContainer.data('show-image');

              //---------------
              let gutter = parseInt(postsContainer.data('gutter'));
              if (isNaN(gutter)) gutter = 20;

              if (['news-grid-layout-2'].includes(postsContainer.data('grid-style')) && gutter === 20) {
                gutter = 0;
              }
              postsContainer.css('gap', gutter + 'px');
              //----------------

              if (response.error) {
                /* [SECURITY] Escape error text before inserting */
                postsContainer.html('<p>' + WPPostGrid.escHTML(String(response.error)) + '</p>');
              } else {
                let html = '';
                if (Array.isArray(response.posts)) {
                  response.posts.forEach(post => {

                    // [SECURITY] sanitize frequently used values
                    const href = WPPostGrid.safeURL(post.link || '#');
                    const titleTxt = WPPostGrid.escHTML(post.title || '');
                    const excerptTxt = String(post.excerpt || '');
                    const altTxt = titleTxt; // reuse
                    const meta = post.meta || {};
                    const dateTxt = meta.date ? WPPostGrid.escHTML(meta.date) : '';
                    const authorTxt = meta.author ? WPPostGrid.escHTML(meta.author) : '';
                    const commentsTxt = meta.comments ? WPPostGrid.escHTML(meta.comments) : '';

                    html += `<div class="blog-post  blogPosts-${uniqueId}">`;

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
                } else {
                  postsContainer.html(html);
                  
                  // ---- FIXED INFINITE SCROLL (IO + SCROLL-BOTTOM, NO autoInfinite) ----
                  if (paginationMode === 'infinite' && showPaginationFlag) {

                    // ensure sentinel exists
                    if (!$this.find('.fpg-infinite-sentinel').length) {
                      postsContainer.after('<div class="fpg-infinite-sentinel"></div>');
                    }

                    // reset previous observer for this grid
                    if (io) { io.disconnect(); io = null; }

                    let isLoadingMore = false;

                    // helper: load next page safely
                    const triggerNextPage = () => {
                      const totalPages = parseInt(postsContainer.data('total-pages') || 1, 10);
                      const nextPage = lastLoadedPage + 1;

                      if (isLoadingMore) return;
                      if (nextPage > totalPages) return;

                      isLoadingMore = true;

                      const category = filterContainer.find('li.active').data('category') || 'all';
                      loadPosts(category, nextPage);

                      // small delay lock to avoid double-fire
                      setTimeout(() => { isLoadingMore = false; }, 500);
                    };

                    // IntersectionObserver → when sentinel enters viewport
                    setTimeout(() => {
                      const $sentinel = $this.find('.fpg-infinite-sentinel');
                      if (!$sentinel.length || !('IntersectionObserver' in window)) return;

                      io = new IntersectionObserver((entries) => {
                        entries.forEach(entry => {

                          // grid itself must be visible
                          const rect = postsContainer[0].getBoundingClientRect();
                          const gridVisible = rect.top < window.innerHeight && rect.bottom > 0;
                          if (!gridVisible) return;

                          if (entry.isIntersecting) {
                            triggerNextPage();
                          }
                        });
                      }, {
                        root: null,
                        rootMargin: '10px',   // start loading a bit before bottom
                        threshold: 0.01
                      });

                      io.observe($sentinel[0]);
                    }, 150);

                    // Fallback: when scrollbar hits bottom of page (like Pexels)
                    $(window)
                      .off('scroll.fpgBottom-' + uniqueId)
                      .on('scroll.fpgBottom-' + uniqueId, function () {

                        const scrollBottom = window.innerHeight + window.scrollY;
                        const pageBottom   = document.body.offsetHeight - 120;

                        if (scrollBottom >= pageBottom) {
                          triggerNextPage();
                        }
                      });
                  }


                }

                // === Insert Loader (bottom) if not exists ===
                if (!$this.find('.fpg-loader-bottom').length) {
                    postsContainer.after('<div class="fpg-loader-bottom"><div class="fpg-spinner"></div></div>');
                }

                //Sequential Lazy Load Animation
                const blogPostsEls = document.querySelectorAll(`.blog-post.blogPosts-${uniqueId}`);
                blogPostsEls.forEach((post, index) => {
                  setTimeout(() => {
                    post.classList.add('loaded');  // Add animation with delay
                  }, index * 30);  // Delay of 150ms between each post
                });

                // Wait until animation complete then remove loader
                setTimeout(() => {
                    const remaining = $this.find(`.blog-post.blogPosts-${uniqueId}:not(.loaded)`).length;
                    if (remaining === 0) {
                        $this.find('.fpg-loader-bottom').remove();
                    }
                }, blogPostsEls.length * 30 + 200);

                $this.removeClass('loading'); //Remove loader after content loads
                resetContainerHeight(); //Reset height after load

                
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
                    $this.find('.fpg-infinite-sentinel').remove();
                    $(window).off('scroll.fpgBottom-' + uniqueId);
                  }

                } else {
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
              console.log("AJAX Error: ", xhr.responseText);
              /* [SECURITY] escape generic error */
              postsContainer.html('<p>' + WPPostGrid.escHTML('Error loading posts.') + '</p>');
              resetContainerHeight();
            }
          });

        }

        //Listen for control changes and reload only the relevant grid
        $(document).on('change', '.blog-grid-filter select, .blog-grid-filter input', function () {
          let parentGrid = $(this).closest('.blog-grid-filter');
          let targetUniqueId = parentGrid.find('.blog-posts-container').data('unique-id');
          if (uniqueId === targetUniqueId) {
            loadPosts();
          }
        });

        // Filter Click Event
        filterContainer.find('li').on('click', function () {
          filterContainer.find('li').removeClass('active');
          $(this).addClass('active');
          let category = $(this).data('category');
          lastLoadedPage = 1;

          if (io) { io.disconnect(); io = null; }

          loadPosts(category, 1);
        });



        // Pagination click event
        $(document).on('click', `#pagination-${uniqueId} button`, function () {
          let page = $(this).data('page');
          let category = filterContainer.find('li.active').data('category') || 'all';
          loadPosts(category, page);
        });
        
        // LOAD MORE (only when enabled)
        if (showPaginationFlag && paginationMode === 'load_more') {
          $this.off('click.fpg').on('click.fpg', '.fpg-load-more', function (e) {
            e.preventDefault();
            const category = filterContainer.find('li.active').data('category') || 'all';
            loadPosts(category, lastLoadedPage + 1);
          });
        }

        //Initial load
        loadPosts();

      });

      //Run after AJAX completes
      $(document).ajaxComplete(function () {
        modifyGridStructure();
      });
    });
  });

});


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
  let currentModel;

  // Initialize the widget when it's opened in the editor
  function initializeWidget(panel, model) {
    if (model.get('widgetType') !== 'blog_grid_filter') return;

    currentModel = model;

    const postTypeField = panel.$el.find('select[data-setting="post_type"]');
    const includeField = panel.$el.find('select[data-setting="include_categories"]');
    const excludeField = panel.$el.find('select[data-setting="exclude_categories"]');
    const postType = model.get('settings').get('post_type');

    // Populate initially
    updateCategoryOptions(postType, includeField, excludeField, currentModel);

    // On post type change
    postTypeField.off('change.fpgPostType').on('change.fpgPostType', function () {
      const newPostType = $(this).val();

      // Clear UI immediately to avoid showing old options for a moment
      includeField.empty();
      excludeField.empty();

      updateCategoryOptions(newPostType, includeField, excludeField, model);
    });

  }

  function updateCategoryOptions(postType, includeField, excludeField, model = null) {
    if (!postType) return;

    $.ajax({
      type: 'POST',
      url: flexipostgridbuilder_params.ajax_url,
      data: {
        action: 'flexipostgridbuilder_fetch_categories',
        post_type: postType,
        security: flexipostgridbuilder_params.security
      },
      success: function (response) {
        if (response.success) {
          // Save current selected values from model
          const settings = model ? model.get('settings') : currentModel?.get('settings');
          const selectedInclude = (settings?.get('include_categories') || []).map(String);
          const selectedExclude = (settings?.get('exclude_categories') || []).map(String);

          // Clear and rebuild <select> options
          includeField.empty();
          excludeField.empty();

          $.each(response.data, function (id, name) {
            includeField.append($('<option>', { value: String(id), text: name }));
            excludeField.append($('<option>', { value: String(id), text: name }));
          });

          // Restore selections ONLY if those terms still exist in new taxonomy
          const availableIds = Object.keys(response.data).map(String);

          const finalInclude = selectedInclude.filter(v => availableIds.includes(v));
          const finalExclude = selectedExclude.filter(v => availableIds.includes(v));

          // Update UI + elementor model (important)
          includeField.val(finalInclude).trigger('change');
          excludeField.val(finalExclude).trigger('change');

          // If old values are not valid for new post type, wipe them from model
          if (settings) {
            settings.set('include_categories', finalInclude);
            settings.set('exclude_categories', finalExclude);
          }
        }
      }

    });
  }

  //Elementor hook for widget panel open
  if (typeof elementor !== 'undefined') {
    elementor.hooks.addAction('panel/open_editor/widget', initializeWidget);
  } else {
    $(window).on('elementor:init', function () {
      elementor.hooks.addAction('panel/open_editor/widget', initializeWidget);
    });
  }

  // Detect when any section gets the "e-open" class
  function watchEOpenSections() {
    if (!currentModel || currentModel.get('widgetType') !== 'blog_grid_filter') return;

    const $openSections = $('.elementor-control-content_section.e-open');
    $openSections.each(function () {
      const $section = $(this);

      if ($section.data('eopen-processed')) return;

      $section.data('eopen-processed', true);

      const postType = currentModel.get('settings').get('post_type');
      const panel = elementor.getPanelView();
      const includeField = panel.$el.find('[data-setting="include_categories"]');
      const excludeField = panel.$el.find('[data-setting="exclude_categories"]');

      updateCategoryOptions(postType, includeField, excludeField);
    });
  }

  // Start persistent interval (runs until widget changes)
  let persistentWatcher = setInterval(watchEOpenSections, 500);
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