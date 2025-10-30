<?php
declare(strict_types=1);

namespace OneMoveTwo\Offer\Controller\Cart;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use OneMoveTwo\Offer\Api\OfferCartManagementInterface;

/**
 * Controller for checking cart status
 */
class Status implements HttpGetActionInterface
{
    /**
     * @param JsonFactory $resultJsonFactory
     * @param OfferCartManagementInterface $offerCartManagement
     */
    public function __construct(
        private readonly JsonFactory $resultJsonFactory,
        private readonly OfferCartManagementInterface $offerCartManagement
    ) {
    }

    /**
     * Execute action to check cart status
     */
    public function execute()
    {
        $resultJson = $this->resultJsonFactory->create();

        try {
            $hasItems = $this->offerCartManagement->hasItemsInCart();

            return $resultJson->setData([
                'success' => true,
                'hasItems' => $hasItems
            ]);
        } catch (\Exception $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
}
