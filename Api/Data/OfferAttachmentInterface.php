<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api\Data;

/**
 * Interface for offer attachment data
 *
 * This interface provides methods for accessing and modifying offer attachment data.
 * Offer attachments represent files attached to offers, such as documents or images.
 *
 * @api
 */
interface OfferAttachmentInterface
{
    /**
     * Cache tag for offer attachment entity
     */
    public const string CACHE_TAG = 'offer_attachment';

    /**
     * Constants for field names
     */
    public const string ATTACHMENT_ID = 'attachment_id';
    public const string PARENT_ID = 'parent_id';
    public const string FILE_PATH = 'file_path';
    public const string FILE_NAME = 'file_name';
    public const string FILE_SIZE = 'file_size';
    public const string FILE_TYPE = 'file_type';
    public const string CREATED_AT = 'created_at';
    public const string UPDATED_AT = 'updated_at';

    /**
     * Get attachment ID
     *
     * @return int|null The attachment ID or null if not set
     */
    public function getAttachmentId(): ?int;

    /**
     * Set attachment ID
     *
     * @param int|null $attachmentId The attachment ID to set
     * @return $this
     */
    public function setAttachmentId(?int $attachmentId): self;

    /**
     * Get parent ID (offer ID)
     *
     * @return int The ID of the offer this attachment belongs to
     */
    public function getParentId(): int;

    /**
     * Set parent ID (offer ID)
     *
     * @param int $parentId The ID of the offer this attachment belongs to
     * @return $this
     */
    public function setParentId(int $parentId): self;

    /**
     * Get file path
     *
     * @return string The path where the attachment file is stored
     */
    public function getFilePath(): string;

    /**
     * Set file path
     *
     * @param string $filePath The path where the attachment file is stored
     * @return $this
     */
    public function setFilePath(string $filePath): self;

    /**
     * Get file name
     *
     * @return string The name of the attachment file
     */
    public function getFileName(): string;

    /**
     * Set file name
     *
     * @param string $fileName The name of the attachment file to set
     * @return $this
     */
    public function setFileName(string $fileName): self;

    /**
     * Get file type
     *
     * @return string The MIME type of the attachment file
     */
    public function getFileType(): string;

    /**
     * Set file type
     *
     * @param string $fileType The MIME type of the attachment file to set
     * @return $this
     */
    public function setFileType(string $fileType): self;

    /**
     * Get file size
     *
     * @return int The size of the attachment file in bytes
     */
    public function getFileSize(): int;

    /**
     * Set file size
     *
     * @param int $fileSize The size of the attachment file in bytes to set
     * @return $this
     */
    public function setFileSize(int $fileSize): self;

    /**
     * Get created at timestamp
     *
     * @return string|null The creation date in string format or null if not set
     */
    public function getCreatedAt(): ?string;

    /**
     * Set created at timestamp
     *
     * @param string|null $createdAt The creation date in string format to set
     * @return $this
     */
    public function setCreatedAt(?string $createdAt): self;

    /**
     * Get updated at timestamp
     *
     * @return string|null The last update date in string format or null if not set
     */
    public function getUpdatedAt(): ?string;

    /**
     * Set updated at timestamp
     *
     * @param string|null $updatedAt The last update date in string format to set
     * @return $this
     */
    public function setUpdatedAt(?string $updatedAt): self;
}
