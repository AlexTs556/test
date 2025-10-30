<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Offer;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Pricing\Helper\Data as PricingHelper;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use OneMoveTwo\Offer\Api\Data\OfferItemInterface;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use Psr\Log\LoggerInterface;
use OneMoveTwo\Offer\Model\Admin\OfferCreator;
use Magento\User\Model\User;
use Magento\Backend\Model\UrlInterface;
use Magento\Framework\Serialize\SerializerInterface;
use OneMoveTwo\Offer\Helper\UrlEncryption;

/**
 * Offer view block
 */
class View extends Template
{
    /**
     * Path to private template
     */
    private const string PRIVATE_TEMPLATE = 'OneMoveTwo_Offer::offer/view.phtml';

    /**
     * Path to public template
     */
    private const string PUBLIC_TEMPLATE = 'OneMoveTwo_Offer::offer/view_public.phtml';

    /**
     * @var OfferInterface|null
     */
    private ?OfferInterface $offer = null;

    private ?int $offerId = null;

    /**
     * @param OfferRepositoryInterface $offerRepository
     * @param PricingHelper $pricingHelper
     * @param SerializerInterface $serializer
     * @param LoggerInterface $logger
     * @param UrlEncryption $urlEncryption
     * @param OfferCreator $offerCreator
     * @param Context $context
     * @param array $data
     */
    public function __construct(
        private readonly OfferRepositoryInterface $offerRepository,
        private readonly PricingHelper $pricingHelper,
        protected readonly SerializerInterface $serializer,
        protected readonly LoggerInterface $logger,
        private readonly UrlEncryption $urlEncryption,
        private readonly OfferCreator $offerCreator,
        Context $context,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * @throws NoSuchEntityException
     */
    public function getOfferId(): int
    {
        if ($this->offerId === null) {
            $hash = $this->getRequest()->getParam('hash');

            // Try to get offer ID from an encrypted hash parameter
            try {
                if (!$hash) {
                    throw new NoSuchEntityException(__('Invalid offer.'));
                }

                $this->offerId = $this->urlEncryption->decryptOfferId($hash);
            } catch (LocalizedException $e) {
                $this->logger->error('Error decrypting offer hash: ' . $e->getMessage());
                throw new NoSuchEntityException(__('Invalid offer.'));
            }

            if (!$this->offerId) {
                throw new NoSuchEntityException(__('Invalid offer.'));
            }
        }

        return $this->offerId;
    }

    /**
     * Get the current offer
     *
     * @return OfferInterface|null
     */
    public function getOffer(): ?OfferInterface
    {
        if ($this->offer === null) {
            try {
                $offerId = $this->getOfferId();

                $this->offer = $this->offerRepository->getById($offerId);

            } catch (NoSuchEntityException $e) {
                $this->logger->error('Offer not found: ' . $e->getMessage());
            } catch (\Exception $e) {
                $this->logger->critical('Error loading offer: ' . $e->getMessage());
            }
        }

        return $this->offer;
    }

    /**
     * Get offer items
     *
     * @return OfferItemInterface[]
     */
    public function getOfferItems(): array
    {
        $offer = $this->getOffer();
        if ($offer) {
            try {
                return $offer->getItems() ?? [];
            } catch (\Exception $e) {
                $this->logger->error('Error getting offer items: ' . $e->getMessage());
            }
        }

        return [];
    }

    /**
     * Format price
     *
     * @param float|null $price
     * @return string
     */
    public function formatPrice(?float $price): string
    {
        if ($price === null) {
            return '';
        }

        return $this->pricingHelper->currency($price, true, false);
    }

    /**
     * Get offer valid until date
     *
     * @return string
     */
    public function getValidUntilDate(): string //Todo
    {
       /* $offer = $this->getOffer();
        if ($offer && $offer->getValidUntil()) {
            return $this->formatDate($offer->getValidUntil());
        }*/

        // Default fallback date if not available
        return $this->formatDate(date('Y-m-d', strtotime('+30 days')));
    }



    /**
     * Get shipping amount
     *
     * @return float
     */
    public function getShippingAmount(): float
    {
        $offer = $this->getOffer();
        if ($offer && $offer->getShippingPrice()) {
            return (float)$offer->getShippingPrice();
        }

        return 0.0;
    }

    public function getManager(): User
    {
        $offer = $this->getOffer();
        return $this->offerCreator->getManager($offer);
    }

    /**
     * Get seller name
     *
     */
    public function getSellerName(): \Magento\Framework\Phrase | string
    {
        $manager = $this->getManager();
        if ($manager->getUserId()) {
            return $manager->getFirstName() . ' ' . $manager->getLastName();
        }

        return __('Support Team');
    }

    /**
     * Check if this is a private view
     *
     * @return bool
     */
    public function isPrivateView(): bool
    {
        return (bool)$this->getData('is_private_view');
    }

    /**
     * Get template based on view type
     *
     * @return string
     */
    public function getTemplate()
    {
        // Otherwise, determine template based on view type
        return $this->isPrivateView() ? self::PRIVATE_TEMPLATE : self::PUBLIC_TEMPLATE;
    }

    public function getSellerFoto(): string //Todo:: change
    {
        if ($this->getManager()->getProfilePhoto()) {
            $photo = $this->getManager()->getProfilePhoto();
        } else {
            $photo = 'images/support-avatar.jpg'; //Todo:: add palseholder
        }

        return $this->_urlBuilder->getBaseUrl(['_type' => UrlInterface::URL_TYPE_MEDIA]) . $photo;
    }

    /**
     * Get support avatar URL
     *
     * @return string
     */
    public function getSupportAvatar(): string //Todo:: change
    {
        $offer = $this->getOffer();
        if ($offer && $offer->getSupportAvatar()) {
            return $offer->getSupportAvatar();
        }

        return $this->getViewFileUrl('images/support-avatar.jpg');
    }
}
