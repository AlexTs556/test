<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Controller\Offer;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use OneMoveTwo\Offer\Helper\UrlEncryption;
use Psr\Log\LoggerInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;

/**
 * Controller for viewing private offers on the frontend
 */
class PrivateView implements HttpGetActionInterface
{
    /**
     * Cookie name for the offer token
     */
    private const string COOKIE_NAME = 'offer_token';

    /**
     * Cookie lifetime in seconds (30 days)
     */
    private const int COOKIE_LIFETIME = 2592000;

    /**
     * @param RedirectFactory $resultRedirectFactory
     * @param OfferRepositoryInterface $offerRepository
     * @param CookieManagerInterface $cookieManager
     * @param CookieMetadataFactory $cookieMetadataFactory
     * @param LoggerInterface $logger
     * @param RequestInterface $request
     * @param DateTime $dateTime
     */
    public function __construct(
        private readonly RedirectFactory $resultRedirectFactory,
        private readonly OfferRepositoryInterface $offerRepository,
        private readonly CookieManagerInterface $cookieManager,
        private readonly CookieMetadataFactory $cookieMetadataFactory,
        private readonly LoggerInterface $logger,
        private readonly RequestInterface $request,
        private readonly DateTime $dateTime,
        private readonly UrlEncryption $urlEncryption
    ) {
    }

    /**
     * Private offer view action
     * Sets a cookie with a unique token and redirects to the public view
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $offerId = null;
        $hash = $this->request->getParam('hash');

        // Try to get offer ID from an encrypted hash parameter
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
            $resultRedirect = $this->resultRedirectFactory->create();
            return $resultRedirect->setPath('*/*/noroute');
        }

        try {
            // Verify the offer exists
            $offer = $this->offerRepository->getById($offerId);

            // Generate a unique token
            $token = $this->generateUniqueToken();

            // Set the cookie
            $this->setOfferTokenCookie($token);

            // Encrypt the offer ID for the redirect
            $encryptedId = $this->urlEncryption->encryptOfferId($offerId);

            // Redirect to the public view with encrypted hash
            $resultRedirect = $this->resultRedirectFactory->create();
            return $resultRedirect->setPath('offer/offer/view', ['hash' => $encryptedId]);

        } catch (NoSuchEntityException $e) {
            $this->logger->error('Offer not found: ' . $e->getMessage());
            $resultRedirect = $this->resultRedirectFactory->create();
            return $resultRedirect->setPath('*/*/noroute');
        } catch (\Exception $e) {
            $this->logger->critical('Error loading offer: ' . $e->getMessage());
            $resultRedirect = $this->resultRedirectFactory->create();
            return $resultRedirect->setPath('*/*/noroute');
        }
    }

    /**
     * Generate a unique token
     *
     * @return string
     */
    private function generateUniqueToken(): string
    {
        return hash('sha256', uniqid('offer_', true) . $this->dateTime->timestamp());
    }

    /**
     * Set the offer token cookie
     *
     * @param string $token
     * @return void
     */
    private function setOfferTokenCookie(string $token): void
    {
        $metadata = $this->cookieMetadataFactory->createPublicCookieMetadata()
            ->setDuration(self::COOKIE_LIFETIME)
            ->setPath('/')
            ->setHttpOnly(false);

        $this->cookieManager->setPublicCookie(
            self::COOKIE_NAME,
            $token,
            $metadata
        );
    }
}
