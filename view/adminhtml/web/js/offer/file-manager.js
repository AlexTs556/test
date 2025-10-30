define([
    'jquery',
    'mage/translate',
    'Magento_Ui/js/modal/confirm',
    'OneMoveTwo_Offer/js/offer/file-validator',
    'OneMoveTwo_Offer/js/offer/file-processor'
], function ($, $t, confirm, FileValidator, FileProcessor) {
    'use strict';

    return function() {
        return {
            // Settings
            options: {},
            container: null,

            // Components
            validator: null,
            processor: null,
            fileInputElement: null,

            // File storages
            newFiles: null,
            existingFiles: null,
            deletedFileIds: null,

            /**
             * Initialization
             */
            init: function(config) {
                this.options = $.extend({
                    container: '#file-container',
                    namespace: 'default',
                    fieldName: 'attachments',
                    existingFiles: [],
                    mediaUrl: '',
                    is_editable: '',
                    validation: {
                        maxFileSize: 10 * 1024 * 1024,
                        allowedTypes: ['image/jpeg', 'image/png', 'image/gif', 'application/pdf']
                    }
                }, config || {});

                this.container = $(this.options.container);
                if (!this.container.length) {
                    console.error('File manager container not found:', this.options.container);
                    return this;
                }

                // Initialize storages
                this.newFiles = new Map();
                this.existingFiles = new Map();
                this.deletedFileIds = [];

                // Create components
                this.validator = FileValidator(this.options.validation);
                this.processor = FileProcessor();

                // Initialize
                this._loadExistingFiles();
                this._createFileInput();
                this._bindEvents();
                this._updateDisplay();

                return this;
            },

            /**
             * Load existing files
             */
            _loadExistingFiles: function() {
                var self = this;

                if (this.options.existingFiles &&
                    typeof this.options.existingFiles === 'object' &&
                    Object.keys(this.options.existingFiles).length > 0) {
                    Object.values(this.options.existingFiles)
                        .filter(fileData => fileData !== null && typeof fileData === 'object')
                        .forEach(function(fileData) {
                            let existingFile = self.processor.processExistingFile(fileData, self.options.namespace);
                            self.existingFiles.set(existingFile.id, existingFile);
                        });
                }
            },

            /**
             * Load existing files (public method)
             */
            loadExistingFiles: function(filesData) {
                this.existingFiles.clear();
                this.options.existingFiles = filesData || [];
                this._loadExistingFiles();
                this._updateDisplay();
            },

            /**
             * Create hidden file input
             */
            _createFileInput: function() {
                if (this.fileInputElement) {
                    this.fileInputElement.remove();
                }

                this.fileInputElement = $('<input>')
                    .attr({
                        type: 'file',
                        multiple: true,
                        accept: 'image/*,.pdf',
                        style: 'display: none;'
                    })
                    .appendTo('body');

                var self = this;
                this.fileInputElement.on('change', function(e) {
                    self._handleFileSelect(e);
                });
            },

            /**
             * Bind events
             */
            _bindEvents: function() {
                var self = this;

                // File upload button
                this.container.on('click', '.upload-button', function(e) {
                    e.preventDefault();
                    self._openFileDialog();
                });

                // Drag & Drop events
                var $fileList = this.container.find('.file-list');
                $fileList
                    .on('dragover', function(e) { self._handleDragOver(e); })
                    .on('dragenter', function(e) { self._handleDragEnter(e); })
                    .on('dragleave', function(e) { self._handleDragLeave(e); })
                    .on('drop', function(e) { self._handleDrop(e); })
                    .on('click', '.file-drop-zone', function() { self._openFileDialog(); });
            },

            /**
             * Open file selection dialog
             */
            _openFileDialog: function() {
                this.fileInputElement.click();
            },

            /**
             * Handle file selection
             */
            _handleFileSelect: function(event) {
                var selectedFiles = Array.from(event.target.files);
                this._processFiles(selectedFiles);
                this.fileInputElement.val('');
            },

            /**
             * Drag & Drop events
             */
            _handleDragOver: function(e) {
                e.preventDefault();
                e.originalEvent.dataTransfer.dropEffect = 'copy';
                this.container.find('.file-list').addClass('drag-over');
            },

            _handleDragEnter: function(e) {
                e.preventDefault();
                this.container.find('.file-list').addClass('drag-over');
            },

            _handleDragLeave: function(e) {
                e.preventDefault();
                var $target = $(e.currentTarget);
                if (!$target[0].contains(e.originalEvent.relatedTarget)) {
                    $target.removeClass('drag-over');
                }
            },

            _handleDrop: function(e) {
                e.preventDefault();
                this.container.find('.file-list').removeClass('drag-over');
                var droppedFiles = Array.from(e.originalEvent.dataTransfer.files);
                this._processFiles(droppedFiles);
            },

            /**
             * Process files
             */
            _processFiles: function(files) {
                var self = this;
                var allExistingFiles = this._getAllExistingFileNames();
                var validation = this.validator.validateFiles(files, allExistingFiles);

                // Show validation errors
                validation.errors.forEach(function(error) {
                    self._showError(error);
                });

                // Add valid files
                validation.validFiles.forEach(function(file) {
                    self._addFile(file);
                });

                this._updateDisplay();
            },

            /**
             * Get all existing file names
             */
            _getAllExistingFileNames: function() {
                var names = [];

                this.existingFiles.forEach(function(file) {
                    names.push({name: file.name});
                });

                this.newFiles.forEach(function(file) {
                    names.push({name: file.name});
                });

                return names;
            },

            /**
             * Add file
             */
            _addFile: function(file) {
                var fileObj = this.processor.processNewFile(file, this.options.namespace);
                this.newFiles.set(fileObj.id, fileObj);
            },

            /**
             * Remove new file
             */
            _removeNewFile: function(fileId) {
                this.newFiles.delete(fileId);
                this._updateDisplay();
            },

            /**
             * Remove existing file
             */
            _removeExistingFile: function(fileId) {
                var self = this;
                var file = this.existingFiles.get(fileId);

                if (!file) return;

                confirm({
                    title: $t('Delete File'),
                    content: $t('Are you sure you want to delete "%1"?').replace('%1', file.name),
                    actions: {
                        confirm: function() {
                            self.deletedFileIds.push(file.attachmentId);
                            self.existingFiles.delete(fileId);
                            self._updateDisplay();
                        }
                    }
                });
            },

            /**
             * Update visual display
             */
            _updateDisplay: function() {
                var $fileList = this.container.find('.file-list');
                var totalFiles = this.newFiles.size + this.existingFiles.size;

                if (totalFiles === 0) {
                    $fileList.html('<div class="file-drop-zone">Drag and drop files here or click the button to select.</div>');
                    $fileList.removeClass('has-files');
                } else {
                    $fileList.addClass('has-files');
                    $fileList.empty();

                    var self = this;

                    // Display existing files
                    this.existingFiles.forEach(function(file, fileId) {
                        var $fileItem = self._createExistingFileElement(fileId, file);
                        $fileList.append($fileItem);
                    });

                    // Display new files
                    this.newFiles.forEach(function(file, fileId) {
                        var $fileItem = self._createNewFileElement(fileId, file);
                        $fileList.append($fileItem);
                    });
                }
            },

            /**
             * Create existing file element
             */
            _createExistingFileElement: function(fileId, file) {
                var self = this;
                var $fileItem = $('<div class="file-item file-existing" data-file-id="' + fileId + '"></div>');

                var fileInfoHtml = '<div class="file-info">' +
                    '<span class="file-name" title="' + file.name + '">' + file.name + '</span>' +
                    '<span class="file-size">(' + this.validator.formatFileSize(file.size) + ')</span>' +
                    '</div>';

                var actionsHtml = '<div class="file-actions">';
                if (this._isImageFile(file.name)) {
                    actionsHtml += '<button type="button" class="btn-preview" title="Preview">👁</button>';
                }
                actionsHtml += '<button type="button" class="btn-download" title="Download">📥</button>';
                if (this.options.is_editable === 1) {
                    actionsHtml += '<button type="button" class="btn-remove" title="Delete file">✕</button>';
                }
                actionsHtml += '</div>';

                $fileItem.html(fileInfoHtml + actionsHtml);

                // Bind events
                $fileItem.find('.btn-remove').on('click', function() {
                    self._removeExistingFile(fileId);
                });

                $fileItem.find('.btn-preview').on('click', function() {
                    self._showPreview(file, true);
                });

                $fileItem.find('.btn-download').on('click', function() {
                    self._downloadFile(file);
                });

                return $fileItem;
            },

            /**
             * Create new file element
             */
            _createNewFileElement: function(fileId, fileObj) {
                var self = this;
                var $fileItem = $('<div class="file-item file-new" data-file-id="' + fileId + '"></div>');

                var fileInfoHtml = '<div class="file-info">' +
                    '<span class="file-name" title="' + fileObj.name + '">' + fileObj.name + '</span>' +
                    '<span class="file-size">(' + this.validator.formatFileSize(fileObj.size) + ')</span>' +
                    '</div>';

                var actionsHtml = '<div class="file-actions">';
                if (this._isImageFile(fileObj.name)) {
                    actionsHtml += '<button type="button" class="btn-preview" title="Preview">👁</button>';
                }
                actionsHtml += '<button type="button" class="btn-remove" title="Delete file">✕</button>';
                actionsHtml += '</div>';

                $fileItem.html(fileInfoHtml + actionsHtml);

                // Bind events
                $fileItem.find('.btn-remove').on('click', function() {
                    self._removeNewFile(fileId);
                });

                $fileItem.find('.btn-preview').on('click', function() {
                    self._showPreview(fileObj, false);
                });

                return $fileItem;
            },

            /**
             * Show image preview
             */
            _showPreview: function(fileData, isExisting) {
                if (!this._isImageFile(fileData.name)) return;

                var imageUrl;
                if (isExisting) {
                    imageUrl = this.options.mediaUrl + fileData.path;
                } else {
                    imageUrl = URL.createObjectURL(fileData.file);
                }

                var $modal = $('<div class="preview-modal">' +
                    '<div class="preview-content">' +
                    '<div class="preview-header">' +
                    '<span class="preview-title">' + fileData.name + '</span>' +
                    '<button class="preview-close">✕</button>' +
                    '</div>' +
                    '<div class="preview-body">' +
                    '<img src="' + imageUrl + '" alt="' + fileData.name + '" class="preview-image">' +
                    '</div>' +
                    '</div>' +
                    '</div>');

                $('body').append($modal);

                $modal.find('.preview-close').on('click', function() {
                    $modal.remove();
                });

                $modal.on('click', function(e) {
                    if (e.target === this) {
                        $modal.remove();
                    }
                });
            },

            /**
             * Download file
             */
            _downloadFile: function(fileData) {
                var fileUrl = this.options.mediaUrl + fileData.path;
                var link = document.createElement('a');
                link.href = fileUrl;
                link.download = fileData.name;
                link.target = '_blank';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            },

            /**
             * Check if file is an image
             */
            _isImageFile: function(fileName) {
                var imageExtensions = ['.jpg', '.jpeg', '.png', '.gif', '.bmp', '.webp'];
                var extension = fileName.toLowerCase().substring(fileName.lastIndexOf('.'));
                return imageExtensions.includes(extension);
            },

            /**
             * Show error message
             */
            _showError: function(message) {
                var $notification = $('<div class="file-error-notification">' + message + '</div>');
                $('body').append($notification);

                setTimeout(function() {
                    $notification.remove();
                }, 5000);
            },

            /**
             * Get data for form submission
             */
            getFormData: function() {
                var newFiles = Array.from(this.newFiles.values());
                return this.processor.prepareFormData(newFiles, this.deletedFileIds, this.options.fieldName);
            },

            /**
             * Get all files
             */
            getAllFiles: function() {
                var allFiles = [];

                this.existingFiles.forEach(function(file) {
                    allFiles.push(file);
                });

                this.newFiles.forEach(function(file) {
                    allFiles.push(file);
                });

                return allFiles;
            },

            /**
             * Clear all files
             */
            clear: function() {
                this.newFiles.clear();
                this.existingFiles.clear();
                this.deletedFileIds = [];
                this._updateDisplay();
            },

            /**
             * Destroy
             */
            destroy: function() {
                // Remove file input
                if (this.fileInputElement) {
                    this.fileInputElement.remove();
                }

                // Unbind events
                if (this.container) {
                    this.container.off();
                }

                // Clear storages
                if (this.newFiles) this.newFiles.clear();
                if (this.existingFiles) this.existingFiles.clear();
                this.deletedFileIds = [];
            }
        };
    };
});
