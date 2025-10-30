<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api\Data;

/**
 * Interface for offer data
 *
 * This interface provides methods for accessing and modifying offer data.
 *
 * @api
 */
interface OfferInterface
{
    /**
     * Cache tag for offer entity
     */
    public const string CACHE_TAG = 'offer';

    /**
     * Constants for field names
     */
    public const string ENTITY_ID = 'entity_id';
    public const string OFFER_NUMBER = 'offer_number';
    public const string QUOTE_ID = 'quote_id';
    public const string ORDER_ID = 'order_id';
    public const string OFFER_NAME = 'offer_name';
    public const string CUSTOMER_ID = 'customer_id';
    public const string CUSTOMER_IS_GUEST = 'customer_is_guest';
    public const string CUSTOMER_EMAIL = 'customer_email';
    public const string CUSTOMER_NAME = 'customer_name';
    public const string STATUS = 'status';
    public const string VERSION = 'version';
    public const string COMMENT = 'comment';
    public const string PARENT_OFFER_ID = 'parent_offer_id';
    public const string MANAGER = 'manager';
    public const string STORE_ID = 'store_id';
    public const string SUBTOTAL = 'subtotal';
    public const string DISCOUNT_AMOUNT = 'discount_amount';
    public const string SHIPPING_AMOUNT = 'shipping_amount';
    public const string TAX_AMOUNT = 'tax_amount';
    public const string GRAND_TOTAL = 'grand_total';
    public const string DEPOSIT_AMOUNT = 'deposit_amount';
    public const string PREPAYMENT_AMOUNT = 'prepayment_amount';
    public const string PREPAYMENT_PERCENT = 'prepayment_percent';
    public const string ITEMS_COUNT = 'items_count';
    public const string ITEMS_QTY = 'items_qty';
    public const string EXPIRY_DATE = 'expiry_date';
    public const string CREATED_AT = 'created_at';
    public const string UPDATED_AT = 'updated_at';
    public const string SHIPPING_METHOD = 'shipping_method';
    public const string SHIPPING_PRICE = 'shipping_price';
    public const string SHIPPING_PARAMETERS = 'shipping_parameters';
    public const string SHIPPING_FREE = 'shipping_free';

    /**
     * Get entity ID
     *
     * @return int|null The offer entity ID or null if not set
     */
    public function getEntityId(): ?int;

    /**
     * Get the offer number
     *
     * @return string The offer number
     */
    public function getOfferNumber(): string;

    /**
     * Set an offer number
     *
     * @param string $offerNumber The offer number to set
     * @return $this
     */
    public function setOfferNumber(string $offerNumber): self;

    /**
     * Get offer name
     *
     * @return string The offer name
     */
    public function getOfferName(): string;

    /**
     * Set offer name
     *
     * @param string $offerName The offer name to set
     * @return $this
     */
    public function setOfferName(string $offerName): self;

    /**
     * Get quote ID
     *
     * @return int|null The quote ID or null if not set
     */
    public function getQuoteId(): ?int;

    /**
     * Set quote ID
     *
     * @param int|null $quoteId The quote ID to set
     * @return $this
     */
    public function setQuoteId(?int $quoteId): self;

    /**
     * Get order ID
     *
     * @return int|null The order ID or null if not set
     */
    public function getOrderId(): ?int;

    /**
     * Set order ID
     *
     * @param int|null $orderId The order ID to set
     * @return $this
     */
    public function setOrderId(?int $orderId): self;

    /**
     * Get customer ID
     *
     * @return int|null The customer ID or null if not set
     */
    public function getCustomerId(): ?int;

    /**
     * Set customer ID
     *
     * @param int|null $customerId The customer ID to set
     * @return $this
     */
    public function setCustomerId(?int $customerId): self;

    /**
     * Check if customer is guest
     *
     * @return bool True if customer is guest, false otherwise
     */
    public function getCustomerIsGuest(): bool;

    /**
     * Set customer is guest flag
     *
     * @param bool $isGuest True if customer is guest, false otherwise
     * @return $this
     */
    public function setCustomerIsGuest(bool $isGuest): self;

    /**
     * Get customer email
     *
     * @return string|null The customer email or null if not set
     */
    public function getCustomerEmail(): ?string;

    /**
     * Set customer email
     *
     * @param string|null $email The customer email to set
     * @return $this
     */
    public function setCustomerEmail(?string $email): self;

    /**
     * Get customer name
     *
     * @return string|null The customer name or null if not set
     */
    public function getCustomerName(): ?string;

    /**
     * Set customer name
     *
     * @param string|null $name The customer name to set
     * @return $this
     */
    public function setCustomerName(?string $name): self;

    /**
     * Get offer status
     *
     * @return string The offer status
     */
    public function getStatus(): string;

    /**
     * Set offer status
     *
     * @param string $status The offer status to set
     * @return $this
     */
    public function setStatus(string $status): self;

    /**
     * Get comment
     *
     * @return string|null
     */
    public function getComment(): ?string;

    /**
     * Set comment
     *
     * @param string|null $comment
     * @return $this
     */
    public function setComment(?string $comment): self;
    /**
     * Get offer version
     *
     * @return int The offer version number
     */
    public function getVersion(): int;

    /**
     * Set offer version
     *
     * @param int $version The offer version number to set
     * @return $this
     */
    public function setVersion(int $version): self;

    /**
     * Get parent offer ID
     *
     * @return int|null The parent offer ID or null if this is not a child offer
     */
    public function getParentOfferId(): ?int;

    /**
     * Set parent offer ID
     *
     * @param int|null $parentId The parent offer ID to set
     * @return $this
     */
    public function setParentOfferId(?int $parentId): self;

    /**
     * Get manager name or identifier
     *
     * @return string The manager name or identifier
     */
    public function getManager(): string;

    /**
     * Set manager name or identifier
     *
     * @param string $manager The manager name or identifier to set
     * @return $this
     */
    public function setManager(string $manager): self;

    /**
     * Get store ID
     *
     * @return int The store ID
     */
    public function getStoreId(): int;

    /**
     * Set store ID
     *
     * @param int $storeId The store ID to set
     * @return $this
     */
    public function setStoreId(int $storeId): self;

    /**
     * Get offer subtotal
     *
     * @return float The offer subtotal amount
     */
    public function getSubtotal(): float;

    /**
     * Set offer subtotal
     *
     * @param float $subtotal The offer subtotal amount to set
     * @return $this
     */
    public function setSubtotal(float $subtotal): self;

    /**
     * Get discount amount
     *
     * @return float The discount amount
     */
    public function getDiscountAmount(): float;

    /**
     * Set discount amount
     *
     * @param float $amount The discount amount to set
     * @return $this
     */
    public function setDiscountAmount(float $amount): self;

    /**
     * Get shipping amount
     *
     * @return float The shipping amount
     */
    public function getShippingAmount(): float;

    /**
     * Set shipping amount
     *
     * @param float $amount The shipping amount to set
     * @return $this
     */
    public function setShippingAmount(float $amount): self;

    /**
     * Get tax amount
     *
     * @return float The tax amount
     */
    public function getTaxAmount(): float;

    /**
     * Set tax amount
     *
     * @param float $amount The tax amount to set
     * @return $this
     */
    public function setTaxAmount(float $amount): self;

    /**
     * Get deposit amount
     *
     * @return float|null
     */
    public function getDepositAmount(): ?float;

    /**
     * Set deposit amount
     *
     * @param float|null $depositAmount
     * @return $this
     */
    public function setDepositAmount(?float $depositAmount): self;
    /**
     * Get grand total
     *
     * @return float The grand total amount of the offer
     */
    public function getGrandTotal(): float;

    /**
     * Set grand total
     *
     * @param float $total The grand total amount to set
     * @return $this
     */
    public function setGrandTotal(float $total): self;

    /**
     * Get prepayment amount
     *
     * @return float The prepayment amount
     */
    public function getPrepaymentAmount(): float;

    /**
     * Set prepayment amount
     *
     * @param float $amount The prepayment amount to set
     * @return $this
     */
    public function setPrepaymentAmount(float $amount): self;

    /**
     * Get prepayment percent
     *
     * @return float The prepayment percentage
     */
    public function getPrepaymentPercent(): float;

    /**
     * Set prepayment percent
     *
     * @param float $percent The prepayment percentage to set
     * @return $this
     */
    public function setPrepaymentPercent(float $percent): self;

    /**
     * Get items count
     *
     * @return int The number of items in the offer
     */
    public function getItemsCount(): int;

    /**
     * Set items count
     *
     * @param int $count The number of items to set
     * @return $this
     */
    public function setItemsCount(int $count): self;

    /**
     * Get items quantity
     *
     * @return float The total quantity of items in the offer
     */
    public function getItemsQty(): float;

    /**
     * Set items quantity
     *
     * @param float $qty The total quantity of items to set
     * @return $this
     */
    public function setItemsQty(float $qty): self;

    /**
     * Get expiry date
     *
     * @return string|null The expiry date in string format or null if not set
     */
    public function getExpiryDate(): ?string;

    /**
     * Set expiry date
     *
     * @param string|null $date The expiry date to set in string format
     * @return $this
     */
    public function setExpiryDate(?string $date): self;

    /**
     * Get created at date
     *
     * @return string The creation date in string format
     */
    public function getCreatedAt(): string;

    /**
     * Set created at date
     *
     * @param string $date The creation date to set in string format
     * @return $this
     */
    public function setCreatedAt(string $date): self;

    /**
     * Get updated at date
     *
     * @return string The last update date in string format
     */
    public function getUpdatedAt(): string;

    /**
     * Set updated at date
     *
     * @param string $date The last update date to set in string format
     * @return $this
     */
    public function setUpdatedAt(string $date): self;

    /**
     * Get shipping method
     *
     * @return string|null The shipping method code or null if not set
     */
    public function getShippingMethod(): ?string;

    /**
     * Set shipping method
     *
     * @param string $shippingMethod The shipping method code to set
     * @return $this
     */
    public function setShippingMethod(string $shippingMethod): self;

    /**
     * Get shipping price
     *
     * @return float|null The shipping price or null if not set
     */
    public function getShippingPrice(): ?float;

    /**
     * Set shipping price
     *
     * @param float $shippingPrice The shipping price to set
     * @return $this
     */
    public function setShippingPrice(float $shippingPrice): self;

    /**
     * Get shipping parameters
     *
     * @return string|null The shipping parameters or null if not set
     */
    public function getShippingParameters(): ?string;

    /**
     * Set shipping parameters
     *
     * @param string $shippingParameters The shipping parameters to set
     * @return $this
     */
    public function setShippingParameters(string $shippingParameters): self;

    /**
     * Get shipping free flag
     *
     * @return bool True if shipping is free, false otherwise
     */
    public function getShippingFree(): bool;

    /**
     * Set shipping free flag
     *
     * @param bool $shippingFree True to set shipping as free, false otherwise
     * @return $this
     */
    public function setShippingFree(bool $shippingFree): self;

}
