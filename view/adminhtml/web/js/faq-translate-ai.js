/**
 * FAQ AI Translation functionality
 */
define([
    'jquery',
    'Magento_Ui/js/modal/alert',
    'Magento_Ui/js/modal/confirm',
    'mage/translate',
    'loader'
], function ($, alert, confirm, $t) {
    'use strict';

    window.faqTranslateAi = {
        translateUrl: null,
        
        /**
         * Initialize
         */
        init: function(translateUrl) {
            this.translateUrl = translateUrl;
        },
        
        /**
         * Translate FAQ content
         */
        translate: function() {
            var self = this;
            var question = $('#faq_question').val();
            var answer = this.getEditorContent();
            var storeId = this.getStoreId();
            
            console.log('FAQ Translate AI - Store ID:', storeId);
            console.log('FAQ Translate AI - Current URL:', window.location.href);
            
            if (!question && !answer) {
                alert({
                    title: $t('No Content'),
                    content: $t('Please enter question or answer to translate.')
                });
                return;
            }
            
            confirm({
                title: $t('Translate with AI'),
                content: $t('This will replace current content with AI translation. Continue?'),
                actions: {
                    confirm: function() {
                        self.performTranslation(question, answer, storeId);
                    }
                }
            });
        },
        
        /**
         * Perform AJAX translation
         */
        performTranslation: function(question, answer, storeId) {
            var self = this;
            
            $('body').loader('show');
            
            $.ajax({
                url: this.translateUrl,
                type: 'POST',
                dataType: 'json',
                data: {
                    question: question,
                    answer: answer,
                    store_id: storeId,
                    form_key: window.FORM_KEY
                },
                success: function(response) {
                    $('body').loader('hide');
                    
                    if (response.success) {
                        // Update question
                        if (response.data.question) {
                            $('#faq_question').val(response.data.question);
                        }
                        
                        // Update answer (WYSIWYG editor)
                        if (response.data.answer) {
                            self.setEditorContent(response.data.answer);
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
                error: function(xhr, status, error) {
                    $('body').loader('hide');
                    alert({
                        title: $t('Error'),
                        content: $t('Translation request failed: %1').replace('%1', error)
                    });
                }
            });
        },
        
        /**
         * Get WYSIWYG editor content
         */
        getEditorContent: function() {
            var editorId = 'faq_answer';
            
            // Try TinyMCE first
            if (typeof tinyMCE !== 'undefined') {
                var editor = tinyMCE.get(editorId);
                if (editor) {
                    return editor.getContent();
                }
            }
            
            // Fallback to textarea
            return $('#' + editorId).val();
        },
        
        /**
         * Set WYSIWYG editor content
         */
        setEditorContent: function(content) {
            var editorId = 'faq_answer';
            
            // Try TinyMCE first
            if (typeof tinyMCE !== 'undefined') {
                var editor = tinyMCE.get(editorId);
                if (editor) {
                    editor.setContent(content);
                    return;
                }
            }
            
            // Fallback to textarea
            $('#' + editorId).val(content);
        },
        
        /**
         * Get current store ID from URL
         */
        getStoreId: function() {
            var storeId = 0;
            
            // Try to extract from URL path: /store/2/
            var match = window.location.pathname.match(/\/store\/(\d+)/);
            if (match && match[1]) {
                storeId = parseInt(match[1]);
                console.log('Store ID from path:', storeId);
                return storeId;
            }
            
            // Try URL query parameter
            var urlParams = new URLSearchParams(window.location.search);
            storeId = urlParams.get('store');
            if (storeId) {
                console.log('Store ID from query:', storeId);
                return parseInt(storeId);
            }
            
            // Fallback: try hidden input or form field
            var storeInput = $('input[name="store"]');
            if (storeInput.length) {
                storeId = parseInt(storeInput.val());
                console.log('Store ID from input:', storeId);
                return storeId;
            }
            
            console.log('Store ID fallback to 0');
            return 0;
        }
    };
    
    return window.faqTranslateAi;
});
