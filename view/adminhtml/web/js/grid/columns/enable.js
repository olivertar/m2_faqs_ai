/**
 * Copyright © Orangecat. All rights reserved.
 * See COPYING.txt for license details.
 */

define([
    'Magento_Ui/js/grid/columns/select'
], function (Column) {
    'use strict';

    return Column.extend({
        defaults: {
            bodyTmpl: 'ui/grid/cells/html'
        },

        /**
         * Get formatted label with severity styling
         *
         * @param {Object} record - Grid record object
         * @returns {String} Formatted label with HTML styling
         */
        getLabel: function (record) {
            var label = this._super(record),
                enabledStatus = record.enabled;

            if (label === '') {
                return label;
            }

            switch (enabledStatus) {
                case '1':
                    return this._wrapLabel(label, 'grid-severity-notice');
                case '0':
                case '2':
                    return this._wrapLabel(label, 'grid-severity-critical');
                default:
                    return label;
            }
        },

        /**
         * Wrap label with severity styling
         *
         * @param {String} label - Original label text
         * @param {String} cssClass - CSS class for styling
         * @returns {String} Wrapped label with HTML
         * @private
         */
        _wrapLabel: function (label, cssClass) {
            return '<span class="' + cssClass + '"><span>' + label + '</span></span>';
        }
    });
});
