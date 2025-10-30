<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer\View\Tab;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Backend\Block\Template;
use Magento\Backend\Model\UrlInterface;
use Magento\Framework\Registry;
use OneMoveTwo\Offer\Model\Data\Offer;
use Magento\Store\Model\StoreManagerInterface;
use OneMoveTwo\Offer\Helper\UrlEncryption;

class OfferSummary extends Template implements TabInterface
{

    public function __construct(
        private readonly Registry $registry,
        public readonly StoreManagerInterface $storeManager,
        private readonly UrlEncryption $urlEncryption,
        Context $context,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getTabLabel(): \Magento\Framework\Phrase|string
    {
        return __('Offer Summary');
    }
    /**
     * Get Tab title
     */
    public function getTabTitle(): \Magento\Framework\Phrase|string
    {
        return __('Offer Summary');
    }

    /**
     * Check if tab can be shown
     */
    public function canShowTab(): true
    {
        return true;
    }

    /**
     * Retrieve offer model instance
     */
    public function getOffer(): Offer
    {
        return $this->registry->registry('current_offer');
    }

    /**
     * Check if tab is hidden
     */
    public function isHidden(): false
    {
        return false;
    }

    public function getOfferPublicUrl()
    {
        $offer = $this->getOffer();
        if ($offer && $offer->getId()) {
            $frontendBaseUrl = $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_WEB);
            $encryptedId = $this->urlEncryption->encryptOfferId((int)$offer->getId());
            return $frontendBaseUrl . 'offer/offer/view/hash/' . $encryptedId;
        }
        return '';
    }

    public function getOfferPrivateUrl()
    {
        $offer = $this->getOffer();
        if ($offer && $offer->getId()) {
            $frontendBaseUrl = $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_WEB);
            $encryptedId = $this->urlEncryption->encryptOfferId((int)$offer->getId());
            return $frontendBaseUrl . 'offer/offer/privateview/hash/' . $encryptedId;
        }
        return '';
    }
}
