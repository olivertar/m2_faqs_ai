/**
 * FAQ Toggle Component
 * Handles expand/collapse functionality for FAQ items and categories
 * Compatible with both jQuery and Cash
 */
define(['jquery'], function ($) {
    'use strict';

    return function (config, element) {
        var $element = $(element);

        // Add slideToggle polyfill for Cash if needed
        if (!$.fn.slideToggle) {
            $.fn.slideToggle = function (duration) {
                duration = duration || 300;
                return this.each(function () {
                    var el = this;
                    var $el = $(el);
                    var isHidden = $el.css('display') === 'none';

                    if (isHidden) {
                        // Show element
                        $el.css({ display: 'block', height: 0, overflow: 'hidden' });
                        var targetHeight = el.scrollHeight;
                        $el.css({ transition: 'height ' + duration + 'ms ease', height: targetHeight + 'px' });

                        setTimeout(function () {
                            $el.css({ height: '', overflow: '', transition: '' });
                        }, duration);
                    } else {
                        // Hide element
                        var currentHeight = el.scrollHeight;
                        $el.css({ height: currentHeight + 'px', overflow: 'hidden' });

                        setTimeout(function () {
                            $el.css({ transition: 'height ' + duration + 'ms ease', height: 0 });
                        }, 10);

                        setTimeout(function () {
                            $el.css({ display: 'none', height: '', overflow: '', transition: '' });
                        }, duration + 10);
                    }
                });
            };
        }

        // Toggle categories and FAQs
        $element.off('click', '.category-toggle, .faq-toggle').on('click', '.category-toggle, .faq-toggle', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (e.stopImmediatePropagation) {
                e.stopImmediatePropagation();
            }

            var $btn = $(this);
            var $content = $btn.closest('.category-title, .faq-question').next();
            var isExpanded = $btn.attr('aria-expanded') === 'true';

            $btn.attr('aria-expanded', !isExpanded);
            $content.slideToggle(300);
        });

    };
});