<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Controller\Cart;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use OneMoveTwo\Offer\Api\OfferCartManagementInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Psr\Log\LoggerInterface;

/**
 * Controller for applying offer to cart
 */
class ApplyOffer implements HttpPostActionInterface
{
    /**
     * @param JsonFactory $resultJsonFactory
     * @param RequestInterface $request
     * @param OfferCartManagementInterface $offerCartManagement
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly JsonFactory $resultJsonFactory,
        private readonly RequestInterface $request,
        private readonly OfferCartManagementInterface $offerCartManagement,
        private readonly Validator $formKeyValidator,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Execute action to apply offer to cart
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $resultJson = $this->resultJsonFactory->create();

        if (!$this->formKeyValidator->validate($this->request)) {
            return $resultJson->setData([
                'success' => false,
                'message' => __('An error occurred while applying the offer')
            ]);
        }

        try {
            $offerId = (int)$this->request->getParam('offer_id');
            $mode = $this->request->getParam('mode', OfferCartManagementInterface::MODE_MERGE);

            if (!$offerId) {
                throw new LocalizedException(__('Offer ID is required'));
            }

            $result = $this->offerCartManagement->applyOfferToCart($offerId, $mode);

            return $resultJson->setData($result);
        } catch (NoSuchEntityException $e) {
            $this->logger->error('Offer not found: ' . $e->getMessage());
            return $resultJson->setData([
                'success' => false,
                'message' => __('Offer not found')
            ]);
        } catch (LocalizedException $e) {
            $this->logger->error('Error applying offer: ' . $e->getMessage());
            return $resultJson->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        } catch (\Exception $e) {
            $this->logger->critical('Unexpected error applying offer: ' . $e->getMessage());
            return $resultJson->setData([
                'success' => false,
                'message' => __('An error occurred while applying the offer')
            ]);
        }
    }
}
