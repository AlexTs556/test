<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api;

use OneMoveTwo\Offer\Api\Data\OfferDepositInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Interface for offer deposit repository operations
 *
 * This interface provides methods for managing offer deposit entities including
 * saving, retrieving, and deleting offer deposits.
 *
 * @api
 */
interface OfferDepositRepositoryInterface
{
    /**
     * Save offer deposit
     *
     * @param OfferDepositInterface $offerDeposit
     * @return OfferDepositInterface
     * @throws LocalizedException
     */
    public function save(OfferDepositInterface $offerDeposit): OfferDepositInterface;

    /**
     * Get offer deposit by offer ID
     *
     * @param int $offerId
     * @return OfferDepositInterface
     * @throws NoSuchEntityException
     */
    public function getByOfferId(int $offerId): OfferDepositInterface;

    /**
     * Get deposit by quote ID
     *
     * @param int $quoteId
     * @return \OneMoveTwo\Offers\Api\Data\OfferDepositInterface|null
     */
    public function getByQuoteId(int $quoteId): ?OfferDepositInterface;

    /**
     * Get deposit by order ID
     *
     * @param int $orderId
     * @return \OneMoveTwo\Offers\Api\Data\OfferDepositInterface|null
     */
    public function getByOrderId(int $orderId): ?OfferDepositInterface;

    /**
     * Delete offer deposit
     *
     * @param OfferDepositInterface $offerDeposit
     * @return bool
     * @throws LocalizedException
     */
    public function delete(OfferDepositInterface $offerDeposit): bool;
}
