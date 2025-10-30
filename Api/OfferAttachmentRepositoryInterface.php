<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use OneMoveTwo\Offer\Api\Data\OfferAttachmentInterface;

/**
 * Interface for offer attachment repository operations
 *
 * This interface provides methods for managing offer attachment entities including
 * saving, retrieving, listing, and deleting offer attachments.
 *
 * @api
 */
interface OfferAttachmentRepositoryInterface
{
    /**
     * Save offer attachment
     *
     * This method saves a new offer attachment or updates an existing one.
     *
     * @param OfferAttachmentInterface $offerAttachment The offer attachment data to save
     * @return OfferAttachmentInterface The saved offer attachment with generated ID and additional data
     * @throws CouldNotSaveException If there is an error saving the offer attachment
     */
    public function save(OfferAttachmentInterface $offerAttachment): OfferAttachmentInterface;

    /**
     * Get offer attachment by ID
     *
     * This method retrieves an offer attachment by its ID.
     *
     * @param int $attachmentId The ID of the offer attachment to retrieve
     * @return OfferAttachmentInterface The offer attachment data
     * @throws NoSuchEntityException If the offer attachment with the specified ID does not exist
     */
    public function getById(int $attachmentId): OfferAttachmentInterface;

    /**
     * Get offer attachments by offer ID
     *
     * This method retrieves all attachments belonging to the specified offer.
     *
     * @param int $offerId The ID of the offer to get attachments for
     * @return OfferAttachmentInterface[] Array of offer attachments
     */
    public function getByOfferId(int $offerId): array;

    /**
     * Delete offer attachment
     *
     * This method deletes the specified offer attachment.
     *
     * @param OfferAttachmentInterface $offerAttachment The offer attachment to delete
     * @return bool True on successful deletion
     * @throws CouldNotDeleteException If there is an error deleting the offer attachment
     */
    public function delete(OfferAttachmentInterface $offerAttachment): bool;

    /**
     * Delete offer attachment by ID
     *
     * This method deletes an offer attachment by its ID.
     *
     * @param int $attachmentId The ID of the offer attachment to delete
     * @return bool True on successful deletion
     * @throws CouldNotDeleteException If there is an error deleting the offer attachment
     * @throws NoSuchEntityException If the offer attachment with the specified ID does not exist
     */
    public function deleteById(int $attachmentId): bool;

    /**
     * Get list of offer attachments by search criteria
     *
     * This method retrieves a list of offer attachments that match the specified search criteria.
     *
     * @param SearchCriteriaInterface $searchCriteria The search criteria to filter offer attachments
     * @return SearchResultsInterface The search results containing matching offer attachments
     */
    public function getList(SearchCriteriaInterface $searchCriteria): SearchResultsInterface;
}
