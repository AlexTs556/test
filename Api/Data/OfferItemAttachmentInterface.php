<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api\Data;

/**
 * Offer Item Attachment interface
 */
interface OfferItemAttachmentInterface
{
    /**
     * const for keys of a data array. Identical to the name of the getter in the snake case
     */
    public const string CACHE_TAG = 'offer_item_attachment';
    public const string ATTACHMENT_ID = 'attachment_id';
    public const string PARENT_ID = 'parent_id';
    public const string FILE_PATH = 'file_path';
    public const string FILE_NAME = 'file_name';
    public const string FILE_TYPE = 'file_type';
    public const string FILE_SIZE = 'file_size';
    public const string CREATED_AT = 'created_at';
    public const string UPDATED_AT = 'updated_at';

    /**
     * Get attachment ID
     *
     * @return int|null
     */
    public function getAttachmentId(): ?int;

    /**
     * Set attachment ID
     *
     * @param int|null $attachmentId
     * @return $this
     */
    public function setAttachmentId(?int $attachmentId): self;

    /**
     * Get offer item ID
     *
     * @return int
     */
    public function getParentId(): int;

    /**
     * Set offer item ID
     *
     * @param int $parentId
     * @return $this
     */
    public function setParentId(int $parentId): self;

    /**
     * Get a file path
     *
     * @return string
     */
    public function getFilePath(): string;

    /**
     * Set the file path
     *
     * @param string $filePath
     * @return $this
     */
    public function setFilePath(string $filePath): self;

    /**
     * Get file name
     *
     * @return string
     */
    public function getFileName(): string;

    /**
     * Set the file name
     *
     * @param string $fileName
     * @return $this
     */
    public function setFileName(string $fileName): self;

    /**
     * Get a file type
     *
     * @return string
     */
    public function getFileType(): string;

    /**
     * Set file type
     *
     * @param string $fileType
     * @return $this
     */
    public function setFileType(string $fileType): self;

    /**
     * Get file size
     *
     * @return int
     */
    public function getFileSize(): int;

    /**
     * Set file size
     *
     * @param int $fileSize
     * @return $this
     */
    public function setFileSize(int $fileSize): self;

    /**
     * Get created at
     *
     * @return string|null
     */
    public function getCreatedAt(): ?string;

    /**
     * Set created at
     *
     * @param string|null $createdAt
     * @return $this
     */
    public function setCreatedAt(?string $createdAt): self;

    /**
     * Get updated at
     *
     * @return string|null
     */
    public function getUpdatedAt(): ?string;

    /**
     * Set updated at
     *
     * @param string|null $updatedAt
     * @return $this
     */
    public function setUpdatedAt(?string $updatedAt): self;
}
