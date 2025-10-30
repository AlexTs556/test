<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api;

use Magento\Framework\Exception\LocalizedException;

/**
 * Interface for offer attachment management operations
 *
 * This interface provides methods for adding and removing attachments from offers.
 *
 * @api
 */
interface OfferAttachmentManagementInterface
{
    /**
     * Add attachments to an offer
     *
     * This method adds one or more attachments to an existing offer.
     *
     * @param int $offerId The ID of the offer to add attachments to
     * @param array $attachments Array of attachment data to add
     * @return array Array of created attachment objects
     * @throws LocalizedException If there is an error adding the attachments
     */
    public function addAttachmentToOffer(int $offerId, array $attachments): array;

    /**
     * Remove attachments from an offer
     *
     * This method removes one or more attachments from an existing offer.
     *
     * @param int $offerId The ID of the offer to remove attachments from
     * @param array $attachments Array of attachment IDs to remove
     * @return bool True on successful removal
     * @throws LocalizedException If there is an error removing the attachments
     */
    public function removeAttachmentFromOffer(int $offerId, array $attachments): bool;
}
