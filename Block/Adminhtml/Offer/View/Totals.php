<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer\View;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use Magento\Framework\Registry;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Model\Session\Quote;
use Magento\Sales\Model\AdminOrder\Create;
use Magento\Sales\Helper\Data;
use Magento\Sales\Model\Config;

/**
 * Adminhtml quotation quote create totals block
 */
class Totals extends \Magento\Sales\Block\Adminhtml\Order\Create\Totals
{
    /**
     * Totals constructor
     *
     * @param \Magento\Backend\Block\Template\Context $context
     * @param \Magento\Backend\Model\Session\Quote $sessionQuote
     * @param \Magento\Sales\Model\AdminOrder\Create $orderCreate
     * @param \Magento\Framework\Pricing\PriceCurrencyInterface $priceCurrency
     * @param \Magento\Sales\Helper\Data $salesData
     * @param \Magento\Sales\Model\Config $salesConfig
     * @param \Magento\Framework\Registry $registry
     * @param array $data
     */
    public function __construct(
        private readonly Registry $registry,
        Context $context,
        Quote $sessionQuote,
        Create $orderCreate,
        PriceCurrencyInterface $priceCurrency,
        Data $salesData,
        Config $salesConfig,
        array $data
    ) {
        parent::__construct($context, $sessionQuote, $orderCreate, $priceCurrency, $salesData, $salesConfig, $data);
    }

    /**
     * Retrieve quote model object
     *
     * @throws LocalizedException
     */
    public function getQuote()
    {
        if ($this->registry->registry('current_quote')) {
            return $this->registry->registry('current_quote');
        }

        throw new LocalizedException(__('We can\'t get the quote instance right now.'));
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

    /**
     * Constructor
     *
     * @return void
     */
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('offer_quote_view_totals');
    }

    /**
     * Display submit quote button
     *
     * @return bool
     */
    public function displaySubmitOfferButton(): bool
    {
        return $this->getOffer()->getStatus() !== 'sent';
    }

    /**
     * @return string
     * @throws LocalizedException
     */
    public function getSendUrl(): string
    {
        return $this->getUrl('offers/offer/send', ['entity_id' => $this->getOffer()->getEntityId()]);;
    }

    /**
     * @return string
     * @throws LocalizedException
     */
    public function getPreviewOfferPdfUrl(): string
    {
        return $this->getUrl('offers/offer/pdf', ['id' => $this->getOffer()->getEntityId()]);
    }
}
