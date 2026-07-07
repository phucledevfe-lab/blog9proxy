/* admin-category.js — Category thumbnail media picker (Phase 1) */
(function ($) {
    'use strict';

    /**
     * Open the WP media picker and populate the thumbnail field
     * inside the given $container element.
     *
     * @param {jQuery} $container  Closest .proxy-thumbnail-field or .proxy-thumbnail-wrap
     */
    function openMediaPicker($container) {
        var frame = wp.media({
            title: (window.proxyCatAdmin && proxyCatAdmin.mediaTitle) || 'Chọn ảnh thumbnail',
            button: {
                text: (window.proxyCatAdmin && proxyCatAdmin.mediaBtn) || 'Chọn ảnh này',
            },
            multiple: false,
            library: { type: 'image' },
        });

        frame.on('select', function () {
            var attachment = frame.state().get('selection').first().toJSON();

            // Prefer medium size for the preview, fall back to full URL
            var previewUrl =
                attachment.sizes && attachment.sizes.medium
                    ? attachment.sizes.medium.url
                    : attachment.url;

            $container.find('.proxy-thumbnail-id').val(attachment.id);
            $container.find('.proxy-thumbnail-preview').attr('src', previewUrl).css('display', 'block');
            $container.find('.proxy-remove-thumbnail-btn').css('display', 'inline-flex');
        });

        frame.open();
    }

    // -- Upload button --
    $(document).on('click', '.proxy-upload-thumbnail-btn', function (e) {
        e.preventDefault();
        openMediaPicker($(this).closest('.proxy-thumbnail-field, .proxy-thumbnail-wrap'));
    });

    // -- Remove button --
    $(document).on('click', '.proxy-remove-thumbnail-btn', function (e) {
        e.preventDefault();
        var $container = $(this).closest('.proxy-thumbnail-field, .proxy-thumbnail-wrap');
        $container.find('.proxy-thumbnail-id').val('');
        $container.find('.proxy-thumbnail-preview').css('display', 'none').attr('src', '');
        $(this).css('display', 'none');
    });

}(jQuery));
