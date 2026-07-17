jQuery(document).ready(function($) {
    // Initialize the WordPress color picker on palette fields.
    if ($.fn.wpColorPicker) {
        $('.final-gear-color-field').wpColorPicker();
    }

    $('.upload-svg-btn').click(function(e) {
        e.preventDefault();

        var button = $(this);
        var id_input = button.prev('input');
        var preview = button.parent().find('.svg-preview');
        
        var frame = wp.media({
            title: 'Select SVG Icon',
            button: { text: 'Use Icon' },
            multiple: false,
            library: { type: 'image' }
        });

        frame.on('select', function() {
            var attachment = frame.state().get('selection').first().toJSON();
            id_input.val(attachment.id);
            preview.html('<img src="' + attachment.url + '" style="width:30px;height:30px;">');
        });
        frame.open();
    });
});



