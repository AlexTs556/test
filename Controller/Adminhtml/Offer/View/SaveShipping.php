<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Controller\Adminhtml\Offer\View;

use Magento\Backend\App\Action;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Backend\Model\Session\Quote;
use Magento\Quote\Model\QuoteRepository;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote\Address\Rate;
use Magento\Quote\Model\Quote\TotalsCollector;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use OneMoveTwo\Offer\Api\OfferManagementInterface;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use OneMoveTwo\Offer\Model\Carrier\OfferShipping;

class SaveShipping extends Action
{
    /**
     * Registry key for current offer
     */
    private const string CURRENT_OFFER_REGISTRY_KEY = 'current_offer';

    /**
     * Registry key for current quote
     */
    private const string CURRENT_QUOTE_REGISTRY_KEY = 'current_quote';

    public function __construct(
        Context $context,
        private readonly QuoteRepository $quoteRepository,
        private readonly Registry $coreRegistry,
        private readonly PageFactory $resultPageFactory,
        private readonly OfferManagementInterface $offerManagement,
        private readonly Quote $backendQuoteSession,
        private readonly OfferRepositoryInterface $offerRepository,
        private readonly RawFactory $resultRawFactory,
        private readonly OfferShipping $offerShippingCarrier,
        private readonly TotalsCollector $totalsCollector
    ) {
        parent::__construct($context);
    }

    /**
     * Execute action
     *

     */
    public function execute()
    {
        try {
            $request = $this->getRequest();
            $this->initOffer();
            $this->initQuoteSession();
            $this->initMagentoQuote();
            $this->processActionData();
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, $e->getMessage());
        }

        $asJson = $request->getParam('json');
        $block = $request->getParam('block');
        $resultPage = $this->resultPageFactory->create();
        $resultPage->addHandle('offers_offer_view_load_block_json');

        if ($block) {
            $blocks = explode(',', $block);
            if ($asJson && !in_array('message', $blocks)) {
                $blocks[] = 'message';
            }

            foreach ($blocks as $block) {
                $resultPage->addHandle('offers_offer_view_load_block_' . $block);
            }
        }

        $result = $resultPage->getLayout()->renderElement('content');
        return $this->resultRawFactory->create()->setContents($result);
    }

    /**
     * Initialize offer from request parameters
     *
     * @throws LocalizedException
     */
    private function initOffer(): void
    {
        $entityId = $this->getRequest()->getParam('entity_id');

        if (!$entityId) {
            $message = __('Offer ID is required.');
            $this->messageManager->addErrorMessage($message);
            $this->_actionFlag->set('', self::FLAG_NO_DISPATCH, true);
            throw new LocalizedException($message);
        }

        try {
            $offer = $this->offerRepository->getById((int)$entityId);
            $this->coreRegistry->register(self::CURRENT_OFFER_REGISTRY_KEY, $offer);
        } catch (NoSuchEntityException $e) {
            $message = __('This offer no longer exists.');
            $this->messageManager->addErrorMessage($message);
            $this->_actionFlag->set('', self::FLAG_NO_DISPATCH, true);
            throw new LocalizedException($message);
        }
    }

    /**
     * Initialize a quote session with offer data
     *
     * @return void
     */
    private function initQuoteSession(): void
    {
        $offer = $this->getCurrentOffer();

        if (!$offer) {
            return;
        }

        // Reset session to clean state
        $this->getSession()->_resetState();

        // Set quote ID if available
        if ($quoteId = $offer->getQuoteId()) {
            $this->getSession()->setQuoteId((int)$quoteId);
        }

        // Set customer ID if available
        if ($customerId = $offer->getCustomerId()) {
            $this->getSession()->setCustomerId((int)$customerId);
        }

        // Set store ID if available
        if ($storeId = $offer->getStoreId()) {
            $this->getSession()->setStoreId((int)$storeId);
        }
    }

    /**
     * Initialize Magento quote in registry
     *
     * @return void
     */
    private function initMagentoQuote(): void
    {
        // Check if quote is already registered
        if ($this->coreRegistry->registry(self::CURRENT_QUOTE_REGISTRY_KEY)) {
            return;
        }

        $offer = $this->getCurrentOffer();

        if (!$offer) {
            return;
        }

        // Try to get quote from session first
        $quote = $this->getSession()->getQuote();

        if ($quote->getId()) {
            $this->coreRegistry->register(self::CURRENT_QUOTE_REGISTRY_KEY, $quote);
        }

        // Override with offer's Magento quote if available
        $quote = $offer->getMagentoQuote();

        if ($quote->getId()) {
            $this->coreRegistry->unregister(self::CURRENT_QUOTE_REGISTRY_KEY);
            $this->coreRegistry->register(self::CURRENT_QUOTE_REGISTRY_KEY, $quote);
        }
    }

    /**
     * Get current Magento quote
     *
     * @return CartInterface
     */
    private function getMagentoQuote(): CartInterface
    {
        return $this->coreRegistry->registry(self::CURRENT_QUOTE_REGISTRY_KEY);
    }

    /**
     * Get current offer
     *
     * @return OfferInterface
     */
    private function getCurrentOffer(): OfferInterface
    {
        return $this->coreRegistry->registry(self::CURRENT_OFFER_REGISTRY_KEY);
    }

    /**
     * Get backend quote session
     *
     * @return Quote
     */
    private function getSession(): Quote
    {
        return $this->backendQuoteSession;
    }

    /**
     * Process action data
     *
     * @throws LocalizedException
     */
    private function processActionData(): void
    {
        $eventData = [
            'offer_model' => $this->getCurrentOffer(),
            'request_model' => $this->getRequest(),
            'session' => $this->_getSession(),
        ];

        $this->_eventManager->dispatch('adminhtml_offer_view_process_data_before', $eventData);

        $this->saveShipping();
        $this->saveQuote();

        $eventData = [
            'offer_model' => $this->getCurrentOffer(),
            'request' => $this->getRequest()->getPostValue(),
        ];
        $this->_eventManager->dispatch('adminhtml_offer_view_process_data_after', $eventData);
    }

    /**
     * Save shipping information
     *
     * @throws LocalizedException
     */
    private function saveShipping(): void
    {
        $offer = $this->getCurrentOffer();
        $request = $this->getRequest();
        $shippingData = $request->getParam('offer_shipping', []);

        if (!empty($shippingData)) {
            $offer->setShippingMethod($shippingData['shipping_name'] ?? 'offer_shipping');
            $offer->setShippingPrice((float)($shippingData['shipping_price'] ?? 0));
            $offer->setShippingFree(!empty($shippingData['shipping_free']));

            $parameters = [];

            if (!empty($shippingData['carrier_name'])) {
                $parameters['carrier_name'] = trim($shippingData['carrier_name']);
            }

            if (!empty($shippingData['delivery_time'])) {
                $parameters['delivery_time'] = trim($shippingData['delivery_time']);
            }

            if (!empty($shippingData['additional_notes'])) {
                $parameters['additional_notes'] = trim($shippingData['additional_notes']);
            }

            $offer->setShippingParameters(!empty($parameters) ? json_encode($parameters) : '');

            $this->messageManager->addSuccessMessage(__('Offer shipping information has been saved.'));

        } else {
            $offer->setShippingMethod('');
            $offer->setShippingPrice(0);
            $offer->setShippingFree(false);
            $offer->setShippingParameters('');
            $this->messageManager->addSuccessMessage(__('Offer shipping has been disabled.'));
        }

        // Save offer
        $this->offerManagement->updateOffer($offer);

        // Update quote shipping method if quote exists
        $this->updateQuoteShippingMethod(!empty($shippingData), $shippingData);
    }

    /**
     * Update quote shipping method - THE RIGHT WAY
     *
     * @param bool $useOfferShipping
     * @param array $shippingData
     * @return void
     */
    private function updateQuoteShippingMethod(bool $useOfferShipping, array $shippingData): void
    {
        $quote = $this->getMagentoQuote();

        if (!$quote || !$quote->getId()) {
            return;
        }

        if ($useOfferShipping) {
            $this->applyOfferShippingMethod($quote, $shippingData);
        } else {
            $this->removeShippingMethod($quote);
        }
    }

    /**
     * Apply offer shipping method to quote
     *
     * @param $quote
     * @param array $shippingData
     * @throws LocalizedException
     */
    private function applyOfferShippingMethod($quote, array $shippingData): void
    {
        $shippingAddress = $quote->getShippingAddress();

        if (!$shippingAddress || $quote->isVirtual()) {
            throw new LocalizedException(__('Cannot apply shipping method: quote is virtual or has no shipping address'));
        }

        // VALIDATE that address is correctly configured
        $this->validateShippingAddress($quote, $shippingAddress);

        // Get carrier data
        $carrierCode = $this->offerShippingCarrier->getCarrierCode();
        $allowedMethods = $this->offerShippingCarrier->getAllowedMethods();
        $methodCode = array_key_first($allowedMethods);

        if (!$methodCode) {
            throw new LocalizedException(__('Offer shipping carrier has no allowed methods'));
        }

        $shippingMethod = $carrierCode . '_' . $methodCode;

        // Get the price
        $shippingPrice = !empty($shippingData['shipping_free']) ? 0 : (float)($shippingData['shipping_price'] ?? 0);

        // Create Rate object
        /** @var Rate $rate */
        $rate = $this->_objectManager->create(Rate::class);
        $rate->setCode($shippingMethod)
            ->setPrice($shippingPrice)
            ->setCarrier($carrierCode)
            ->setCarrierTitle($this->offerShippingCarrier->getConfigData('title') ?: 'Offer Shipping')
            ->setMethod($methodCode)
            ->setMethodTitle($this->offerShippingCarrier->getConfigData('method_title') ?: 'Offer Delivery');

        // Clear old shipping rates
        $shippingAddress->removeAllShippingRates();

        // Add our rate
        $shippingAddress->addShippingRate($rate);

        // Set shipping method
        $shippingAddress->setShippingMethod($shippingMethod);

        // Set description
        $carrierTitle = $this->offerShippingCarrier->getConfigData('title') ?: 'Offer Shipping';
        $methodTitle = $this->offerShippingCarrier->getConfigData('method_title') ?: 'Offer Delivery';
        $shippingDescription = $carrierTitle . ' - ' . $methodTitle;
        $shippingAddress->setShippingDescription($shippingDescription);

        // Set shipping amount
        $shippingAddress->setShippingAmount($shippingPrice);
        $shippingAddress->setBaseShippingAmount($shippingPrice);
    }

    /**
     * Check that shipping address is correctly configured
     *
     * @param $quote
     * @param $shippingAddress
     * @throws LocalizedException
     */
    private function validateShippingAddress($quote, $shippingAddress): void
    {
        // Check that the quote has items for shipping
        $shippableItems = [];
        foreach ($quote->getAllVisibleItems() as $item) {
            if (!$item->getProduct()->isVirtual()) {
                $shippableItems[] = $item;
            }
        }

        if (empty($shippableItems)) {
            throw new LocalizedException(__('Quote has no shippable items'));
        }

        // Check that shipping address has the necessary data
        if (!$shippingAddress->getCountryId()) {
            throw new LocalizedException(__('Shipping address is missing country'));
        }

        if (!$shippingAddress->getPostcode()) {
            throw new LocalizedException(__('Shipping address is missing postcode'));
        }

        // Check that shipping address has items (if not - this is a serious problem)
        if (!$shippingAddress->getAllItems()) {
            throw new LocalizedException(
                __('Shipping address has no items. This indicates a data integrity issue with the quote.')
            );
        }
    }

    /**
     * Remove shipping method
     *
     * @param $quote
     * @throws LocalizedException
     */
    private function removeShippingMethod($quote): void
    {
        $shippingAddress = $quote->getShippingAddress();

        if (!$shippingAddress) {
            throw new LocalizedException(__('Quote has no shipping address'));
        }

        // Clear shipping method
        $shippingAddress->setShippingMethod(null);
        $shippingAddress->setShippingAmount(0);
        $shippingAddress->setBaseShippingAmount(0);
        $shippingAddress->setShippingDescription(null);

        // Clear all shipping rates
        $shippingAddress->removeAllShippingRates();
    }

    /**
     * Save quote with recalculated totals - THE RIGHT WAY
     *
     * @return void
     * @throws LocalizedException
     */
    private function saveQuote(): void
    {
        $quote = $this->getMagentoQuote();

        if (!$quote || !$quote->getId()) {
            return;
        }

        try {
            // Reset totals collection flag
            $quote->setTotalsCollectedFlag(false);

            // Get shipping address
            $shippingAddress = $quote->getShippingAddress();

            if ($shippingAddress) {
                // Clear cache
                $shippingAddress->unsetData('cached_items_all');
                $shippingAddress->unsetData('cached_items_nominal');
                $shippingAddress->unsetData('address_shipping_tax_amount');
                $shippingAddress->unsetData('address_tax_amount');

                // Set flag for collecting shipping rates
                $shippingAddress->setCollectShippingRates(true);
            }

            // Use TotalsCollector for correct recalculation
            //$this->totalsCollector->collectAddressTotals($quote, $shippingAddress);

            // Recalculate total quote totals
            $quote->collectTotals();

            // Save quote
            $this->quoteRepository->save($quote);

        } catch (\Exception $e) {
            throw new LocalizedException(__('Error saving quote: %1', $e->getMessage()));
        }
    }

    /**
     * Check if user has permission to access this action
     *
     * @return bool
     */
    protected function _isAllowed(): bool
    {
        return $this->_authorization->isAllowed('OneMoveTwo_Offer::offer_save');
    }
}
