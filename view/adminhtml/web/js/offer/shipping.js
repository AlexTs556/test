define([
    'jquery',
    'mage/translate',
    'Magento_Ui/js/modal/alert'
], function ($, $t, alert) {
    'use strict';

    $.widget('mage.offerFormShipping', {
        options: {
            saveUrl: ''
        },

        /**
         * Initialize widget
         */
        _create: function () {
            this.bindEvents();
            this.initFormState();
        },

        /**
         * Bind events
         */
        bindEvents: function () {
            var self = this;

            // Main checkbox to enable/disable offer shipping
            this.element.on('change', '#use_offer_shipping', function () {
                self.toggleFormState();
            });

            // Free shipping checkbox
            this.element.on('change', '#shipping_free', function () {
                self.handleFreeShippingState();
            });

            // Save button click
            this.element.on('click', '#save_shipping_button', function (e) {
                e.preventDefault();
                self.saveShipping();
            });

            // Form submission
            this.element.on('submit', function (e) {
                e.preventDefault();
                self.saveShipping();
            });
        },

        /**
         * Initialize form state on load
         */
        initFormState: function () {
            this.toggleFormState();
        },

        /**
         * Check if offer shipping is enabled
         */
        isOfferShippingEnabled: function () {
            return $('#use_offer_shipping').is(':checked');
        },

        /**
         * Toggle form state based on main checkbox
         */
        toggleFormState: function () {
            var $formContent = $('#shipping-form-content');
            var $formElements = $formContent.find('input, select, textarea, button').not('#use_offer_shipping');
            var isEnabled = this.isOfferShippingEnabled();

            if (isEnabled) {
                $formContent.removeClass('disabled');
                $formElements.prop('disabled', false);
                this.handleFreeShippingState();
            } else {
                $formContent.addClass('disabled');
                $formElements.prop('disabled', true);
            }
        },

        /**
         * Handle free shipping checkbox state
         */
        handleFreeShippingState: function () {
            if (!this.isOfferShippingEnabled()) return;

            var $shippingPrice = $('#shipping_price');
            var $shippingFree = $('#shipping_free');

            if ($shippingFree.is(':checked')) {
                $shippingPrice.val('0').prop('disabled', true);
            } else {
                $shippingPrice.prop('disabled', false);
            }
        },

        /**
         * Validate form data
         */
        validateForm: function () {
            var errors = [];

            if (!this.isOfferShippingEnabled()) {
                return errors; // No validation needed if shipping is disabled
            }

            var shippingPrice = parseFloat($('#shipping_price').val());
            var shippingFree = $('#shipping_free').is(':checked');

            // Validate shipping price
            if (!shippingFree) {
                if (isNaN(shippingPrice) || shippingPrice < 0) {
                    errors.push($t('Please enter a valid shipping price.'));
                }
            }

            return errors;
        },

        /**
         * Save shipping data
         */
        saveShipping: function () {
            var self = this;
            var errors = this.validateForm();

            if (errors.length > 0) {
                alert({
                    title: $t('Validation Error'),
                    content: errors.join('<br>')
                });
                return;
            }

            // Show loader
            this.element.trigger('processStart');

            // Prepare form data
            var formData = this.element.serialize();
            formData += '&json=true&block=shipping_tab_info,summary_totals';

            // Send AJAX request
            $.ajax({
                url: this.options.saveUrl,
                type: 'POST',
                data: formData,
                dataType: 'html',
                success: function (response) {
                    self.handleSuccess(response);
                },
                error: function (xhr, status, error) {
                    self.handleError(xhr);
                },
                complete: function () {
                    self.element.trigger('processStop');
                }
            });
        },

        /**
         * Handle success response
         */
        handleSuccess: function (response) {
            var parsedResponse = this._parseResponse(response);

            if (!parsedResponse) {
                alert({
                    title: $t('Error'),
                    content: $t('Invalid response format')
                });
                return;
            }

            if (parsedResponse.error) {
                alert({
                    title: $t('Error'),
                    content: parsedResponse.message || $t('An error occurred while saving shipping data.')
                });
                return;
            }

            this._updatePageBlocks(parsedResponse);
            this._showSuccess($t('Shipping information has been saved successfully.'));
        },

        /**
         * Parse response from server
         */
        _parseResponse: function (response) {
            if (typeof response === 'object') {
                return response;
            }

            if (typeof response === 'string') {
                if (response.trim().indexOf('<script>') === 0) {
                    return this._extractJsonFromScript(response);
                } else {
                    try {
                        return JSON.parse(response);
                    } catch (e) {
                        console.warn('Failed to parse response as JSON:', e);
                        return null;
                    }
                }
            }

            return null;
        },

        /**
         * Extract JSON from script tag
         */
        _extractJsonFromScript: function (response) {
            var jsonStart = response.indexOf('{');
            var jsonEnd = response.lastIndexOf('}') + 1;

            if (jsonStart !== -1 && jsonEnd !== -1) {
                var jsonPart = response.substring(jsonStart, jsonEnd);
                try {
                    return JSON.parse(jsonPart);
                } catch (e) {
                    console.error('Failed to parse extracted JSON:', e);
                    return null;
                }
            }

            return null;
        },

        /**
         * Update page blocks
         */
        _updatePageBlocks: function (response) {
            var self = this;
            var systemKeys = ['reload', 'ajaxExpired', 'ajaxRedirect', 'message', 'header', 'redirect_url', 'success'];
            var blocksToUpdate = Object.keys(response).filter(function (key) {
                return systemKeys.indexOf(key) === -1;
            });

            blocksToUpdate.forEach(function (blockName) {
                if (response[blockName]) {
                    self._updatePageBlock(blockName, response[blockName]);
                }
            });
        },

        /**
         * Update individual page block
         */
        _updatePageBlock: function (blockName, blockHtml) {
            var blockId = 'offer-' + blockName;
            var $block = $('#' + blockId);

            if ($block.length) {
                $block.html(blockHtml);
                $block.trigger('contentUpdated');
            } else {
                console.warn('Block not found:', blockId);
            }
        },

        /**
         * Handle error response
         */
        handleError: function(xhr) {
            var message = $t('An error occurred while saving shipping information.');

            try {
                var response = JSON.parse(xhr.responseText);
                if (response.message) {
                    message = response.message;
                }
            } catch (e) {
                console.error(e);
            }

            this._showError(message);
        },

        /**
         * Show success message
         */
        _showSuccess: function(message) {
            alert({
                title: $t('Success'),
                content: message
            });
        },

        /**
         * Show error message
         */
        _showError: function(message) {
            alert({
                title: $t('Error'),
                content: message
            });
        },

        /**
         * Show success message
         */
        showSuccessMessage: function (message) {
            this._showSuccess(message);
        }
    });

    return $.mage.offerFormShipping;
});
