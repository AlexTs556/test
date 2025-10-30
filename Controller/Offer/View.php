<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Controller\Offer;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\PageFactory;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use OneMoveTwo\Offer\Helper\UrlEncryption;
use Psr\Log\LoggerInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Stdlib\CookieManagerInterface;

/**
 * Controller for viewing offers on the frontend
 */
class View implements HttpGetActionInterface
{
    /**
     * Cookie name for the offer token
     */
    private const string COOKIE_NAME = 'offer_token';

    /**
     * @param PageFactory $resultPageFactory
     * @param ForwardFactory $resultForwardFactory
     * @param OfferRepositoryInterface $offerRepository
     * @param LoggerInterface $logger
     * @param RequestInterface $request
     * @param CookieManagerInterface $cookieManager
     */
    public function __construct(
        private readonly PageFactory $resultPageFactory,
        private readonly ForwardFactory $resultForwardFactory,
        private readonly OfferRepositoryInterface $offerRepository,
        private readonly LoggerInterface $logger,
        private readonly RequestInterface $request,
        private readonly CookieManagerInterface $cookieManager,
        private readonly UrlEncryption $urlEncryption
    ) {

    }

    /**
     * Offer view action
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $offerId = null;
        $hash = $this->request->getParam('hash');

        // Try to get offer ID from encrypted hash parameter
        if ($hash) {
            try {
                $offerId = $this->urlEncryption->decryptOfferId($hash);
            } catch (LocalizedException $e) {
                $this->logger->error('Error decrypting offer hash: ' . $e->getMessage());
                // Continue to check for direct ID parameter
            }
        }

        // Fallback to direct ID parameter for backward compatibility
        if (!$offerId) {
            $offerId = (int)$this->request->getParam('id');
        }

        if (!$offerId) {
            $resultForward = $this->resultForwardFactory->create();
            return $resultForward->forward('noroute');
        }

        try {
            $offer = $this->offerRepository->getById($offerId);

            // Create the page
            $resultPage = $this->resultPageFactory->create();
            $resultPage->getConfig()->getTitle()->set(__('Offer #%1', $offer->getIncrementId() ?? $offerId));

            // Check if the offer token cookie exists
            $hasToken = $this->cookieManager->getCookie(self::COOKIE_NAME) !== null;

            // Set a flag that can be used in the block to determine which template to use
            $resultPage->getLayout()->getBlock('offer.view')
                ->setData('is_private_view', $hasToken);

            // Add breadcrumbs
            if ($resultPage->getLayout()->getBlock('breadcrumbs')) {
                $breadcrumbs = $resultPage->getLayout()->getBlock('breadcrumbs');
                $breadcrumbs->addCrumb(
                    'home',
                    [
                        'label' => __('Home'),
                        'title' => __('Home'),
                        'link' => '/'
                    ]
                );
                $breadcrumbs->addCrumb(
                    'offer',
                    [
                        'label' => __('Offer #%1', $offer->getIncrementId() ?? $offerId),
                        'title' => __('Offer #%1', $offer->getIncrementId() ?? $offerId)
                    ]
                );
            }

            return $resultPage;
        } catch (NoSuchEntityException $e) {
            $this->logger->error('Offer not found: ' . $e->getMessage());
            $resultForward = $this->resultForwardFactory->create();
            return $resultForward->forward('noroute');
        } catch (\Exception $e) {
            $this->logger->critical('Error loading offer: ' . $e->getMessage());
            $resultForward = $this->resultForwardFactory->create();
            return $resultForward->forward('noroute');
        }
    }
}
