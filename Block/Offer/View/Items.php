<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Offer\View;

use Magento\Framework\Pricing\Helper\Data as PricingHelper;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\View\Element\Template\Context;
use OneMoveTwo\Offer\Api\Data\OfferItemInterface;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use OneMoveTwo\Offer\Block\Offer\View;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Framework\Exception\NoSuchEntityException;
use OneMoveTwo\Offer\Helper\UrlEncryption;
use OneMoveTwo\Offer\Model\Admin\OfferCreator;
use Psr\Log\LoggerInterface;

class Items extends View
{
    protected $_template = 'OneMoveTwo_Offer::offer/view/items.phtml';

    /**
     * @param ProductRepositoryInterface $productRepository
     * @param ImageHelper $imageHelper
     * @param OfferRepositoryInterface $offerRepository
     * @param PricingHelper $pricingHelper
     * @param SerializerInterface $serializer
     * @param LoggerInterface $logger
     * @param UrlEncryption $urlEncryption
     * @param OfferCreator $offerCreator
     * @param Context $context
     * @param array $data
     */
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
        private readonly ImageHelper $imageHelper,
        OfferRepositoryInterface $offerRepository,
        PricingHelper $pricingHelper,
        SerializerInterface $serializer,
        LoggerInterface $logger,
        UrlEncryption $urlEncryption,
        OfferCreator $offerCreator,
        Context $context,
        array $data = []
    ) {
        parent::__construct(
            $offerRepository,
            $pricingHelper,
            $serializer,
            $logger,
            $urlEncryption,
            $offerCreator,
            $context,
            $data
        );
    }

    public function getTemplate()
    {
        return $this->_template;
    }

    /**
     * Get offer items
     *
     * @return OfferItemInterface[]
     */
    public function getOfferItems(): array
    {
        $offer = $this->getOffer();
        if ($offer) {
            try {
                return $offer->getItems() ?? [];
            } catch (\Exception $e) {
                $this->logger->error('Error getting offer items: ' . $e->getMessage());
            }
        }

        return [];
    }

    public function unSerializeItemCustomization(string $itemCustomization): float|int|bool|array|string|null
    {
        return $this->serializer->unserialize($itemCustomization);
    }

    /**
     * Get product main image URL
     *
     * @param OfferItemInterface $item
     * @return string
     */
    public function getProductImage($item): string
    {
        $productId = $item->getProductId();

        try {
            $product = $this->productRepository->getById($productId);

            // Get the main product image
            $imageUrl = $this->imageHelper->init($product, 'product_base_image')->getUrl();

            return $imageUrl;

        } catch (NoSuchEntityException $e) {
            $this->logger->error('Product not found with ID: ' . $productId);
        } catch (\Exception $e) {
            $this->logger->error('Error loading product image for ID ' . $productId . ': ' . $e->getMessage());
        }

        // Return placeholder image if product not found or error occurred
        return $this->getViewFileUrl('images/product-placeholder.jpg');
    }
}
