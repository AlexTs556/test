<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api;

use OneMoveTwo\Offer\Api\Data\OfferItemInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

interface OfferItemManagementInterface
{
    /**
     * Add item to offer with validation and recalculation
     *
     * @param int $offerId
     * @param \OneMoveTwo\Offer\Api\Data\OfferItemInterface $item
     * @return \OneMoveTwo\Offer\Api\Data\OfferItemInterface
     * @throws LocalizedException
     */
    public function addItemToOffer(int $offerId, OfferItemInterface $item): OfferItemInterface;

    /**
     * Update offer item with validation
     *
     * @param \OneMoveTwo\Offer\Api\Data\OfferItemInterface $item
     * @return \OneMoveTwo\Offer\Api\Data\OfferItemInterface
     * @throws LocalizedException
     */
    public function updateItem(OfferItemInterface $item): OfferItemInterface;

    /**
     * Remove item from offer with recalculation
     *
     * @param int $itemId
     * @return bool
     * @throws LocalizedException
     */
    public function removeItem(int $itemId): bool;

    /**
     * Duplicate item within same offer
     *
     * @param int $itemId
     * @return \OneMoveTwo\Offer\Api\Data\OfferItemInterface
     * @throws LocalizedException
     */
    public function duplicateItem(int $itemId): OfferItemInterface;

    /**
     * Copy item to another offer
     *
     * @param int $itemId
     * @param int $targetOfferId
     * @return \OneMoveTwo\Offer\Api\Data\OfferItemInterface
     * @throws LocalizedException
     */
    public function copyItemToOffer(int $itemId, int $targetOfferId): OfferItemInterface;

    /**
     * Get item with full data including attachments
     *
     * @param int $itemId
     * @return \OneMoveTwo\Offer\Api\Data\OfferItemInterface
     * @throws NoSuchEntityException
     */
    public function getItemWithFullData(int $itemId): OfferItemInterface;
}
