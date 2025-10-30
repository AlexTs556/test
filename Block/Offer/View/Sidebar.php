<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Offer\View;

use OneMoveTwo\Offer\Block\Offer\View;
use Magento\Backend\Model\UrlInterface;

class Sidebar extends View
{
    protected $_template = 'OneMoveTwo_Offer::offer/view/sidebar.phtml';

    public function getTemplate()
    {
        return $this->_template;
    }

    /**
     * Get the total amount
     *
     * @return float
     */
    public function getTotalAmount(): float
    {
        $offer = $this->getOffer();
        if ($offer && $offer->getGrandTotal()) {
            return $offer->getGrandTotal() + $offer->getShippingPrice() ?? 0;
        }

        return 0.0;
    }

    /**
     * Get saving amount
     *
     * @return float
     */
    public function getDiscountAmount(): float
    {
        $offer = $this->getOffer();
        if ($offer && $offer->getDiscountAmount()) {
            return $offer->getDiscountAmount();
        }

        return 0.0;
    }

    /**
     * Get an estimated delivery date
     *
     * @return string
     */
    public function getExpiryDate(): string
    {
        $offer = $this->getOffer();
        if ($offer && $offer->getExpiryDate()) {
            return $this->formatDate($offer->getExpiryDate());
        }

        // Default fallback date if not available
        return $this->formatDate(date('Y-m-d', strtotime('+7 days')));
    }

    /**
     * Get quote ID associated with the offer
     *
     * @return int|null
     */
    public function getOfferQuoteId(): ?int
    {
        $offer = $this->getOffer();
        return $offer?->getQuoteId();
    }

    /**
     * Get net amount
     *
     * @return float
     */
    public function getDepositAmount(): float
    {
        $offer = $this->getOffer();
        if ($offer && $offer->getDepositAmount()) {
            return (float)$offer->getDepositAmount();
        }

        return 0.0;
    }

    public function getRemainingBalance(): float
    {
        return $this->getTotalAmount() - $this->getDepositAmount();
    }

    /**
     * Get support phone
     *
     * @return string
     */
    public function getSupportPhone(): string
    {
        return '05222 960 4810';
    }

    public function getApplyOfferUrl(): string
    {
        return $this->getUrl('/offer/cart/applyOffer');
    }

    public function getCheckCartStatusUrl(): string
    {
        return $this->getUrl('/offer/cart/status');
    }
}
