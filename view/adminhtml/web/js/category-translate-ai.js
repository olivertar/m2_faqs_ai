/**
 * Category AI Translation Module
 * Handles AJAX translation of category fields using AI services
 */
define([
    'jquery',
    'Magento_Ui/js/modal/alert',
    'Magento_Ui/js/modal/confirm',
    'mage/translate'
], function ($, alert, confirm, $t) {
    'use strict';

    return function (config, element) {
        var $button = $(element);
        
        $button.on('click', function () {
            // Extract store_id from URL path (e.g., /store/2/)
            var storeIdMatch = window.location.pathname.match(/\/store\/(\d+)/);
            var storeId = storeIdMatch ? parseInt(storeIdMatch[1], 10) : 0;

            if (storeId === 0) {
                alert({
                    title: $t('Error'),
                    content: $t('AI translation is only available for specific store views, not "All Store Views".')
                });
                return;
            }

            // Gather field values
            var fields = {
                name: $('#category_name').val(),
                url_key: $('#category_url_key').val(),
                description: getEditorContent('category_description'),
                meta_title: $('#category_meta_title').val(),
                meta_description: $('#category_meta_description').val(),
                meta_keywords: $('#category_meta_keywords').val()
            };

            // Validate that at least one field has content
            var hasContent = Object.values(fields).some(function(value) {
                return value && value.trim() !== '';
            });

            if (!hasContent) {
                alert({
                    title: $t('Error'),
                    content: $t('No content available to translate.')
                });
                return;
            }

            // Show confirmation dialog
            confirm({
                title: $t('Translate with AI'),
                content: $t('This will translate the category fields to the language of the selected store view. Continue?'),
                actions: {
                    confirm: function () {
                        translateFields(config.translateUrl, storeId, fields);
                    }
                }
            });
        });

        /**
         * Get content from WYSIWYG editor
         */
        function getEditorContent(fieldId) {
            var editorId = fieldId;
            
            // Try TinyMCE 4
            if (typeof tinyMCE !== 'undefined') {
                var editor = tinyMCE.get(editorId);
                if (editor) {
                    return editor.getContent();
                }
            }

            // Fallback to textarea
            return $('#' + fieldId).val() || '';
        }

        /**
         * Set content to WYSIWYG editor
         */
        function setEditorContent(fieldId, content) {
            var editorId = fieldId;
            
            // Try TinyMCE 4
            if (typeof tinyMCE !== 'undefined') {
                var editor = tinyMCE.get(editorId);
                if (editor) {
                    editor.setContent(content);
                    return;
                }
            }

            // Fallback to textarea
            $('#' + fieldId).val(content);
        }

        /**
         * Send AJAX request to translate fields
         */
        function translateFields(url, storeId, fields) {
            $.ajax({
                url: url,
                type: 'POST',
                dataType: 'json',
                data: {
                    form_key: window.FORM_KEY,
                    store_id: storeId,
                    name: fields.name,
                    url_key: fields.url_key,
                    description: fields.description,
                    meta_title: fields.meta_title,
                    meta_description: fields.meta_description,
                    meta_keywords: fields.meta_keywords
                },
                beforeSend: function () {
                    $button.prop('disabled', true).text($t('Translating...'));
                },
                success: function (response) {
                    if (response.success) {
                        // Update fields with translated content
                        if (response.data.name) {
                            $('#category_name').val(response.data.name);
                        }
                        if (response.data.url_key) {
                            $('#category_url_key').val(response.data.url_key);
                        }
                        if (response.data.description) {
                            setEditorContent('category_description', response.data.description);
                        }
                        if (response.data.meta_title) {
                            $('#category_meta_title').val(response.data.meta_title);
                        }
                        if (response.data.meta_description) {
                            $('#category_meta_description').val(response.data.meta_description);
                        }
                        if (response.data.meta_keywords) {
                            $('#category_meta_keywords').val(response.data.meta_keywords);
                        }

                        alert({
                            title: $t('Success'),
                            content: response.message
                        });
                    } else {
                        alert({
                            title: $t('Error'),
                            content: response.message
                        });
                    }
                },
                error: function () {
                    alert({
                        title: $t('Error'),
                        content: $t('An error occurred while translating. Please try again.')
                    });
                },
                complete: function () {
                    $button.prop('disabled', false).text($t('Translate with AI'));
                }
            });
        }
    };
});
