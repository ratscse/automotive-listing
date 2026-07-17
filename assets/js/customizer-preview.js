/**
 * Live preview for Final Gear Auto Customizer colour settings.
 * Each colour setting is bound to its CSS custom property so changes
 * appear instantly in the preview without a refresh.
 */
(function () {
    if (typeof wp === 'undefined' || !wp.customize) {
        return;
    }

    var map = window.fgCustomizerMap || {};

    Object.keys(map).forEach(function (key) {
        var cssVar = map[key];
        wp.customize('final_gear_customizer[' + key + ']', function (setting) {
            setting.bind(function (value) {
                if (value) {
                    document.documentElement.style.setProperty(cssVar, value);
                }
            });
        });
    });
})();
