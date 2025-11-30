/**
 * Copyright © Orangecat. All rights reserved.
 * See COPYING.txt for license details.
 */

/* jshint jquery:true browser:true */
/* global Ajax:true alert:true FORM_KEY:true */

define([
    'jquery',
    'mage/backend/form',
    'jquery/ui',
    'prototype'
], function ($) {
    'use strict';

    $.widget('mage.categoryForm', $.mage.form, {
        options: {
            categoryIdSelector: 'input[name="category[category_id]"]',
            categoryPathSelector: 'input[name="category[path]"]'
        },

        /**
         * Form creation
         * @protected
         * @override
         */
        _create: function () {
            this._super();
            $('body').on('categoryMove.tree', $.proxy(this.refreshPath, this));
        },

        /**
         * Sending ajax to server to refresh field 'category[path]'
         * @protected
         */
        refreshPath: function () {
            var that = this,
                categoryId = this.element.find(this.options.categoryIdSelector).prop('value');

            if (!categoryId) {
                return false;
            }

            $.ajax({
                type: 'POST',
                url: this.options.refreshUrl,
                dataType: 'json',
                data: {
                    form_key: FORM_KEY // eslint-disable-line camelcase
                }
            }).done(function (data) {
                that._refreshPathSuccess(data);
            }).fail(function () {
                alert('Error occurred while refreshing category path.');
            });
        },

        /**
         * Handle successful response from path refresh request
         * @param {Object} response - Server response
         * @param {boolean} response.error - Error flag
         * @param {string} response.message - Error message
         * @param {string} response.id - Category ID
         * @param {string} response.path - Category path
         * @protected
         */
        _refreshPathSuccess: function (response) {
            var categoryId = this.element.find(this.options.categoryIdSelector).prop('value');

            if (response.error) {
                alert(response.message);
            } else if (categoryId === response.id) {
                this.element.find(this.options.categoryPathSelector)
                    .prop('value', response.path);
            }
        }
    });

    return $.mage.categoryForm;
});
