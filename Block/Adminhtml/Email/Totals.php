<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Email;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use Magento\Framework\Pricing\Helper\Data as PricingHelper;

class Totals extends Template
{
    /**
     * @var string
     */
    protected $_template = 'OneMoveTwo_Offer::email/totals.phtml';

    /**
     * @var OfferInterface|null
     */
    private ?OfferInterface $offer = null;

    /**
     * @param Context $context
     * @param PricingHelper $pricingHelper
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly PricingHelper $pricingHelper,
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
     * Format price
     *
     * @param float $price
     * @return string
     */
    public function formatPrice(float $price): string
    {
        return $this->pricingHelper->currency($price, true, false);
    }

    /**
     * Get totals data
     *
     * @return array
     */
    public function getTotals(): array
    {
        if (!$this->offer) {
            return [];
        }

        $totals = [
            [
                'label' => __('Subtotal'),
                'value' => $this->offer->getSubtotal(),
                'is_grand' => false
            ]
        ];

        if ($this->offer->getDiscountAmount() > 0) {
            $totals[] = [
                'label' => __('Discount'),
                'value' => -$this->offer->getDiscountAmount(),
                'is_grand' => false
            ];
        }

        if ($this->offer->getShippingAmount() > 0) {
            $totals[] = [
                'label' => __('Shipping'),
                'value' => $this->offer->getShippingAmount(),
                'is_grand' => false
            ];
        }

        if ($this->offer->getTaxAmount() > 0) {
            $totals[] = [
                'label' => __('Tax'),
                'value' => $this->offer->getTaxAmount(),
                'is_grand' => false
            ];
        }

        $totals[] = [
            'label' => __('Grand Total'),
            'value' => $this->offer->getGrandTotal(),
            'is_grand' => true
        ];

        return $totals;
    }
}
