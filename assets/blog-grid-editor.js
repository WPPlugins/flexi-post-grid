jQuery(window).on('elementor/frontend/init', function () {
  elementorFrontend.hooks.addAction('frontend/element_ready/blog_grid_filter.default', function ($scope, $) {
    const postsContainer = $scope.find('.blog-posts-container');
    const readMoreButtons = $scope.find('.read-more');

    // console.log('Widget initialized in editor:', $scope);

    if (elementor.isEditMode()) {
      const model = $scope.data('model');

      if (!model) {
        console.warn('Elementor model not found.');
        return;
      }

      //console.log('Listening for hover animation changes...');

      model.on('change:button_hover_animation', function () {
        const newAnim = model.get('settings').get('button_hover_animation');
        const newClass = newAnim ? `elementor-animation-${newAnim}` : '';

        // console.log('Selected animation:', newAnim);
        // console.log('New class to apply:', newClass);

        readMoreButtons.each(function () {
          const $btn = $(this);
          // Remove existing animation class
          $btn.removeClass(function (index, className) {
            const matched = (className.match(/(^|\s)elementor-animation-\S+/g) || []);
            if (matched.length) console.log('Removing old animation classes:', matched);
            return matched.join(' ');
          });

          // Add new animation class
          if (newClass) {
            // console.log('Applying new animation class to button:', $btn);
            $btn.addClass(newClass);
          }
        });
      });
    }
  });
});