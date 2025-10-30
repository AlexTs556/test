define([
    'jquery',
    'mage/translate',
    'OneMoveTwo_Offer/js/offer/file-manager'
], function ($, $t, FileManager) {
    'use strict';

    $.widget('mage.offerFormInfo', {
        options: {
            formSelector: '#offer_info',
            existingFiles: [],
            mediaUrl: '',
            is_editable: '',
            offerId: null,
            ajaxUrl: null,
            updateBlocks: ['offer_tab_summary'] // Blocks to update
        },

        // File manager instance
        fileManager: null,

        /**
         * Initialize widget
         */
        _create: function() {
            this._initFileManager();
            this._bindEvents();
            this._initAutoGenerate();
        },

        /**
         * Initialize file manager
         */
        _initFileManager: function() {
            // Create file manager instance
            this.fileManager = FileManager();

            // Initialize with required parameters
            this.fileManager.init({
                container: '#offer-info-container',
                namespace: 'offer-info',
                fieldName: 'offer[attachments]',
                existingFiles: this.options.existingFiles || [],
                mediaUrl: this.options.mediaUrl,
                is_editable: this.options.is_editable,
                validation: {
                    maxFileSize: 10 * 1024 * 1024,
                    allowedTypes: ['image/jpeg', 'image/png', 'image/gif', 'application/pdf']
                }
            });
        },

        /**
         * Bind events
         */
        _bindEvents: function() {
            var self = this;
            var $form = $(this.options.formSelector);

            $(document).on('click', '#offer_info .btn-primary', function(e) {
                e.preventDefault();
                self._submitForm();
            });

            // Auto generate checkbox
            $('#auto_generate').on('change', function() {
                self._toggleOfferNumberInput(this.checked);
            });
        },

        /**
         * Initialize auto-generation logic
         */
        _initAutoGenerate: function() {
            // Always set checkbox to checked state on load
            $('#auto_generate').prop('checked', true);
            this._toggleOfferNumberInput(true);
        },

        /**
         * Toggle offer number input field
         */
        _toggleOfferNumberInput: function(isChecked) {
            var $offerNumberInput = $('#offer_number');

            if (isChecked) {
                // Disable field when auto-generate is enabled
                $offerNumberInput.addClass('disabled').prop('readonly', true);
            } else {
                // Enable field when auto-generate is disabled
                $offerNumberInput.removeClass('disabled').prop('readonly', false);
            }
        },

        /**
         * Submit form
         */
        _submitForm: function() {
            var $form = $(this.options.formSelector);
            var formData = new FormData();

            // Collect main form data
            $form.serializeArray().forEach(function(field) {
                formData.append(field.name, field.value);
            });

            // Add files from file manager
            if (this.fileManager) {
                var fileFormData = this.fileManager.getFormData();
                // Add FileManager data to main FormData
                var entries = fileFormData.entries();
                var entry = entries.next();
                while (!entry.done) {
                    formData.append(entry.value[0], entry.value[1]);
                    entry = entries.next();
                }
            }

            // Add standard Magento parameters
            formData.append('form_key', $('input[name="form_key"]').val());
            formData.append('json', '1');
            formData.append('update_offer', 1);

            // Add blocks for update
            if (this.options.updateBlocks && this.options.updateBlocks.length > 0) {
                formData.append('block', this.options.updateBlocks.join(','));
            }

            // Send request
            var submitUrl = this.options.ajaxUrl || $form.attr('action');
            var self = this;

            $.ajax({
                url: submitUrl,
                type: 'POST',
                data: formData,
                dataType: 'text',
                processData: false,
                contentType: false,
                showLoader: true,
                success: function(response) {
                    self._handleSuccess(response);
                },
                error: function(xhr) {
                    self._handleError(xhr);
                }
            });
        },

        /**
         * Handle successful response
         */
        _handleSuccess: function(response) {
            var parsedResponse = this._parseResponse(response);

            if (!parsedResponse) {
                this._showError($t('Invalid response format'));
                return;
            }

            // Handle special cases
            if (parsedResponse.reload) {
                location.reload();
                return;
            }

            if (parsedResponse.error) {
                this._showError(parsedResponse.message || $t('An error occurred'));
                return;
            }

            if (parsedResponse.ajaxExpired && parsedResponse.ajaxRedirect) {
                window.location.href = parsedResponse.ajaxRedirect;
                return;
            }

            // Update page blocks
            this._updatePageBlocks(parsedResponse);

            // Show success message
            var successMessage = parsedResponse.message || $t('Offer saved successfully');
            this._showSuccess(successMessage);
        },

        /**
         * Parse server response
         */
        _parseResponse: function(response) {
            if (typeof response === 'object') {
                return response;
            }

            if (typeof response === 'string') {
                // Check if response starts with <script> (HTML response)
                if (response.trim().indexOf('<script>') === 0) {
                    return this._extractJsonFromScript(response);
                } else {
                    // Try to parse as direct JSON
                    try {
                        return JSON.parse(response);
                    } catch (e) {
                        return null;
                    }
                }
            }

            return null;
        },

        /**
         * Extract JSON from script tag
         */
        _extractJsonFromScript: function(response) {
            var jsonStart = response.indexOf('{');
            var jsonEnd = response.lastIndexOf('}') + 1;

            if (jsonStart !== -1 && jsonEnd !== -1) {
                var jsonPart = response.substring(jsonStart, jsonEnd);
                try {
                    return JSON.parse(jsonPart);
                } catch (e) {
                    return null;
                }
            }

            return null;
        },

        /**
         * Update page blocks
         */
        _updatePageBlocks: function(response) {
            var self = this;

            // Define which blocks need to be updated (exclude system keys)
            var systemKeys = ['error', 'reload', 'ajaxExpired', 'ajaxRedirect', 'message', 'header', 'redirect_url', 'success'];
            var blocksToUpdate = Object.keys(response).filter(function(key) {
                return systemKeys.indexOf(key) === -1;
            });

            blocksToUpdate.forEach(function(blockName) {
                if (response[blockName]) {
                    self._updatePageBlock(blockName, response[blockName]);
                }
            });
        },

        /**
         * Update individual block
         */
        _updatePageBlock: function(blockName, blockHtml) {
            var blockId = 'offer-' + blockName;
            var $block = $('#' + blockId);

            if ($block.length) {
                $block.html(blockHtml);
                $block.trigger('contentUpdated');
            }
        },

        /**
         * Handle submit error
         */
        _handleError: function(xhr) {
            var message = $t('An error occurred while saving the offer');

            try {
                var response = JSON.parse(xhr.responseText);
                if (response.message) {
                    message = response.message;
                }
            } catch (e) {
                // Use default message
            }

            this._showError(message);
        },

        /**
         * Show success message
         */
        _showSuccess: function(message) {
            alert(message); // Simple implementation - can be replaced with toast
        },

        /**
         * Show error message
         */
        _showError: function(message) {
            alert(message); // Simple implementation - can be replaced with toast
        },

        /**
         * Destroy widget
         */
        _destroy: function() {
            // Destroy file manager
            if (this.fileManager && typeof this.fileManager.destroy === 'function') {
                this.fileManager.destroy();
            }

            // Unbind events
            $(this.options.formSelector).off();
            $('#auto_generate').off();

            this._super();
        }
    });

    return $.mage.offerFormInfo;
});
