<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\CouldNotDeleteException;
use OneMoveTwo\Offer\Api\Data\OfferInterface;

/**
 * Interface for offer repository operations
 *
 * This interface provides methods for managing offer entities including
 * saving, retrieving, listing, and deleting offers.
 *
 * @api
 */
interface OfferRepositoryInterface
{
    /**
     * Save offer
     *
     * This method saves a new offer or updates an existing one.
     *
     * @param OfferInterface $offer The offer data to save
     * @return OfferInterface The saved offer with generated ID and additional data
     * @throws CouldNotSaveException If there is an error saving the offer
     */
    public function save(OfferInterface $offer): OfferInterface;

    /**
     * Get offer by ID
     *
     * This method retrieves an offer by its ID.
     *
     * @param int $offerId The ID of the offer to retrieve
     * @return OfferInterface The offer data
     * @throws NoSuchEntityException If the offer with the specified ID does not exist
     */
    public function getById(int $offerId): OfferInterface;

    /**
     * Get offer by offer number
     *
     * This method retrieves an offer by its unique offer number.
     *
     * @param string $offerNumber The offer number to search for
     * @return OfferInterface The offer data
     * @throws NoSuchEntityException If the offer with the specified number does not exist
     */
    public function getByOfferNumber(string $offerNumber): OfferInterface;

    /**
     * Get offer by quote ID
     *
     * This method retrieves an offer associated with the specified quote ID.
     *
     * @param int $quoteId The quote ID to search for
     * @return OfferInterface The offer data
     * @throws NoSuchEntityException If no offer is associated with the specified quote ID
     */
    public function getByQuoteId(int $quoteId): OfferInterface;

    /**
     * Get list of offers by search criteria
     *
     * This method retrieves a list of offers that match the specified search criteria.
     *
     * @param SearchCriteriaInterface $criteria The search criteria to filter offers
     * @return SearchResultsInterface The search results containing matching offers
     */
    public function getList(SearchCriteriaInterface $criteria): SearchResultsInterface;

    /**
     * Delete offer
     *
     * This method deletes the specified offer.
     *
     * @param OfferInterface $offer The offer to delete
     * @return bool True on successful deletion
     * @throws CouldNotDeleteException If there is an error deleting the offer
     */
    public function delete(OfferInterface $offer): bool;

    /**
     * Delete offer by ID
     *
     * This method deletes an offer by its ID.
     *
     * @param int $id The ID of the offer to delete
     * @return bool True on successful deletion
     * @throws NoSuchEntityException If the offer with the specified ID does not exist
     * @throws CouldNotDeleteException If there is an error deleting the offer
     */
    public function deleteById(int $id): bool;
}
