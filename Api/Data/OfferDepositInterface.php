<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api\Data;

/**
 * Interface for offer deposit data
 *
 * This interface provides methods for accessing and modifying offer deposit data.
 * Offer deposits represent payment deposits associated with offers.
 *
 * @api
 */
interface OfferDepositInterface
{
    /**
     * Constants for field names
     */
    public const string ENTITY_ID = 'entity_id';
    public const string OFFER_ID = 'offer_id';
    public const string QUOTE_ID = 'quote_id';
    public const string ORDER_ID = 'order_id';
    public const string DEPOSIT_AMOUNT = 'deposit_amount';

    /**
     * Get entity ID
     *
     * @return int|null The deposit entity ID or null if not set
     */
    public function getEntityId(): ?int;

    /**
     * Set entity ID
     *
     * @param int $entityId The deposit entity ID to set
     * @return $this
     */
    public function setEntityId($entityId): self;

    /**
     * Get offer ID
     *
     * @return int The ID of the offer this deposit belongs to
     */
    public function getOfferId(): int;

    /**
     * Set offer ID
     *
     * @param int $offerId The ID of the offer this deposit belongs to
     * @return $this
     */
    public function setOfferId(int $offerId): self;

    /**
     * Get quote ID
     *
     * @return int|null The quote ID associated with this deposit or null if not set
     */
    public function getQuoteId(): ?int;

    /**
     * Set quote ID
     *
     * @param int|null $quoteId The quote ID to associate with this deposit
     * @return $this
     */
    public function setQuoteId(?int $quoteId): self;

    /**
     * Get order ID
     *
     * @return int|null The order ID associated with this deposit or null if not set
     */
    public function getOrderId(): ?int;

    /**
     * Set order ID
     *
     * @param int|null $orderId The order ID to associate with this deposit
     * @return $this
     */
    public function setOrderId(?int $orderId): self;

    /**
     * Get deposit amount
     *
     * @return float The amount of the deposit
     */
    public function getDepositAmount(): float;

    /**
     * Set deposit amount
     *
     * @param float $depositAmount The amount of the deposit to set
     * @return $this
     */
    public function setDepositAmount(float $depositAmount): self;
}
