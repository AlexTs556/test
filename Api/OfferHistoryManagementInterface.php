<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api;

use OneMoveTwo\Offer\Api\Data\OfferHistoryInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Interface for offer history management operations
 *
 * This interface provides methods for adding and retrieving offer history records.
 *
 * @api
 */
interface OfferHistoryManagementInterface
{
    /**
     * Add history record with automatic user detection
     *
     * This method creates a new history record for an offer with the specified status and comment.
     * The user who made the change is automatically detected from the current session.
     *
     * @param int $offerId The ID of the offer to add history for
     * @param string $status The new status of the offer
     * @param string|null $comment Optional comment explaining the status change
     * @param bool $isCustomerNotified Whether the customer has been notified about this change
     * @param bool $visibleOnStorefront Whether this history record should be visible to customers on the storefront
     * @return OfferHistoryInterface The created history record
     * @throws LocalizedException If there is an error creating the history record
     */
    public function addRecord(
        int $offerId,
        string $status,
        ?string $comment = null,
        bool $isCustomerNotified = false,
        bool $visibleOnStorefront = false
    ): OfferHistoryInterface;

    /**
     * Get history with pagination and filtering
     *
     * This method retrieves the history records for a specific offer with pagination support.
     * It can optionally filter to show only records that are visible to customers.
     *
     * @param int $offerId The ID of the offer to get history for
     * @param bool $customerVisibleOnly Whether to return only records visible to customers
     * @param int $limit Maximum number of records to return
     * @param int $offset Number of records to skip for pagination
     * @return OfferHistoryInterface[] Array of history records
     */
    public function getOfferHistory(
        int $offerId,
        bool $customerVisibleOnly = false,
        int $limit = 50,
        int $offset = 0
    ): array;
}
