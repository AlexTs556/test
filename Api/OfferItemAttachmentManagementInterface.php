<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api;

interface OfferItemAttachmentManagementInterface
{
    /**
     * @param int $itemId
     * @param array $attachments
     * @return array
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function addAttachmentToItem(int $itemId, array $attachments): array;

    /**
     * @param int $itemId
     * @param array $attachments
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function removeAttachmentFromItem(int $itemId, array $attachments): bool;
}
