<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api;

use OneMoveTwo\Offer\Api\Data\OfferInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Interface for offer management operations
 *
 * This interface provides methods for creating, updating, and managing offers.
 *
 * @api
 */
interface OfferManagementInterface
{
    /**
     * Create new offer with all data
     *
     * This method creates a new offer with the provided data and returns the created offer.
     *
     * @param \OneMoveTwo\Offer\Api\Data\OfferInterface $offer The offer data to create
     * @return \OneMoveTwo\Offer\Api\Data\OfferInterface The created offer with generated ID and additional data
     * @throws \Magento\Framework\Exception\LocalizedException If there is an error creating the offer
     */
    public function createOffer(
        OfferInterface $offer
    ): OfferInterface;

    /**
     * Update the existing offer with all data
     *
     * This method updates an existing offer with the provided data and returns the updated offer.
     *
     * @param \OneMoveTwo\Offer\Api\Data\OfferInterface $offer The offer data with updated fields
     * @return \OneMoveTwo\Offer\Api\Data\OfferInterface The updated offer
     * @throws \Magento\Framework\Exception\LocalizedException If there is an error updating the offer
     */
    public function updateOffer(
        OfferInterface $offer
    ): OfferInterface;

    /**
     * Change offer status
     *
     * This method changes the status of an offer and optionally adds a comment.
     *
     * @param int $offerId The ID of the offer to update
     * @param string $status The new status to set
     * @param string|null $comment Optional comment explaining the status change
     * @return \OneMoveTwo\Offer\Api\Data\OfferInterface The updated offer
     * @throws \Magento\Framework\Exception\LocalizedException If there is an error changing the status
     */
    public function changeOfferStatus(int $offerId, string $status, ?string $comment = null): OfferInterface;

    /**
     * Create a new offer version
     *
     * This method creates a new version of an existing offer based on the parent offer ID.
     *
     * @param int $parentOfferId The ID of the parent offer to create a new version from
     * @return \OneMoveTwo\Offer\Api\Data\OfferInterface The newly created offer version
     * @throws \Magento\Framework\Exception\LocalizedException If there is an error creating the new version
     */
    public function createNewOfferVersion(int $parentOfferId): OfferInterface;
}
