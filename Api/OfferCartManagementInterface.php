<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api;

/**
 * Interface for managing offers in cart
 *
 * @api
 */
interface OfferCartManagementInterface
{
    /**
     * Mode constants for applying offers
     */
    public const string MODE_MERGE = 'merge';
    public const string MODE_OVERWRITE = 'overwrite';

    /**
     * Check if customer cart has items
     *
     * @return bool True if cart has items, false otherwise
     */
    public function hasItemsInCart(): bool;

    /**
     * Apply offer to customer cart
     *
     * @param int $offerId The offer ID
     * @param string $mode The mode to apply the offer (merge or overwrite)
     * @return array Response with success status and redirect URL
     * @throws \Magento\Framework\Exception\NoSuchEntityException If offer not found
     * @throws \Magento\Framework\Exception\LocalizedException If error occurs during application
     */
    public function applyOfferToCart(int $offerId, string $mode): array;
}
