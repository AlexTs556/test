<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Api\Data;

/**
 * Interface for offer item data
 *
 * This interface provides methods for accessing and modifying offer item data.
 * Offer items represent products included in an offer with their quantities, prices, and options.
 *
 * @api
 */
interface OfferItemInterface
{
    /**
     * Cache tag for offer item entity
     */
    public const string CACHE_TAG = 'offer_item';

    /**
     * Constants for field names
     */
    public const string ITEM_ID = 'item_id';
    public const string OFFER_ID = 'offer_id';
    public const string PRODUCT_ID = 'product_id';
    public const string QUOTE_ITEM_ID = 'quote_item_id';
    public const string SKU = 'sku';
    public const string NAME = 'name';
    public const string QTY = 'qty';
    public const string PRICE = 'price';
    public const string BASE_PRICE = 'base_price';
    public const string DISCOUNT_PERCENT = 'discount_percent';
    public const string DISCOUNT_AMOUNT = 'discount_amount';
    public const string ROW_TOTAL = 'row_total';
    public const string IS_OPTIONAL = 'is_optional';
    public const string IGNORE_INVENTORY = 'ignore_inventory';
    public const string HAS_CUSTOM_OPTIONS = 'has_custom_options';
    public const string CUSTOMIZATION = 'customization';
    public const string INTERNAL_NOTE = 'internal_note';
    public const string CUSTOMER_NOTE = 'customer_note';
    public const string CREATED_AT = 'created_at';
    public const string UPDATED_AT = 'updated_at';

    /**
     * Get item ID
     *
     * @return int|null The offer item ID or null if not set
     */
    public function getItemId(): ?int;

    /**
     * Set item ID
     *
     * @param int $itemId The offer item ID to set
     * @return $this
     */
    public function setItemId(int $itemId): self;

    /**
     * Get offer ID
     *
     * @return int The ID of the offer this item belongs to
     */
    public function getOfferId(): int;

    /**
     * Set offer ID
     *
     * @param int $offerId The ID of the offer this item belongs to
     * @return $this
     */
    public function setOfferId(int $offerId): self;

    /**
     * Get product ID
     *
     * @return int The ID of the product this item represents
     */
    public function getProductId(): int;

    /**
     * Set product ID
     *
     * @param int $productId The ID of the product this item represents
     * @return $this
     */
    public function setProductId(int $productId): self;

    /**
     * Get Quote Item ID
     *
     * @return int
     */
    public function getQuoteItemId(): int;

    /**
     * Set Quote Item ID
     *
     * @param int $quoteItemId
     * @return $this
     */
    public function setQuoteItemId(int $quoteItemId): self;
    /**
     * Get SKU
     *
     * @return string
     */
    public function getSku(): string;

    /**
     * Set SKU
     *
     * @param string $sku
     * @return $this
     */
    public function setSku(string $sku): self;

    /**
     * Get the product name
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Set the product name
     *
     * @param string $name
     * @return $this
     */
    public function setName(string $name): self;

    /**
     * Get quantity
     *
     * @return float
     */
    public function getQty(): float;

    /**
     * Set quantity
     *
     * @param float $qty
     * @return $this
     */
    public function setQty(float $qty): self;

    /**
     * Get price
     *
     * @return float
     */
    public function getPrice(): float;

    /**
     * Set price
     *
     * @param float $price
     * @return $this
     */
    public function setPrice(float $price): self;

    /**
     * Get base price
     *
     * @return float|null
     */
    public function getBasePrice(): ?float;

    /**
     * Set base price
     *
     * @param float|null $basePrice
     * @return $this
     */
    public function setBasePrice(?float $basePrice): self;

    /**
     * Get discount percent
     *
     * @return float|null
     */
    public function getDiscountPercent(): ?float;

    /**
     * Set discount percent
     *
     * @param float|null $discountPercent
     * @return $this
     */
    public function setDiscountPercent(?float $discountPercent): self;

    /**
     * Get discount amount
     *
     * @return float|null
     */
    public function getDiscountAmount(): ?float;

    /**
     * Set the discount amount
     *
     * @param float|null $discountAmount
     * @return $this
     */
    public function setDiscountAmount(?float $discountAmount): self;

    /**
     * Get row total
     *
     * @return float
     */
    public function getRowTotal(): float;

    /**
     * Set row total
     *
     * @param float $rowTotal
     * @return $this
     */
    public function setRowTotal(float $rowTotal): self;

    /**
     * Get is an optional flag
     *
     * @return bool
     */
    public function getIsOptional(): bool;

    /**
     * Set is an optional flag
     *
     * @param bool $isOptional
     * @return $this
     */
    public function setIsOptional(bool $isOptional): self;

    /**
     * Get Ignore Inventory flag
     *
     * @return bool
     */
    public function getIgnoreInventory(): bool;

    /**
     * Set Ignore Inventory flag
     *
     * @param bool $ignoreInventory
     * @return $this
     */
    public function setIgnoreInventory(bool $ignoreInventory): self;

    /**
     * Get has a custom options flag
     *
     * @return bool
     */
    public function getHasCustomOptions(): bool;

    /**
     * Set has a custom options flag
     *
     * @param bool $hasCustomOptions
     * @return $this
     */
    public function setHasCustomOptions(bool $hasCustomOptions): self;

    /**
     * Get product options
     *
     * @return string|null
     */
    public function getCustomization(): ?string;

    /**
     * Set product options
     *
     * @param string|null $customization
     * @return $this
     */
    public function setCustomization(?string $customization): self;


    /**
     * Get internal note
     *
     * @return string|null
     */
    public function getInternalNote(): ?string;

    /**
     * Set internal note
     *
     * @param string|null $internalNote
     * @return $this
     */
    public function setInternalNote(?string $internalNote): self;

    /**
     * Get customer note
     *
     * @return string|null
     */
    public function getCustomerNote(): ?string;

    /**
     * Set customer note
     *
     * @param string|null $customerNote
     * @return $this
     */
    public function setCustomerNote(?string $customerNote): self;


    /**
     * Get created at
     *
     * @return string
     */
    public function getCreatedAt(): string;

    /**
     * Set created at
     *
     * @param string $createdAt
     * @return $this
     */
    public function setCreatedAt(string $createdAt): self;

    /**
     * Get updated at
     *
     * @return string
     */
    public function getUpdatedAt(): string;

    /**
     * Set updated at
     *
     * @param string $updatedAt
     * @return $this
     */
    public function setUpdatedAt(string $updatedAt): self;
}
