<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Controller\Adminhtml\Offer;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use OneMoveTwo\Offer\Service\OfferManagementService;
use Psr\Log\LoggerInterface;

/**
 * Controller for creating a new version of an offer
 */
class NewVersion extends Action implements HttpGetActionInterface
{
    /**
     * Authorization level of a basic admin session
     */
    const string ADMIN_RESOURCE = 'OneMoveTwo_Offer::offer_edit';

    /**
     * @param Context $context
     * @param OfferRepositoryInterface $offerRepository
     * @param OfferManagementService $offerManagementService
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        private readonly OfferRepositoryInterface $offerRepository,
        private readonly OfferManagementService $offerManagementService,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    /**
     * Create a new version of an offer
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $offerId = (int)$this->getRequest()->getParam('id');

        if (!$offerId) {
            $this->messageManager->addErrorMessage(__('We can\'t find an offer to create a new version.'));
            return $resultRedirect->setPath('*/*/');
        }

        try {
            // Check if the offer exists
            $offer = $this->offerRepository->getById($offerId);

            // Create a new version of the offer
            $newOffer = $this->offerManagementService->createNewOfferVersion($offerId);

            // Add a success message
            $this->messageManager->addSuccessMessage(
                __('You created a new version of the offer %1.', $offer->getOfferNumber())
            );

            // Redirect to the new offer edit page
            return $resultRedirect->setPath(
                '*/*/view',
                ['entity_id' => $newOffer->getEntityId()]
            );
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('This offer no longer exists.'));
            return $resultRedirect->setPath('*/*/');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->logger->critical('Error creating new offer version', ['exception' => $e]);
            $this->messageManager->addErrorMessage(
                __('Something went wrong while creating a new version. Please review the error log.')
            );
        }

        // If we get here, there was an error, so redirect back to the original offer
        return $resultRedirect->setPath(
            '*/*/view',
            ['entity_id' => $offerId]
        );
    }
}
