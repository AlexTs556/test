define([
    'jquery',
    'mage/translate',
    'OneMoveTwo_Offer/js/offer/file-manager'
], function ($, $t, FileManager) {
    'use strict';

    $.widget('mage.productConfigurePopup', {
        options: {
            mode: 'edit',
            itemData: {},
            readOnly: false,
            updateBlocks: ['items','offer_tab_summary']
        },

        // File manager instance
        fileManager: null,

        /**
         * Initialize widget
         */
        _create: function() {
            this._initModal();
            this._initFileManager();

            if (this.options.itemData && Object.keys(this.options.itemData).length > 0) {
                this._populateForm();
            }

            if (this.options.mode === 'view' || this.options.readOnly) {
                this._makeReadOnly();
            }
        },

        /**
         * Initialize modal window
         */
        _initModal: function() {
            var self = this;

            this.modal = $('#custom-options-popup').modal({
                type: 'popup',
                responsive: true,
                innerScroll: true,
                modalClass: 'product-configure-modal',
                title: this._getModalTitle(),
                buttons: this._getModalButtons(),
                opened: function() {
                    // When popup opens - initialize file manager with current data
                    if (self.fileManager && self.options.itemData.existing_files) {
                        self.fileManager.loadExistingFiles(self.options.itemData.existing_files);
                    }
                },
                closed: function() {
                    // Clear form on close
                    self._resetForm();
                }
            });
        },

        /**
         * Get modal title
         */
        _getModalTitle: function() {
            var productName = this.options.itemData.name || 'Product';

            if (this.options.mode === 'view') {
                return $t('View Product Configuration: %1').replace('%1', productName);
            }

            return $t('Configure Product: %1').replace('%1', productName);
        },

        /**
         * Get modal buttons
         */
        _getModalButtons: function() {
            var self = this;
            var buttons = [{
                text: $t('Cancel'),
                class: 'action-secondary action-dismiss',
                click: function () {
                    self.closeModal();
                }
            }];

            // Add save button only in edit mode
            if (this.options.mode === 'edit' && !this.options.readOnly) {
                buttons.push({
                    text: $t('Save Configuration'),
                    class: 'action-primary',
                    click: function () {
                        self._submitForm();
                    }
                });
            }

            return buttons;
        },

        /**
         * Initialize file manager
         */
        _initFileManager: function() {
            // Create file manager instance
            this.fileManager = FileManager();

            // Initialize with required parameters
            this.fileManager.init({
                container: '#configure-container',
                namespace: 'configure',
                fieldName: 'offer_item[attachments_item]',
                existingFiles: this.options.itemData.existing_files || [],
                mediaUrl: this.options.itemData.media_url || '/pub/media/',
                validation: {
                    maxFileSize: 10 * 1024 * 1024,
                    allowedTypes: ['image/jpeg', 'image/png', 'image/gif', 'application/pdf']
                }
            });
        },

        /**
         * Populate form with item data
         */
        _populateForm: function() {
            var itemData = this.options.itemData;

            // Fill main fields
            $('#configure_item_id').val(itemData.item_id || '');
            $('#configure_offer_id').val(itemData.offer_id || '');
            $('#configure_item_name').val(itemData.name || '');
            $('#configure_item_sku').val(itemData.sku || '');
            $('#configure_item_qty').val(itemData.qty || 1);
            $('#configure_item_price').val(itemData.price || 0);

            // Fill comments
            $('#customer_note').val(itemData.customer_note || '');
            $('#internal_note').val(itemData.internal_note || '');

            // Fill checkboxes
            $('#optional_item').prop('checked', itemData.is_optional !== false);
            $('#ignore_inventory').prop('checked', itemData.ignore_inventory === true);

            // Update product image
            this._updateProductImage(itemData);

            // Update stock information
            $('#stock-quantity').text(itemData.stock_quantity || itemData.qty || 0);

            // Fill customization
            if (itemData.customization && Object.keys(itemData.customization).length > 0) {
                this._populateCustomization(itemData.customization);
            }

            // Update popup title
            $('.popup-title').text($t('Configure Product: %1').replace('%1', itemData.name || 'Product'));
        },

        /**
         * Update product image
         */
        _updateProductImage: function(itemData) {
            var $container = $('#product-image-container');
            if (itemData.image_url) {
                $container.html('<img src="' + itemData.image_url + '" alt="' + (itemData.name || 'Product') + '" class="product-image-large">');
            } else {
                $container.html('<div class="product-image-placeholder-large"><span>No Image</span></div>');
            }
        },

        /**
         * Populate customization table
         */
        _populateCustomization: function(customizationData) {
            var $tbody = $('#customization-tbody');
            $tbody.empty();

            var self = this;

            Object.values(customizationData)
                .filter(item => item !== null && typeof item === 'object')
                .forEach(function(item, index) {
                    var $row = self._createCustomizationRow(index, item);
                    $tbody.append($row);
                });
        },

        /**
         * Create customization row
         */
        _createCustomizationRow: function(index, data) {
            data = data || {};
            var readOnlyAttr = this.options.readOnly ? 'readonly' : '';
            var removeButton = this.options.readOnly ? '' :
                '<button type="button" class="remove-row-btn" onclick="removeCustomizationRow(this)">×</button>';

            return $('<tr>' +
                '<td><input type="text" name="offer_item[customization][' + index + '][attribute]" value="' + (data.attribute || '') + '" ' + readOnlyAttr + ' /></td>' +
                '<td><input type="text" name="offer_item[customization][' + index + '][standard]" value="' + (data.standard || '') + '" ' + readOnlyAttr + ' /></td>' +
                '<td><input type="text" name="offer_item[customization][' + index + '][custom]" value="' + (data.custom || '') + '" ' + readOnlyAttr + ' /></td>' +
                '<td>' + removeButton + '</td>' +
                '</tr>');
        },

        /**
         * Submit form
         */
        _submitForm: function() {
            var formData = new FormData();

            // Collect main form data
            $('#product_configure_form').serializeArray().forEach(function(field) {
                formData.append(field.name, field.value);
            });

            // Add files from file manager
            if (this.fileManager) {
                var fileFormData = this.fileManager.getFormData();
                var entries = fileFormData.entries();
                var entry = entries.next();
                while (!entry.done) {
                    formData.append(entry.value[0], entry.value[1]);
                    entry = entries.next();
                }
            }

            // Add blocks for update
            if (this.options.updateBlocks && this.options.updateBlocks.length > 0) {
                formData.append('block', this.options.updateBlocks.join(','));
            }

            // Add form_key
            formData.append('form_key', $('input[name="form_key"]').val());
            formData.append('json', '1');
            formData.append('update_item_configuration', 1);

            var self = this;

            $.ajax({
                url: this.options.saveUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    self._handleSuccess(response);
                },
                error: function() {
                    alert($t('Error saving configuration'));
                }
            });
        },

        /**
         * Handle successful response
         */
        _handleSuccess: function(response) {
            var parsedResponse = this._parseResponse(response);

            if (!parsedResponse) {
                alert($t('Invalid response format'));
                return;
            }

            if (parsedResponse.error) {
                alert(parsedResponse.message || $t('An error occurred'));
                return;
            }

            this._updatePageBlocks(parsedResponse);

            alert($t('Configuration saved successfully'));
            this.closeModal();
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
         * Make form read-only
         */
        _makeReadOnly: function() {
            $('#product_configure_form input, #product_configure_form textarea, #product_configure_form select')
                .prop('readonly', true)
                .prop('disabled', true);

            $('.btn-remove, .upload-button, .add-row-btn').hide();
        },

        /**
         * Open modal window
         */
        openModal: function() {
            // Update data before opening
            if (this.options.itemData && Object.keys(this.options.itemData).length > 0) {
                this._populateForm();
            }

            // Update title and buttons
            this.modal.modal('option', 'title', this._getModalTitle());
            this.modal.modal('option', 'buttons', this._getModalButtons());

            // Open modal window
            $('#custom-options-popup').modal('openModal');
        },

        /**
         * Close modal window
         */
        closeModal: function() {
            $('#custom-options-popup').modal('closeModal');
        },

        /**
         * Reset form
         */
        _resetForm: function() {
            // Clear form on popup close
            $('#product_configure_form')[0].reset();

            // Clear customization
            $('#customization-tbody').empty().append(
                '<tr>' +
                '<td><input type="text" name="offer_item[customization][0][attribute]" placeholder="' + $t('Attribute name') + '" /></td>' +
                '<td><input type="text" name="offer_item[customization][0][standard]" placeholder="' + $t('Standard value') + '" /></td>' +
                '<td><input type="text" name="offer_item[customization][0][custom]" placeholder="' + $t('Custom value') + '" /></td>' +
                '<td><button type="button" class="remove-row-btn" onclick="removeCustomizationRow(this)">×</button></td>' +
                '</tr>'
            );
        },

        /**
         * Update item data
         */
        updateItemData: function(newItemData) {
            this.options.itemData = $.extend({}, this.options.itemData, newItemData);

            // If popup is open - update form immediately
            if ($('#custom-options-popup').hasClass('_show')) {
                this._populateForm();

                // Update file manager with new files
                if (this.fileManager && this.options.itemData.existing_files) {
                    this.fileManager.loadExistingFiles(this.options.itemData.existing_files);
                }
            }
        },

        /**
         * Destroy widget
         */
        _destroy: function() {
            // Destroy file manager
            if (this.fileManager && typeof this.fileManager.destroy === 'function') {
                this.fileManager.destroy();
            }

            // Close and destroy modal window
            if (this.modal) {
                $('#custom-options-popup').modal('closeModal');
                $('#custom-options-popup').modal('destroy');
            }

            this._super();
        }
    });

    return $.mage.productConfigurePopup;
});
