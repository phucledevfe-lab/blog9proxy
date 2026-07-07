/**
 * customize-l2.js
 *
 * Searchable multi-select post picker for Proxy_L2_Featured_Posts_Control.
 * The control HTML is PHP-rendered (render_content), so it is always in the DOM.
 * This script adds search + tag interactivity and syncs value back to WP Customizer.
 */
(function ($) {
    'use strict';

    // Register the constructor so WP calls ready() after the control mounts.
    wp.customize.controlConstructor['proxy_l2_featured_posts'] =
        wp.customize.Control.extend({
            ready: function () {
                initControl(this.container, this);
            }
        });

    // ── core init ─────────────────────────────────────────────────────────────
    function initControl($container, ctrl) {
        var $fps     = $container.find('.proxy-fps');
        if (!$fps.length || $fps.data('fps-ready')) return;
        $fps.data('fps-ready', true);

        var $sel     = $fps.find('.proxy-fps__selected');
        var $search  = $fps.find('.proxy-fps__search');
        var $results = $fps.find('.proxy-fps__results');
        var $hidden  = $fps.find('.proxy-fps__value');
        var lang     = $fps.data('lang');
        var debounce;

        // ── live search ───────────────────────────────────────────────────────
        $search.on('input', function () {
            clearTimeout(debounce);
            var q = $.trim($(this).val());
            if (q.length < 2) { $results.empty().hide(); return; }

            debounce = setTimeout(function () {
                $.post(proxyCustomizeL2.ajaxUrl, {
                    action : 'proxy_l2_search_posts',
                    search : q,
                    lang   : lang,
                    _nonce : proxyCustomizeL2.nonce
                })
                .done(function (res) {
                    $results.empty();
                    if (!res.success || !res.data.length) { $results.hide(); return; }
                    $.each(res.data, function (i, post) {
                        $('<li>').attr('data-id', post.id).text(post.title).appendTo($results);
                    });
                    $results.show();
                });
            }, 280);
        });

        // ── select a result ───────────────────────────────────────────────────
        $results.on('click', 'li', function () {
            var id    = $(this).data('id');
            var title = $(this).text();
            if ($sel.find('[data-id="' + id + '"]').length === 0) {
                makeTag(id, title).appendTo($sel);
                syncValue($hidden, $sel, ctrl);
            }
            $search.val('').trigger('input').focus();
            $results.empty().hide();
        });

        // ── remove a tag ──────────────────────────────────────────────────────
        $sel.on('click', 'button', function () {
            $(this).closest('li').remove();
            syncValue($hidden, $sel, ctrl);
        });

        // ── close dropdown on outside click ───────────────────────────────────
        $(document).on('click.fps-' + lang, function (e) {
            if (!$fps.is(e.target) && !$fps.has(e.target).length) {
                $results.empty().hide();
            }
        });
    }

    // ── helpers ───────────────────────────────────────────────────────────────
    function makeTag(id, title) {
        return $('<li>').attr('data-id', id)
            .append($('<span>').text(title))
            .append(
                $('<button>').attr({ type: 'button', 'aria-label': 'Remove' }).html('&#x2715;')
            );
    }

    function syncValue($hidden, $sel, ctrl) {
        var ids = [];
        $sel.find('li').each(function () { ids.push($(this).data('id')); });
        var val = ids.join(',');

        // Update the hidden input (connected to WP via $this->link() data attribute)
        $hidden.val(val).trigger('change');

        // Also update the setting object directly for instant Customizer feedback
        if (ctrl && ctrl.setting) {
            ctrl.setting.set(val);
        }
    }

}(jQuery));
