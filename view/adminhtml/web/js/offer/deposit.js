define([
    'jquery',
    'mage/translate',
    'Magento_Ui/js/modal/alert'
], function ($, $t, alert) {
    'use strict';

    $.widget('mage.offerDeposit', {
        options: {
            saveUrl: '',
            entityId: ''
        },

        /**
         * Initialize widget
         */
        _create: function () {
            this.bindEvents();
        },

        /**
         * Bind events
         */
        bindEvents: function () {
            var self = this;

            // Bind save deposit button
            this.element.on('click', '#save-deposit-btn', function (e) {
                e.preventDefault();
                self.saveDeposit();
            });

            // Optional: Auto-save on input blur
            this.element.on('blur', '#deposit_amount', function () {
                if ($(this).data('auto-save')) {
                    self.saveDeposit();
                }
            });
        },

        /**
         * Save deposit amount
         */
        saveDeposit: function () {
            var self = this;
            var depositAmount = this.element.find('#deposit_amount').val();
            var blockSelector = this.element;

            // Validate amount
            if (!depositAmount || parseFloat(depositAmount) < 0) {
                alert({
                    title: $t('Error'),
                    content: $t('Please enter a valid deposit amount.')
                });
                return;
            }

            // Show loader
            blockSelector.trigger('processStart');

            // Prepare data
            var requestData = {
                entity_id: this.options.entityId,
                deposit_amount: depositAmount,
                block: 'summary_totals',
                json: true
            };

            // Send AJAX request
            $.ajax({
                url: this.options.saveUrl,
                type: 'POST',
                data: requestData,
                dataType: 'html',
                success: function (response) {
                    self.handleSuccess(response, blockSelector);
                },
                error: function (xhr, status, error) {
                    self.handleError(xhr, blockSelector);
                },
                complete: function () {
                    blockSelector.trigger('processStop');
                }
            });
        },

        /**
         * Handle successful response
         */
        handleSuccess: function(response) {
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
                    content: parsedResponse.message || $t('An error occurred')
                });
                return;
            }

            this._updatePageBlocks(parsedResponse);
            this.showSuccessMessage($t('Deposit amount has been saved successfully.'));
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
         * Update page blocks
         */
        _updatePageBlocks: function(response) {
            var self = this;

            // Define which blocks need to be updated (exclude system keys)
            var systemKeys = ['reload', 'ajaxExpired', 'ajaxRedirect', 'message', 'header', 'redirect_url', 'success'];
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
         * Handle error response
         */
        handleError: function (xhr, blockSelector) {
            var errorMessage = $t('An error occurred while saving the deposit amount.');

            alert({
                title: $t('Error'),
                content: errorMessage
            });
        },

        /**
         * Show success message
         */
        showSuccessMessage: function (message) {
            alert({
                title: $t('Success'),
                content: message
            });
        }
    });

    return $.mage.offerDeposit;
});
