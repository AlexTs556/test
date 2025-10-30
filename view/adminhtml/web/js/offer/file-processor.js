define(['jquery'], function ($) {
    'use strict';

    return function() {
        return {
            fileIdCounter: 0,

            /**
             * Create unique ID for file
             * @param {string} namespace - namespace (default: 'default')
             * @returns {string} - unique ID
             */
            generateFileId: function(namespace) {
                namespace = namespace || 'default';
                return 'file_' + namespace + '_' + (++this.fileIdCounter) + '_' + Date.now();
            },

            /**
             * Prepare new file for processing
             * @param {File} file - file object
             * @param {string} namespace - namespace
             * @returns {Object} - object with file metadata
             */
            processNewFile: function(file, namespace) {
                namespace = namespace || 'default';

                return {
                    id: this.generateFileId(namespace),
                    file: file,
                    name: file.name,
                    size: file.size,
                    type: file.type,
                    isNew: true,
                    namespace: namespace
                };
            },

            /**
             * Prepare existing file from backend
             * @param {Object} fileData - file data from backend
             * @param {string} namespace - namespace
             * @returns {Object} - object with existing file metadata
             */
            processExistingFile: function(fileData, namespace) {
                namespace = namespace || 'default';

                return {
                    id: 'existing_' + namespace + '_' + (fileData.attachment_id || fileData.id),
                    attachmentId: fileData.attachment_id || fileData.id,
                    name: fileData.file_name || fileData.name || fileData.filename,
                    size: parseInt(fileData.file_size || fileData.size || 0),
                    type: fileData.file_type || fileData.type || this._getFileTypeFromPath(fileData.file_path || fileData.path),
                    path: fileData.file_path || fileData.path,
                    isNew: false,
                    namespace: namespace
                };
            },

            /**
             * Prepare FormData for sending
             * @param {Array} newFiles - new files
             * @param {Array} deletedFileIds - IDs of files to delete
             * @param {string} fieldName - field name (default 'attachments')
             * @returns {FormData} - prepared FormData
             */
            prepareFormData: function(newFiles, deletedFileIds, fieldName) {
                fieldName = fieldName || 'attachments';
                var formData = new FormData();

                // Add new files as fieldName[]
                if (newFiles && newFiles.length > 0) {
                    newFiles.forEach(function(fileObj) {
                        formData.append(fieldName + '[]', fileObj.file);
                    });

                    // Add file information as fieldName_info
                    var filesInfo = newFiles.map(function(fileObj) {
                        return {
                            name: fileObj.name,
                            size: fileObj.size,
                            type: fileObj.type,
                            id: fileObj.id
                        };
                    });
                    formData.append(fieldName, JSON.stringify(filesInfo));
                }

                if (deletedFileIds && deletedFileIds.length > 0) {
                    let deleteFieldName = fieldName.replace('attachments', 'delete_attachments');
                    formData.append(deleteFieldName, JSON.stringify(deletedFileIds));
                }

                return formData;
            },

            /**
             * Get all data for FormData from file manager
             * @param {Object} fileManager - FileManager instance
             * @param {string} fieldName - field name
             * @returns {FormData} - ready FormData
             */
            getFormDataFromManager: function(fileManager, fieldName) {
                var newFiles = fileManager.getNewFiles();
                var deletedIds = fileManager.getDeletedFileIds();

                return this.prepareFormData(newFiles, deletedIds, fieldName);
            },

            /**
             * Determine file type by path
             * @param {string} path - file path
             * @returns {string} - MIME type
             * @private
             */
            _getFileTypeFromPath: function(path) {
                if (!path) return 'application/octet-stream';

                var extension = path.toLowerCase().split('.').pop();
                var typeMap = {
                    'jpg': 'image/jpeg',
                    'jpeg': 'image/jpeg',
                    'png': 'image/png',
                    'gif': 'image/gif',
                    'pdf': 'application/pdf'
                };

                return typeMap[extension] || 'application/octet-stream';
            }
        };
    };
});
