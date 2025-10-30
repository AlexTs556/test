<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer\View\Tab;

use Exception;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Backend\Block\Template;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use OneMoveTwo\Offer\Model\Carrier\OfferShipping;

class ShippingInfo extends Template implements TabInterface
{

    public function __construct(
        private readonly OfferShipping $offerShipping,
        private readonly Registry $registry,
        Context $context,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getTabLabel(): \Magento\Framework\Phrase|string
    {
        return __('Shipping Information');
    }
    /**
     * Get Tab title
     */
    public function getTabTitle(): \Magento\Framework\Phrase|string
    {
        return __('Shipping Information');
    }

    /**
     * Check if tab can be shown
     */
    public function canShowTab(): true
    {
        return true;
    }

    /**
     * Check if tab is hidden
     */
    public function isHidden(): false
    {
        return false;
    }

    /**
     * @throws LocalizedException
     */
    public function getOffer(): OfferInterface
    {
        if ($this->registry->registry('current_offer')) {
            return $this->registry->registry('current_offer');
        }

        throw new LocalizedException(__('We can\'t get the offer instance right now.'));
    }

    public function getOfferShippingCode(): string
    {
        return $this->offerShipping->getCarrierCode();
    }

    public function getSaveShippingUrl(): string
    {
        return $this->getUrl('offers/offer_view/saveShipping', ['entity_id' => $this->getOffer()->getEntityId()]);
    }

    public function getShippingParameters(): array
    {
        $offer = $this->getOffer();
        $parametersJson = $offer->getShippingParameters();

        if (!$parametersJson) {
            return [];
        }

        try {
            return json_decode($parametersJson, true) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }

}
