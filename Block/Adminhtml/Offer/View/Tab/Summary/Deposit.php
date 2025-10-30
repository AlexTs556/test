<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer\View\Tab\Summary;

use Magento\Backend\Block\Template;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use Magento\Backend\Block\Template\Context;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Backend\Model\Session\Quote;

class Deposit extends Template
{

    public function __construct(
        private readonly Registry $registry,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly Quote $quoteSession,
        Context $context,
        array $data = []
    ) {
        parent::__construct($context, $data);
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

    public function getOfferDepositAmount(): float|int
    {
        return $this->getOffer()->getDepositAmount() ?? 0;
    }

    public function getSaveDepositUrl(): string
    {
        return $this->getUrl('offers/offer_view/saveDeposit', ['entity_id' => $this->getOffer()->getEntityId()]);
    }

    public function formatPrice($value): string
    {
        return $this->priceCurrency->format(
            $value,
            true,
            PriceCurrencyInterface::DEFAULT_PRECISION,
            $this->getStore()
        );
    }

    private function getStore(): \Magento\Store\Model\Store
    {
        return $this->quoteSession->getQuote()->getStore();
    }
}
