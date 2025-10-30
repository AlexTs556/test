<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Controller\Offer\Chat;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use OneMoveTwo\Offer\Model\OfferRepository;
use Psr\Log\LoggerInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use OneMoveTwo\Offer\Service\History\OfferHistoryManagementService;

class Send implements HttpPostActionInterface
{
    /**
     * @param Validator $formKeyValidator
     * @param RequestInterface $request
     * @param JsonFactory $resultJsonFactory
     * @param OfferHistoryManagementService $historyManagementService
     * @param OfferRepository $offerRepository
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly  Validator        $formKeyValidator,
        private readonly RequestInterface $request,
        private readonly JsonFactory      $resultJsonFactory,
        private readonly OfferHistoryManagementService $historyManagementService,
        private readonly OfferRepository  $offerRepository,
        private readonly LoggerInterface  $logger
    ) {

    }


    public function execute()
    {
        $result = $this->resultJsonFactory->create();

        if (!$this->formKeyValidator->validate($this->request)) {
            $result->setData([
                'success' => false,
                'message' => __('An error occurred while sending the message')
            ]);
        }

        try {
            $offerId = (int) $this->request->getParam('offer_id');
            $message = trim($this->request->getParam('message', ''));

            if (!$offerId || empty($message)) {
                throw new LocalizedException(__('Invalid offer ID or empty message.'));
            }

            $offer = $this->offerRepository->getById($offerId);
            $offer->setStatus('customer_question');
            $this->offerRepository->save($offer);

            $this->historyManagementService->addRecord(
                $offerId,
                'customer_question',
                $message
            );

            $result->setData([
                'success' => true,
                'message' => __('Message sent successfully')
            ]);

        } catch (LocalizedException $e) {
            $result->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Error sending chat message: ' . $e->getMessage());
            $result->setData([
                'success' => false,
                'message' => __('An error occurred while sending the message')
            ]);
        }

        return $result;
    }
}
