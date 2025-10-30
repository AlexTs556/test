<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\Data;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Model\AbstractModel;
use OneMoveTwo\Offer\Api\Data\OfferItemAttachmentInterface;
use OneMoveTwo\Offer\Model\ResourceModel\OfferItemAttachment as OfferItemAttachmentResource;

/**
 * Offer Item Attachment Model
 */
class OfferItemAttachment extends AbstractModel implements OfferItemAttachmentInterface, IdentityInterface
{
    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(OfferItemAttachmentResource::class);
    }

    public function getIdentities(): array
    {
        return [self::CACHE_TAG . '_' . $this->getId(), self::CACHE_TAG . '_' . $this->getAttachmentId()];
    }

    /**
     * @inheritDoc
     */
    public function getAttachmentId(): ?int
    {
        $attachmentId = $this->getData(self::ATTACHMENT_ID);
        return $attachmentId ? (int)$attachmentId : null;
    }

    /**
     * @inheritDoc
     */
    public function setAttachmentId(?int $attachmentId): OfferItemAttachmentInterface
    {
        return $this->setData(self::ATTACHMENT_ID, $attachmentId);
    }

    /**
     * @inheritDoc
     */
    public function getParentId(): int
    {
        return (int)$this->getData(self::PARENT_ID);
    }

    /**
     * @inheritDoc
     */
    public function setParentId(int $parentId): OfferItemAttachmentInterface
    {
        return $this->setData(self::PARENT_ID, $parentId);
    }

    /**
     * @inheritDoc
     */
    public function getFilePath(): string
    {
        return (string)$this->getData(self::FILE_PATH);
    }

    /**
     * @inheritDoc
     */
    public function setFilePath(string $filePath): OfferItemAttachmentInterface
    {
        return $this->setData(self::FILE_PATH, $filePath);
    }

    /**
     * @inheritDoc
     */
    public function getFileName(): string
    {
        return (string)$this->getData(self::FILE_NAME);
    }

    /**
     * @inheritDoc
     */
    public function setFileName(string $fileName): OfferItemAttachmentInterface
    {
        return $this->setData(self::FILE_NAME, $fileName);
    }

    /**
     * @inheritDoc
     */
    public function getFileType(): string
    {
        return (string)$this->getData(self::FILE_TYPE);
    }

    /**
     * @inheritDoc
     */
    public function setFileType(string $fileType): OfferItemAttachmentInterface
    {
        return $this->setData(self::FILE_TYPE, $fileType);
    }

    /**
     * Get file size
     *
     * @return int
     */
    public function getFileSize(): int
    {
        return (int)$this->getData(self::FILE_SIZE);
    }

    /**
     * Set file size
     *
     * @param int $fileSize
     * @return $this
     */
    public function setFileSize(int $fileSize): OfferItemAttachmentInterface
    {
        return $this->setData(self::FILE_SIZE, $fileSize);
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt(): ?string
    {
        return $this->getData(self::CREATED_AT);
    }

    /**
     * @inheritDoc
     */
    public function setCreatedAt(?string $createdAt): OfferItemAttachmentInterface
    {
        return $this->setData(self::CREATED_AT, $createdAt);
    }

    /**
     * @inheritDoc
     */
    public function getUpdatedAt(): ?string
    {
        return $this->getData(self::UPDATED_AT);
    }

    /**
     * @inheritDoc
     */
    public function setUpdatedAt(?string $updatedAt): OfferItemAttachmentInterface
    {
        return $this->setData(self::UPDATED_AT, $updatedAt);
    }
}
