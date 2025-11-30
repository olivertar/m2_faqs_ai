/**
 * Copyright © Orangecat. All rights reserved.
 */

define([
    'jquery'
], function ($) {
    'use strict';

    /**
     * Submit category form with active tab preservation
     * @private
     */
    var categorySubmit = function () {
        var activeTab = $('#active_tab_id');

        if (activeTab.length) {
            if (activeTab[0].tabsJsObject && activeTab[0].tabsJsObject.tabs('activeAnchor')) {
                activeTab.val(activeTab[0].tabsJsObject.tabs('activeAnchor').prop('id'));
            }
        }

        // Submit form
        $('#category_edit_form').trigger('submit');
    };

    /**
     * Category form submit handler
     * @param {Object} config - Configuration object
     * @param {HTMLElement} element - DOM element
     * @returns {void}
     */
    return function (config, element) {
        config = config || {};

        $(element).on('click', function (event) {
            event.preventDefault();
            categorySubmit();
        });
    };
});
