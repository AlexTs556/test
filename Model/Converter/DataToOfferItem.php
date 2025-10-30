<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\Converter;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Quote\Api\Data\CartItemInterface;
use OneMoveTwo\Offer\Api\Data\OfferItemInterface;
use OneMoveTwo\Offer\Api\OfferItemRepositoryInterface;

readonly class DataToOfferItem
{
    public function __construct(
        private OfferItemRepositoryInterface $offerItemRepository,
        private SerializerInterface $serializer
    ) {
    }

    /**
     * Convert quote item to offer item
     *
     * @param CartItemInterface $quoteItem
     * @param int $offerId
     * @return OfferItemInterface
     * @throws NoSuchEntityException
     */
    public function convertQuoteItemToOfferItem(CartItemInterface $quoteItem, int $offerId): OfferItemInterface
    {
        $offerItem = $this->offerItemRepository->getByQuoteItemId((int)$quoteItem->getItemId());

        // Mapping fields from the quote item to offer item
        $offerItem->setOfferId($offerId)
            ->setProductId((int) $quoteItem->getProductId())
            ->setQuoteItemId((int) $quoteItem->getItemId())
            ->setSku($quoteItem->getSku() ?? '')
            ->setName($quoteItem->getName() ?? '')
            ->setQty($quoteItem->getQty() ?? 0.0)
            ->setPrice((float)($quoteItem->getPrice() ?? 0.0))
            ->setBasePrice((float)($quoteItem->getBasePrice() ?? 0.0))
            ->setDiscountPercent($this->calculateDiscountPercent($quoteItem))
            ->setDiscountAmount((float)($quoteItem->getDiscountAmount() ?? 0.0))
            ->setRowTotal((float)($quoteItem->getRowTotal() ?? 0.0))
            ->setIsOptional(false); // By default

        return $offerItem;
    }

    public function convertPostDataToOfferItem($postData)
    {
        if (isset($postData['customization'])) {
            $postData['customization'] = $this->serializer->serialize($postData['customization']);
        }

        if (isset($postData['attachments_item'])) {
            unset($postData['attachments_item']);
        }

        return $postData;
    }

    /**
     * Calculate discount percent
     *
     * @param CartItemInterface $quoteItem
     * @return float
     */
    private function calculateDiscountPercent(CartItemInterface $quoteItem): float
    {
        $rowTotal = $quoteItem->getRowTotal();
        $discountAmount = $quoteItem->getDiscountAmount();

        if ($discountAmount && $rowTotal && $discountAmount > 0) {
            return round(($discountAmount / $rowTotal) * 100, 2);
        }

        return 0.0;
    }

    /**
     * Check if the quote item has custom options
     *
     * @param CartItemInterface $quoteItem
     * @return bool
     */
    private function hasCustomOptions(CartItemInterface $quoteItem): bool
    {
        $options = $quoteItem->getOptions();
        return !empty($options);
    }

    /**
     * Get product options as JSON string
     *
     * @param CartItemInterface $quoteItem
     * @return string|null
     */
    private function getProductOptions(CartItemInterface $quoteItem): ?string
    {
        $options = $quoteItem->getOptions();
        if (empty($options)) {
            return null;
        }

        $productOptions = [];
        foreach ($options as $option) {
            if ($option->getCode() === 'info_buyRequest') {
                continue; // Skip buy request info
            }
            $productOptions[] = [
                'code' => $option->getCode(),
                'value' => $option->getValue()
            ];
        }

        return !empty($productOptions) ? json_encode($productOptions) : null;
    }

    /**
     * Get additional options as JSON string
     *
     * @param CartItemInterface $quoteItem
     * @return string|null
     */
    private function getAdditionalOptions(CartItemInterface $quoteItem): ?string
    {
        // Here you can add logic for additional options
        // for example, from customizable options or bundle options
        return null;
    }
}
