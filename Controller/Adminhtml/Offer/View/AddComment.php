<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Controller\Adminhtml\Offer\View;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\Controller\Result\JsonFactory;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use OneMoveTwo\Offer\Service\History\OfferHistoryManagementService;

class AddComment extends Action implements HttpGetActionInterface
{
    /**
     * Authorization level of a basic admin session
     */
    const string ADMIN_RESOURCE = 'OneMoveTwo_Offer::offer_comment';

    /**
     * Registry key for current offer
     */
    private const string CURRENT_OFFER_REGISTRY_KEY = 'current_offer';

    public function __construct(
        Context $context,
        private readonly Registry $coreRegistry,
        private readonly PageFactory $resultPageFactory,
        private readonly JsonFactory $resultJsonFactory,
        private readonly OfferRepositoryInterface $offerRepository,
        private readonly OfferHistoryManagementService $historyManagementService
    ) {
        parent::__construct($context);
    }

    /**
     * Check if admin has permissions to visit related pages
     *
     * @return bool
     */
    protected function _isAllowed()
    {
        return $this->_authorization->isAllowed(self::ADMIN_RESOURCE);
    }

    /**
     * Add comment to offer
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $resultJson = $this->resultJsonFactory->create();

        try {
            // Get request parameters
            $offerId = (int)$this->getRequest()->getParam('offer_id');
            if (!$offerId) {
                throw new LocalizedException(__('Offer ID is required.'));
            }

            $comment = trim($this->getRequest()->getParam('comment', ''));
            $status = $this->getRequest()->getParam('status');
            $flags = $this->getRequest()->getParam('flags', []);

            // Validate that either status changed or comment provided
            if (empty($comment) && empty($status)) {
                throw new LocalizedException(__('A status change or comment text is required to submit a comment.'));
            }

            // Get current offer
            $offer = $this->offerRepository->getById($offerId);

            // Check if status is changing
            $isStatusChanged = !empty($status) && $status !== $offer->getStatus();

            // If status is not changing, use current status
            if (!$isStatusChanged) {
                $status = $offer->getStatus();
            }

            // Process flags
            $isCustomerNotified = !empty($flags['is_customer_notified']);
            $visibleOnStorefront = !empty($flags['is_visible_on_front']);

            // Save history record
            $savedHistoryRecord = $this->historyManagementService->addRecord(
                $offerId,
                $status,
                $comment,
                $isCustomerNotified,
                $visibleOnStorefront
            );

            // If status changed, update offer status
            if ($isStatusChanged) {
                $offer->setStatus($status);
                $this->offerRepository->save($offer);
            }

            // Register offer for block rendering
            $this->coreRegistry->register(self::CURRENT_OFFER_REGISTRY_KEY, $offer, true);

            // Generate updated HTML
            $resultPage = $this->resultPageFactory->create();
            $resultPage->addHandle('offers_offer_view');
            $historyBlock = $resultPage->getLayout()->getBlock('offer_history');

            if (!$historyBlock) {
                $historyBlock = $resultPage->getLayout()->createBlock(
                    \OneMoveTwo\Offer\Block\Adminhtml\Offer\View\Tab\OfferHistory\History::class,
                    'offer_history'
                );
            }

            $html = $historyBlock->toHtml();

            // Return success response
            return $resultJson->setData([
                'success' => true,
                'message' => __('Comment added successfully.'),
                'html' => $html
            ]);

        } catch (NoSuchEntityException $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => __('This offer no longer exists.')
            ]);
        } catch (LocalizedException $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        } catch (\Exception $e) {
            // Log the exception
            $this->_objectManager->get(\Psr\Log\LoggerInterface::class)->critical($e);

            return $resultJson->setData([
                'success' => false,
                'message' => __('An error occurred while saving the comment. Please try again later.')
            ]);
        }
    }
}
