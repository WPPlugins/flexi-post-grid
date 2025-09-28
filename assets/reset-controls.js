/* reset-controls.js — Flexi Post Grid
 * Reset ONLY the Style tab controls for the current blog_grid_filter widget
 */
(function ($) {
  function fallbackDefault(ctrl) {
    const t = (ctrl && ctrl.type) ? String(ctrl.type).toLowerCase() : '';
    switch (t) {
      case 'switcher': return '';
      case 'select2':  return ctrl.multiple ? [] : '';
      case 'slider':
      case 'number':
      case 'color':
      case 'dimensions':
      case 'text':
      case 'textarea':
      case 'url':
      case 'select':
      case 'choose':
      case 'icons':
      default: return '';
    }
  }

  function controlDefault(ctrl) {
    if (!ctrl) return '';
    if (typeof ctrl.default !== 'undefined') return ctrl.default;

    // group-control fields default support
    if (ctrl.fields && typeof ctrl.fields === 'object') {
      const out = {};
      Object.keys(ctrl.fields).forEach((k) => {
        const f = ctrl.fields[k];
        out[k] = typeof f.default !== 'undefined' ? f.default : '';
      });
      return out;
    }
    return fallbackDefault(ctrl);
  }

  const SKIP_KEYS = new Set(['_id','__globals__','__dynamic__','_element_id','_css_classes']);

  elementor.hooks.addAction('panel/open_editor/widget', function (panel, model) {
    if (!model || model.get('widgetType') !== 'blog_grid_filter') return;

    const poll = setInterval(() => {
      const $btn = panel.$el.find('.elementor-button-reset-style').first();
      if (!$btn.length) return;

      clearInterval(poll);

      $btn.off('click.gxResetStyle').on('click.gxResetStyle', function (e) {
        e.preventDefault();

        const container = elementor.getContainer(model.get('id'));
        if (!container || !container.settings) return;

        const settingsModel = container.settings;
        const controls = settingsModel.controls || model.controls || {};

        const payload = {};

        Object.keys(controls).forEach((key) => {
          if (SKIP_KEYS.has(key)) return;
          const ctrl = controls[key];

          // 🔑 Only controls on the STYLE tab
          const tab = ctrl && ctrl.tab ? String(ctrl.tab).toLowerCase() : '';
          if (tab !== 'style') return;

          // skip headings/raw_html pseudo-controls
          const type = ctrl && ctrl.type ? String(ctrl.type).toLowerCase() : '';
          if (type === 'raw_html' || type === 'heading') return;

          const defVal = controlDefault(ctrl);

          if (type === 'select2' && ctrl.multiple && !Array.isArray(defVal)) {
            payload[key] = [];
          } else {
            payload[key] = defVal;
          }
        });

        // apply defaults to STYLE controls only
        settingsModel.set(payload, { silent: true });
        Object.keys(payload).forEach((k) => settingsModel.trigger(`change:${k}`));

        try { container.render(); }
        catch (_) { if (elementor.reloadPreview) elementor.reloadPreview(); }

        if (elementor.saver && elementor.saver.setFlagEditorChange) {
          elementor.saver.setFlagEditorChange(true);
        }

        try {
          if (elementor.notifications && elementor.notifications.showToast) {
            elementor.notifications.showToast({ message: 'Style controls reset.' });
          }
        } catch (_) {}
      });
    }, 250);
  });
})(jQuery);
