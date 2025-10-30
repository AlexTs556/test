<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Email;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use Magento\Framework\Pricing\Helper\Data as PricingHelper;

class Items extends Template
{
    /**
     * @var string
     */
    protected $_template = 'OneMoveTwo_Offer::email/items.phtml';

    /**
     * @var OfferInterface|null
     */
    private ?OfferInterface $offer = null;

    /**
     * @param PricingHelper $pricingHelper
     * @param Context $context
     * @param array $data
     */
    public function __construct(
        private readonly PricingHelper $pricingHelper,
        Context $context,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Set offer
     *
     * @param OfferInterface $offer
     * @return $this
     */
    public function setOffer(OfferInterface $offer): self
    {
        $this->offer = $offer;
        return $this;
    }

    /**
     * Get offer
     *
     * @return OfferInterface|null
     */
    public function getOffer(): ?OfferInterface
    {
        return $this->offer;
    }

    /**
     * Get offer items
     *
     * @return \OneMoveTwo\Offer\Api\Data\OfferItemInterface[]
     */
    public function getOfferItems(): array
    {
        if (!$this->offer) {
            return [];
        }

        return $this->offer->getItems();
    }

    /**
     * Format price
     *
     * @param float $price
     * @return string
     */
    public function formatPrice(float $price): string
    {
        return $this->pricingHelper->currency($price, true, false);
    }
}
