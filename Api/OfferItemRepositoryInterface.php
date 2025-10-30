<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use OneMoveTwo\Offer\Api\Data\OfferItemInterface;

/**
 * Interface for offer item repository operations
 *
 * This interface provides methods for managing offer item entities including
 * saving, retrieving, listing, and deleting offer items.
 *
 * @api
 */
interface OfferItemRepositoryInterface
{
    /**
     * Save offer item
     *
     * This method saves a new offer item or updates an existing one.
     *
     * @param OfferItemInterface $offerItem The offer item data to save
     * @return OfferItemInterface The saved offer item with generated ID and additional data
     * @throws LocalizedException If there is an error saving the offer item
     */
    public function save(OfferItemInterface $offerItem): OfferItemInterface;

    /**
     * Get offer item by ID
     *
     * This method retrieves an offer item by its ID.
     *
     * @param int $itemId The ID of the offer item to retrieve
     * @return OfferItemInterface The offer item data
     * @throws NoSuchEntityException If the offer item with the specified ID does not exist
     */
    public function getById(int $itemId): OfferItemInterface;

    /**
     * Get the offer item by Quote Item ID
     *
     * This method retrieves an offer item associated with the specified quote item ID.
     *
     * @param int $quoteItemId The quote item ID to search for
     * @return OfferItemInterface The offer item data
     * @throws NoSuchEntityException If no offer item is associated with the specified quote item ID
     */
    public function getByQuoteItemId(int $quoteItemId): OfferItemInterface;

    /**
     * Get offer items by offer ID
     *
     * This method retrieves all items belonging to the specified offer.
     *
     * @param int $offerId The ID of the offer to get items for
     * @return OfferItemInterface[] Array of offer items
     */
    public function getList(int $offerId): array;

    /**
     * Delete offer item
     *
     * This method deletes the specified offer item.
     *
     * @param OfferItemInterface $offerItem The offer item to delete
     * @return bool True on successful deletion
     * @throws LocalizedException If there is an error deleting the offer item
     */
    public function delete(OfferItemInterface $offerItem): bool;

    /**
     * Delete offer item by ID
     *
     * This method deletes an offer item by its ID.
     *
     * @param int $itemId The ID of the offer item to delete
     * @return bool True on successful deletion
     * @throws NoSuchEntityException If the offer item with the specified ID does not exist
     * @throws LocalizedException If there is an error deleting the offer item
     */
    public function deleteById(int $itemId): bool;

    /**
     * Delete all items by offer ID
     *
     * This method deletes all items belonging to the specified offer.
     *
     * @param int $offerId The ID of the offer to delete items for
     * @return bool True on successful deletion
     * @throws LocalizedException If there is an error deleting the offer items
     */
    public function deleteByOfferId(int $offerId): bool;
}
