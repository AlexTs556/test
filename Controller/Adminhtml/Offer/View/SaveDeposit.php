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
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use OneMoveTwo\Offer\Api\OfferManagementInterface;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use OneMoveTwo\Offer\Api\OfferDepositRepositoryInterface;

class SaveDeposit extends Action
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
        private readonly OfferDepositRepositoryInterface $offerDepositRepository
    ) {
        parent::__construct($context);
    }

    /**
     * Load the view block
     */
    public function execute()
    {
        $request = $this->getRequest();
        try {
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

    private function getMagentoQuote(): CartInterface
    {
        return $this->coreRegistry->registry('current_quote');
    }

    private function getCurrentOffer(): OfferInterface
    {
        return $this->coreRegistry->registry('current_offer');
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

        $this->saveDeposit();

        $this->saveQuote();

        $eventData = [
            'offer_model' => $this->getCurrentOffer(),
            'request' => $this->getRequest()->getPostValue(),
        ];
        $this->_eventManager->dispatch('adminhtml_offer_view_process_data_after', $eventData);
    }

    /**
     * @throws LocalizedException
     */
    private function saveDeposit(): void
    {
        $depositAmount = $this->getRequest()->getParam('deposit_amount');
        $offer = $this->getCurrentOffer();
        $offer->setDepositAmount((float)$depositAmount);
        $this->offerManagement->updateOffer($offer);
        $offerId = $offer->getEntityId();
        $offerDeposit = $this->offerDepositRepository->getByOfferId($offerId);
        if ($offerDeposit->getEntityId()) {
            $offerDeposit->setDepositAmount((float)$depositAmount);
        } else {
            $offerDeposit
                ->setOfferId((int)$offerId)
                ->setQuoteId((int)$offer->getQuoteId())
                ->setDepositAmount((float)$depositAmount);
        }

        $this->offerDepositRepository->save($offerDeposit);
    }

    private function saveQuote(): void
    {
        $magentoQuote = $this->getMagentoQuote();

        if (!$magentoQuote->getId()) {
            return;
        }

        $magentoQuote->collectTotals();
        $this->quoteRepository->save($magentoQuote);
    }
}
