<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Controller\Adminhtml\Offer;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use OneMoveTwo\Offer\Api\OfferManagementInterface;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use OneMoveTwo\Offer\Service\Email\OfferEmailSender;
use Psr\Log\LoggerInterface;

/**
 * Controller for sending offer to customer
 */
class Send extends Action
{
    /**
     * Authorization level of a basic admin session
     */
    public const string ADMIN_RESOURCE = 'OneMoveTwo_Offer::email';

    /**
     * @param Context $context
     * @param OfferRepositoryInterface $offerRepository
     * @param OfferManagementInterface $offerManagement
     * @param OfferEmailSender $offerEmailSender
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        private readonly OfferRepositoryInterface $offerRepository,
        private readonly OfferManagementInterface $offerManagement,
        private readonly OfferEmailSender $offerEmailSender,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    /**
     * Send offer to customer
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $offerId = $this->getOfferId();

        if (!$offerId) {
            $this->messageManager->addErrorMessage(__('Offer ID is not specified.'));
            return $resultRedirect->setPath('offers/*/');
        }

        try {
            $offer = $this->loadOffer($offerId);
            $this->sendOfferEmail($offer);
            $this->updateOfferStatus($offerId);

            $this->messageManager->addSuccessMessage(
                __('The offer has been successfully sent to %1.', $offer->getCustomerEmail())
            );
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('The offer does not exist.'));
            return $resultRedirect->setPath('offers/*/');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->logError($e, $offerId);
            $this->messageManager->addErrorMessage(
                __('An error occurred while sending the offer. Please try again later.')
            );
        }

        return $resultRedirect->setPath('offers/offer/view', ['entity_id' => $offerId]);
    }

    /**
     * Get offer ID from request
     *
     * @return int
     */
    private function getOfferId(): int
    {
        return (int)$this->getRequest()->getParam('entity_id');
    }

    /**
     * Load offer by ID
     *
     * @param int $offerId
     * @return OfferInterface
     * @throws NoSuchEntityException
     */
    private function loadOffer(int $offerId): OfferInterface
    {
        return $this->offerRepository->getById($offerId);
    }

    /**
     * Send offer email to customer
     *
     * @param OfferInterface $offer
     * @return void
     * @throws LocalizedException
     */
    private function sendOfferEmail(OfferInterface $offer): void
    {
        $emailSent = $this->offerEmailSender->sendOfferEmail($offer);

        if (!$emailSent) {
            throw new LocalizedException(__('Failed to send offer email.'));
        }
    }

    /**
     * Update offer status to sent
     *
     * @param int $offerId
     * @return void
     * @throws LocalizedException
     */
    private function updateOfferStatus(int $offerId): void
    {
        $this->offerManagement->changeOfferStatus(
            $offerId,
            'sent',
            (string)__('Offer has been sent to the customer via email.')
        );
    }

    /**
     * Log error with context
     *
     * @param \Exception $exception
     * @param int $offerId
     * @return void
     */
    private function logError(\Exception $exception, int $offerId): void
    {
        $this->logger->critical('Error sending offer email: ' . $exception->getMessage(), [
            'entity_id' => $offerId,
            'exception' => $exception
        ]);
    }
}
