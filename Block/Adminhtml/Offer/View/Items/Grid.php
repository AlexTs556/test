<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer\View\Items;

use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\CatalogInventory\Api\StockStateInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Quote\Model\Quote\Item;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use Magento\Quote\Model\QuoteRepository;
use Magento\Catalog\Helper\Image;
use Magento\Tax\Block\Item\Price\Renderer;
use Magento\Quote\Api\Data\CartItemInterface;
use Magento\Catalog\Helper\Product\Configuration;
use Magento\Framework\Registry;
use OneMoveTwo\Offer\Api\Data\OfferInterface;

class Grid extends \Magento\Sales\Block\Adminhtml\Order\Create\Items\Grid
{
    const string ALTERNATIVE_COST_FIELD = 'price';

    private $currentOffer = null;

    public function __construct(
        private readonly Configuration $productConfig,
        private readonly Registry $coreRegistry,
        private readonly OfferRepositoryInterface $offerRepository,
        private readonly Renderer $itemPriceRenderer,
        private readonly Image $imageHelper,
        private readonly QuoteRepository $quoteRepository,
        private SerializerInterface $serializer,
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Backend\Model\Session\Quote $sessionQuote,
        \Magento\Sales\Model\AdminOrder\Create $orderCreate,
        PriceCurrencyInterface $priceCurrency,
        \Magento\Wishlist\Model\WishlistFactory $wishlistFactory,
        \Magento\GiftMessage\Model\Save $giftMessageSave,
        \Magento\Tax\Model\Config $taxConfig,
        \Magento\Tax\Helper\Data $taxData,
        \Magento\GiftMessage\Helper\Message $messageHelper,
        StockRegistryInterface $stockRegistry,
        StockStateInterface $stockState,
        array $data = []
    ) {
        parent::__construct(
            $context,
            $sessionQuote,
            $orderCreate,
            $priceCurrency,
            $wishlistFactory,
            $giftMessageSave,
            $taxConfig,
            $taxData,
            $messageHelper,
            $stockRegistry,
            $stockState,
            $data
        );
    }

    /**
     * Get order item extra info block
     *
     * @param Item $item
     * @return \Magento\Framework\View\Element\AbstractBlock
     */
    public function getItemExtraInfo($item)
    {
        return $this->getLayout()->getBlock('quote_item_extra_info')->setItem($item);
    }

    public function getLoadBlockUrl(): string
    {
        $offerId = $this->getRequest()->getParam('entity_id');
        return $this->getUrl('offers/offer_view/loadBlock', ['entity_id' => $offerId]);
    }

    /**
     * Accept option value and return its formatted view
     *
     * @param string|array $optionValue
     * @return array
     */
    public function getFormatedOptionValue($optionValue)
    {
        $params = [
            'max_length' => 55,
            'cut_replacer' => ' <a href="#" class="dots tooltip toggle" onclick="return false">...</a>'
        ];

        return $this->productConfig->getFormattedOptionValue($optionValue, $params);
    }

    /**
     * Get original subtotal
     *
     * @return float
     */
    public function getOriginalSubtotal()
    {
        return $this->getQuote()->getOriginalSubtotal();
    }

    /**
     * Retrieve quote model
     */
    public function getQuote()
    {
        if (!$quote = $this->coreRegistry->registry('current_quote')) {
            $offer = $this->getOffer();
            if (!$offer->getId() || !$offer->getQuoteId()) {
                $offer = $this->offerRepository->getById($this->getRequest()->getParam('entity_id'));
            }

            $quote = $this->quoteRepository->get($offer->getQuoteId());

            $this->coreRegistry->register(
                'current_quote',
                $quote
            );
        }

        return $quote;
    }

    public function getOffer(): OfferInterface
    {
        if (!$this->currentOffer) {
            $offerId = $this->getRequest()->getParam('entity_id');
            $this->currentOffer = $this->offerRepository->getById((int)$offerId);
        }

        return $this->currentOffer;
    }

    public function prepareOfferItemData(CartItemInterface $quoteItem): array
    {
        $offer = $this->getOffer();
        $itemData = [
            'quote_item_id' => $quoteItem->getId(),
            'name' => $quoteItem->getName(),
            'sku' => $quoteItem->getSku(),
            'qty' => $quoteItem->getQty(),
            'price' => (float)$quoteItem->getPrice(),
            'original_price' => (float)$quoteItem->getPrice(),
            'quote_id' => $quoteItem->getQuoteId(),
            'offer_id' => $offer->getEntityId(),
            'image_url' => $this->getProductImageUrl($quoteItem->getProduct()),
            'media_url' => $this->getBaseUrl() . 'pub/media/',
            'stock_quantity' => '', // Can get real stock data
        ];

        $offerItems = $offer->getItems();

        foreach ($offerItems as $offerItem) {
            if ($offerItem->getQuoteItemId() != $quoteItem->getId()) {
                continue;
            }

            $itemData['item_id'] = $offerItem->getItemId();
            $itemData['customer_note'] = $offerItem->getCustomerNote() ?? '';
            $itemData['internal_note'] = $offerItem->getInternalNote() ?? '';
            $itemData['is_optional'] = $offerItem->getIsOptional();
            $itemData['ignore_inventory'] = $offerItem->getIgnoreInventory();
            $itemData['customization'] = $offerItem->getCustomization() ? $this->serializer->unserialize($offerItem->getCustomization()) : [];
            $itemData['existing_files'] = $this->prepareOfferItemAttachmentsData($offerItem->getAttachments()) ?? [];
            break;
        }

        return $itemData;
    }

    private function prepareOfferItemAttachmentsData($offerItemAttachments): array
    {
        if (!$offerItemAttachments) {
            return [];
        }

        $data = [];
        foreach ($offerItemAttachments as $attachment) {
            $data[] = $attachment->getData();
        }

        return $data;
    }

    /**
     * Get cost total
     *
     * @param bool|true $useAlternativeCostField
     * @return float
     */
    public function getCostTotal($useAlternativeCostField = true)
    {
        $totalCost = 0;
        foreach ($this->getQuote()->getAllVisibleItems() as $item) {
            $itemCost = $this->getItemCost($item, $useAlternativeCostField);
            $totalCost += $itemCost * $item->getQty();
        }

        return $totalCost;
    }

    /**
     * Get item cost
     *
     * @param \Magento\Quote\Model\Quote\Item $item
     * @param bool|true $useAlternativeCostField
     * @return float
     */
    public function getItemCost(\Magento\Quote\Model\Quote\Item $item, $useAlternativeCostField = true)
    {
        $itemCost = $item->getCost();
        if (!$itemCost) {
            $itemCost = $item->getBaseCost();
        }

        if (!$itemCost && $useAlternativeCostField) {
            $itemCost = $item->getData(self::ALTERNATIVE_COST_FIELD);
        }

        return $itemCost;
    }

    /**
     * Get total item qty
     *
     * @return int
     */
    public function getTotalItemQty()
    {
        $itemsQty = 0;
        foreach ($this->getQuote()->getAllVisibleItems() as $item) {
            $itemQty = $item->getQty();
            $itemsQty += $itemQty;
        }

        return $itemsQty;
    }

    /**
     * Constructor
     *
     * @return void
     */
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('quotation_quote_view_search_grid');
    }

    /**
     * Force disable cache
     *
     * @return bool
     */
    protected function getCacheLifetime(): bool
    {
        return false;
    }

    public function getProductImageUrl($product): string
    {
        return $this->imageHelper->init(
            $product,
            'product_thumbnail_image'
        )->setImageFile(
            $product->getSmallImage()
        )->resize(
            100,
            100
        )->getUrl();
    }


    /**
     * Calculate total amount for the (tier) item
     *
     * @param \Magento\Quote\Model\Quote\Item $item
     * @return string
     */
    public function getTotalAmountWithoutDiscount(Item $item): string
    {
        return $this->convertPrice($item->getPrice() * $item->getQty());
    }

    /**
     * Calculate total amount for the (tier) item
     *
     * @param \Magento\Quote\Model\Quote\Item $item
     * @return float
     */
    public function getTotalAmount($item): float
    {
        return $this->itemPriceRenderer->getTotalAmount($item);
    }

    /**
     * Calculate total amount excl. tax for the (tier) item
     *
     * @param \Magento\Quote\Model\Quote\Item $item
     * @return float
     */
    public function getTotalAmountExclTax($item)
    {
        $calculateItem = $item;

        return $calculateItem->getRowTotal()
            - $calculateItem->getDiscountAmount()
            + $calculateItem->getDiscountTaxCompensationAmount();
    }

    /**
     * Calculate base total amount excl. tax for the (tier) item
     *
     * @param \Magento\Quote\Model\Quote\Item $item
     * @return float
     */
    public function getBaseTotalAmountExclTax($item)
    {
        $calculateItem = $item;

        return $calculateItem->getBaseRowTotal()
            - $calculateItem->getBaseDiscountAmount()
            + $calculateItem->getBaseDiscountTaxCompensationAmount();
    }

    /**
     * Return html button which calls configure window
     *
     * @param Item $item
     * @return string
     */
    public function getConfigureButtonHtml($item)
    {
        $product = $item->getProduct();

        $options = ['label' => $this->escapeHtmlAttr(__('Configure'))];
        if ($product->canConfigure()) {
            $options['onclick'] = sprintf('offer.showQuoteItemConfiguration(%s)', $item->getId());
        } else {
            $options['class'] = ' disabled';
            $options['title'] = $this->escapeHtmlAttr(__('This product does not have any configurable options'));
        }

        return $this->getLayout()->createBlock(
            \Magento\Backend\Block\Widget\Button::class
        )->setData($options)->toHtml();
    }

    /**
     * Get the item original price
     *
     * @param Item $item
     * @return string
     */
    public function getItemOrigPrice($item): string
    {
        return $this->convertPrice($item->getProduct()->getPrice());
    }

    public function getTotalItemsCount(): int
    {
        return (int)$this->getQuote()->getItemsQty();
    }
}
