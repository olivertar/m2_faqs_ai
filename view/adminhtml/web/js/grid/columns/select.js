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
                statusClassMap = {
                    '1': 'grid-severity-notice',
                    '2': 'grid-severity-critical',
                    '3': 'grid-severity-minor'
                };

            if (label !== '' && record.status && statusClassMap[record.status]) {
                label = '<span class="' + statusClassMap[record.status] + '"><span>' + label + '</span></span>';
            }

            return label;
        }
    });
});
