<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Controller\Adminhtml\Offer\View;

use Exception;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Type\AbstractType;
use Magento\Framework\DataObject\Factory as ObjectFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use OneMoveTwo\Offer\Api\Data\OfferItemInterface;
use OneMoveTwo\Offer\Api\OfferManagementInterface;
use Psr\Log\LoggerInterface;
use OneMoveTwo\Offer\Model\OfferRepository;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Backend\Model\Session\Quote;
use Magento\Quote\Model\QuoteRepository;
use Magento\Quote\Api\Data\CartInterface;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use Magento\Backend\App\Action;
use OneMoveTwo\Offer\Service\OfferAttachmentManagementService;
use OneMoveTwo\Offer\Api\OfferItemAttachmentManagementInterface;
use OneMoveTwo\Offer\Model\Converter\DataToOfferItem;
use OneMoveTwo\Offer\Api\OfferItemManagementInterface;
use Magento\Quote\Model\Quote\Item\Updater;
use OneMoveTwo\Offer\Model\Converter\QuoteToOffer;
use OneMoveTwo\Offer\Api\OfferItemRepositoryInterface;
use OneMoveTwo\Offer\Service\Cloning\QuoteItemCloning;
use OneMoveTwo\Offer\Service\Cloning\OfferItemCloning;

class LoadBlock extends Action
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
        private readonly ProductRepositoryInterface $productRepository,
        private readonly LoggerInterface $logger,
        private readonly ObjectFactory $objectFactory,
        private readonly OfferAttachmentManagementService $attachmentManagement,
        private readonly OfferManagementInterface $offerManagement,
        private readonly DataToOfferItem $dataToOfferItemConverter,
        private readonly Quote $backendQuoteSession,
        private readonly OfferRepository $offerRepository,
        private readonly RawFactory $resultRawFactory,
        private readonly Updater $quoteItemUpdater,
        private readonly QuoteItemCloning $quoteItemCloning,
        private readonly OfferItemCloning $offerItemCloning,
        private readonly QuoteToOffer $quoteToOfferConverter,
        private readonly OfferItemManagementInterface $offerItemManagement,
        private readonly OfferItemRepositoryInterface $offerItemRepository,
        private readonly OfferItemAttachmentManagementInterface $offerItemAttachmentManagement,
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

        if ($this->getRequest()->has('item') && $asJson) {
            $resultPage->addHandle('offers_offer_view_load_block_json');
        } elseif ($asJson) {
            $resultPage->addHandle('offers_offer_view_load_block_json');
        }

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
        if ($request->getParam('as_js_varname')) {
            $this->_session->setUpdateResult($result);
            return $this->resultRedirectFactory->create()->setPath('offers/*/showUpdateResult');
        }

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

        /**
         * Adding products to quote from special grid
         */
        if ($this->getRequest()->has('item') && !$this->getRequest()->getPost('update_items')) {
            $items = $this->getRequest()->getPost('item');
            $this->addItemsToQuote($items);
        }

        if ($this->getRequest()->has('item') && $this->getRequest()->getPost('update_items')) {
            $this->updateQuoteItems();
        }

        $this->saveQuote();

        $data = $this->getRequest()->getPostValue();

        $this->updateOfferData($data);
        $this->processOfferAttachments($data);

        $this->updateOfferItemData($data);
        $this->processOfferItemAttachments($data);

        $eventData = [
            'offer_model' => $this->getCurrentOffer(),
            'request' => $this->getRequest()->getPostValue(),
        ];
        $this->_eventManager->dispatch('adminhtml_offer_view_process_data_after', $eventData);
    }


    /**
     * @throws NoSuchEntityException
     */
    private function updateQuoteItems(): void
    {
        if (!$this->getRequest()->getPost('update_items')) {
            return;
        }

        $items = $this->getRequest()->getPost('item', []);

        foreach ($items as $itemId => $itemInfo) {
            if (isset($itemInfo['action']) && $itemInfo['action'] == 'remove') {
                continue;
            }

            $quoteItem = $this->getMagentoQuote()->getItemById($itemId);
            $itemInfo['qty'] = (double)$itemInfo['qty'];
            $this->quoteItemUpdater->update($quoteItem, $itemInfo);
        }

        if ($this->getRequest()->getPost('remove_items')) {
            foreach ($items as $itemId => $item) {
                if (isset($item['action']) && $item['action'] == 'remove') {
                    $this->getMagentoQuote()->removeItem($itemId);
                }
            }
        }

        if ($this->getRequest()->getPost('duplicate_items')) {
            foreach ($items as $key => $item) {
                if (isset($item['action']) && $item['action'] == 'duplicate') {
                    $originalItem = $this->getMagentoQuote()->getItemById($key);
                    if (!$originalItem->getId()) {
                        throw new \Magento\Framework\Exception\NoSuchEntityException(
                            __('Item %1 does not exist', $key)
                        );
                    }

                    $clonedItem = $this->quoteItemCloning->cloneItem($originalItem, $this->getMagentoQuote());
                    if ($clonedItem->getId()) {
                        $this->getMagentoQuote()->getItemsCollection()->addItem($clonedItem);

                        $originalOfferItem = $this->offerItemRepository->getByQuoteItemId((int)$originalItem->getId());

                        if ($originalOfferItem->getId()) {
                            $offer = $this->getCurrentOffer();
                            $clonedOfferItem = $this->offerItemCloning->cloneItem($originalOfferItem, $clonedItem, $offer);
                            $this->offerItemManagement->addItemToOffer($offer->getEntityId(), $clonedOfferItem);
                        }
                    }
                }
            }
        }
    }

    private function addItemsToQuote(array $items): void
    {
        foreach ($items as $productId => $productData) {
            try {
                $product = $this->productRepository->getById($productId, false, $this->getCurrentOffer()->getStoreId());

                if (is_numeric($productData)) {
                    $request = $this->objectFactory->create(['qty' => $productData]);
                }
                if (is_array($productData)) {
                    $request = $this->objectFactory->create($productData);
                }

                $item = $this->getMagentoQuote()->addProduct(
                    $product,
                    $request,
                    AbstractType::PROCESS_MODE_FULL
                );

                $item->save();
            } catch (LocalizedException|Exception $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
            }
        }

    }

    /**
     * @throws LocalizedException
     */
    private function updateOfferData(array $data): void
    {
        try {
            if ($this->getRequest()->getPost('update_offer') && isset($data['offer'])) {
                $formData = $data['offer'];
                if (isset($formData['attachments'])) {
                    unset($formData['attachments']);
                }

                if (isset($formData['delete_attachments'])) {
                    unset($formData['delete_attachments']);
                }

                $offer = $this->getCurrentOffer();
                $offer->addData($formData);
            } else {
                $offer = $this->quoteToOfferConverter->convert($this->getMagentoQuote());
            }

            $this->offerManagement->updateOffer($offer);
        } catch (\Exception $e) {
            $this->logger->error('Error saving offer: ' . $e->getMessage(), [
                'exception' => $e,
                'data' => $formData ?? [],
                'offer_id' => $formData['offer_id'] ?? null
            ]);

            throw new LocalizedException(__('Error saving offer %1', $formData['offer_id']));
        }
    }

    /**
     * @throws LocalizedException
     */
    private function processOfferAttachments($data): void
    {
        if (!$this->getRequest()->getPost('update_offer') || !isset($data['offer'])) {
            return;
        }

        try {
            $formData = $data['offer'];
            $attachmentsFiles = [];
            $files = (array)($this->getRequest()->getFiles('offer') ?? []);
            if (!empty($files) && isset($files['attachments'])) {
                $filesAttachments = $files['attachments'];
                $attachmentsInfo = !empty($formData['attachments'])
                    ? json_decode($formData['attachments'], true) ?: []
                    : [];

                foreach ($attachmentsInfo as $index => $item) {
                    if (!empty($filesAttachments[$index])) {
                        $file = $filesAttachments[$index];
                        $file['id'] = $item['id'];
                        $attachmentsFiles['add'][] = $file;
                    }
                }
            }

            if (!empty($formData['delete_attachments'])) {
                $attachmentsFiles['remove'] = json_decode(
                    $formData['delete_attachments'],
                    true
                );
            }

            if (!empty($attachmentsFiles)) {
                $offerId = $this->getCurrentOffer()->getEntityId();
                $this->attachmentManagement->addAttachmentToOffer($offerId, $attachmentsFiles);
                $this->attachmentManagement->removeAttachmentFromOffer($offerId, $attachmentsFiles);
            }

        } catch (\Exception $e) {
            $this->logger->error('Error saving offer attachment data: ' . $e->getMessage(), [
                'exception' => $e,
                'data' => $data ?? [],
                'offer_id' => $data['offer_id'] ?? null
            ]);

            throw new LocalizedException(__('Error saving offer attachment data %1', $data['offer_id']));
        }
    }

    /**
     * @throws LocalizedException
     */
    private function processOfferItemAttachments($data): void
    {
        if (!$this->getRequest()->has('update_item_configuration') || !isset($data['offer_item'])) {
            return;
        }

        try {
            $attachmentsFiles = [];
            $itemFormData = $data['offer_item'];
            $files = (array)($this->getRequest()->getFiles('offer_item') ?? []);
            if (!empty($files) && isset($files['attachments_item'])) {
                $attachmentsInfo = !empty($itemFormData['attachments_item'])
                    ? json_decode($itemFormData['attachments_item'], true) ?: []
                    : [];

                foreach ($attachmentsInfo as $index => $item) {
                    if (!empty($files['attachments_item'][$index])) {
                        $file = $files['attachments_item'][$index];
                        $file['id'] = $item['id'];
                        $attachmentsFiles['add'][] = $file;
                    }
                }
            }

            if (!empty($itemFormData['delete_attachments'])) {
                $attachmentsFiles['remove'] = json_decode(
                    $itemFormData['delete_attachments'],
                    true
                );
            }

            if (!empty($attachmentsFiles) && isset($itemFormData['item_id'])) {
                $oferItemId = $itemFormData['item_id'];
                $this->offerItemAttachmentManagement->addAttachmentToItem((int)$oferItemId, $attachmentsFiles);
                $this->offerItemAttachmentManagement->removeAttachmentFromItem((int)$oferItemId, $attachmentsFiles);
            }
        } catch (\Exception $e) {
            $this->logger->error('Error saving offer attachment data: ' . $e->getMessage(), [
                'exception' => $e,
                'data' => $data ?? []
            ]);

            throw new LocalizedException(__('Error saving offer item attachment data %1', json_encode($data['offer_item'])));
        }
    }

    /**
     * @throws LocalizedException
     */
    private function updateOfferItemData(array $data): void
    {
        try {
            $offer = $this->getCurrentOffer();

            if ($this->getRequest()->has('item') && !$this->getRequest()->getPost('update_items')) {
                $quoteItems = $this->getMagentoQuote()->getAllItems();
                foreach ($quoteItems as $quoteItem) {
                    $item = $this->dataToOfferItemConverter->convertQuoteItemToOfferItem($quoteItem, $offer->getEntityId());
                    $this->offerItemManagement->addItemToOffer($offer->getEntityId(), $item);
                }
            }

            if ($this->getRequest()->has('item') && $this->getRequest()->getPost('update_items')) {
                $items = $this->getRequest()->getPost('item', []);

                foreach ($items as $itemId => $itemInfo) {
                    if (isset($itemInfo['action']) && $itemInfo['action'] == 'remove') {
                        continue;
                    }

                    $quoteItem = $this->getMagentoQuote()->getItemById($itemId);
                    $item = $this->dataToOfferItemConverter->convertQuoteItemToOfferItem($quoteItem, $offer->getEntityId());
                    $this->offerItemManagement->updateItem($item);
                }

                if ($this->getRequest()->getPost('remove_items')) {
                    foreach ($items as $itemId => $item) {
                        if (isset($item['action']) && $item['action'] == 'remove') {
                            $offerItem = $this->offerItemRepository->getByQuoteItemId($itemId);
                            $this->offerItemManagement->removeItem((int)$offerItem->getItemId());
                        }
                    }
                }
            }

            if ($this->getRequest()->has('update_item_configuration') && isset($data['offer_item'])) {
                $oferItemData = $data['offer_item'];
                if (isset($oferItemData['item_id']) && $offerItem = $this->getOfferItemById((int)$oferItemData['item_id'])) {
                    $itemData = $this->dataToOfferItemConverter->convertPostDataToOfferItem($oferItemData);
                    $offerItem->addData($itemData);
                    $this->offerItemManagement->updateItem($offerItem);
                }
            }

        } catch (\Exception $e) {
            $this->logger->error('Error saving offer: ' . $e->getMessage(), [
                'exception' => $e,
                'data' => $data ?? [],
                'offer_id' => $data['offer_id'] ?? null
            ]);

            throw new LocalizedException(__('Error saving offer items %1', $data['offer_id']));
        }
    }

    private function getOfferItemById($offerItemsId): ?OfferItemInterface
    {
        $offer = $this->getCurrentOffer();
        $item = null;
        foreach ($offer->getItems() as $offerItem) {
            if ($offerItem->getItemId() == $offerItemsId) {
                $item = $offerItem;
                break;
            }
        }
        return $item;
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
