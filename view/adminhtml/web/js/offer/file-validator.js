define(['jquery', 'mage/translate'], function ($, $t) {
    'use strict';

    return function(options) {
        options = options || {};

        return {
            maxFileSize: options.maxFileSize || 10 * 1024 * 1024, // 10MB
            allowedTypes: options.allowedTypes || ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'],
            maxFiles: options.maxFiles || 10,

            /**
             * Validation of a single file
             * @param {File} file - file to validate
             * @param {Array} existingFiles - array of existing files
             * @returns {Object} {isValid: boolean, error: string|null}
             */
            validateFile: function(file, existingFiles) {
                existingFiles = existingFiles || [];

                // Check file type
                if (!this.isAllowedType(file)) {
                    return {
                        isValid: false,
                        error: $t('File "%1" has unsupported type. Allowed: images and PDF.').replace('%1', file.name)
                    };
                }

                // Check file size
                if (!this.isValidSize(file)) {
                    var maxSizeMB = this.maxFileSize / 1024 / 1024;
                    return {
                        isValid: false,
                        error: $t('File "%1" is too large. Maximum size: %2MB.').replace('%1', file.name).replace('%2', maxSizeMB)
                    };
                }

                // Check for duplicates
                if (this.isDuplicate(file, existingFiles)) {
                    return {
                        isValid: false,
                        error: $t('File with name "%1" already exists.').replace('%1', file.name)
                    };
                }

                return {
                    isValid: true,
                    error: null
                };
            },

            /**
             * Validation of an array of files
             * @param {FileList|Array} files - files to validate
             * @param {Array} existingFiles - existing files
             * @returns {Object} {validFiles: File[], errors: string[]}
             */
            validateFiles: function(files, existingFiles) {
                var validFiles = [];
                var errors = [];
                var allFiles = Array.from(existingFiles || []);

                for (var i = 0; i < files.length; i++) {
                    var file = files[i];
                    var validation = this.validateFile(file, allFiles);

                    if (validation.isValid) {
                        validFiles.push(file);
                        // Add to the list for duplicate check of next files
                        allFiles.push({name: file.name});
                    } else {
                        errors.push(validation.error);
                    }
                }

                return {
                    validFiles: validFiles,
                    errors: errors
                };
            },

            /**
             * Check file type
             * @param {File} file - file
             * @returns {boolean}
             */
            isAllowedType: function(file) {
                return this.allowedTypes.indexOf(file.type) !== -1;
            },

            /**
             * Check file size
             * @param {File} file - file
             * @returns {boolean}
             */
            isValidSize: function(file) {
                return file.size <= this.maxFileSize;
            },

            /**
             * Check for duplicates by name
             * @param {File} file - file
             * @param {Array} existingFiles - existing files
             * @returns {boolean}
             */
            isDuplicate: function(file, existingFiles) {
                for (var i = 0; i < existingFiles.length; i++) {
                    if (existingFiles[i].name === file.name) {
                        return true;
                    }
                }
                return false;
            },

            /**
             * Format file size for display
             * @param {number} bytes - size in bytes
             * @returns {string} - formatted size
             */
            formatFileSize: function(bytes) {
                if (bytes === 0) return '0 Bytes';
                var k = 1024;
                var sizes = ['Bytes', 'KB', 'MB', 'GB'];
                var i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
            }
        };
    };
});
