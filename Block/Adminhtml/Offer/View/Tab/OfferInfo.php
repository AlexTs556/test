<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer\View\Tab;

use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Backend\Block\Template;
use Magento\Framework\Exception\LocalizedException;
use Magento\Backend\Model\Auth\Session as AuthSession;
use Magento\Framework\Registry;
use Magento\Backend\Block\Template\Context;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use Magento\Quote\Api\Data\CartInterface;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use OneMoveTwo\Offer\Model\Config\Source\Status;

class OfferInfo extends Template implements TabInterface
{

    public function __construct(
        private readonly Registry $registry,
        private readonly AuthSession $authSession,
        private readonly OfferRepositoryInterface $offerRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        Context $context,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getTabLabel(): \Magento\Framework\Phrase|string
    {
        return __('Offer Information');
    }
    /**
     * Get Tab title
     */
    public function getTabTitle(): \Magento\Framework\Phrase|string
    {
        return __('Offer Information');
    }

    /**
     * Check if tab can be shown
     */
    public function canShowTab(): true
    {
        return true;
    }

    /**
     * Check if tab is hidden
     */
    public function isHidden(): false
    {
        return false;
    }

    /**
     * @throws LocalizedException
     */
    private function getQuote(): CartInterface
    {
        if ($this->registry->registry('current_quote')) {
            return $this->registry->registry('current_quote');
        }

        throw new LocalizedException(__('We can\'t get the quote instance right now.'));
    }

    /**
     * @throws LocalizedException
     */
    public function getOffer(): OfferInterface
    {
        if ($this->registry->registry('current_offer')) {
            return $this->registry->registry('current_offer');
        }

        throw new LocalizedException(__('We can\'t get the offer instance right now.'));
    }

    public function getCustomerName(): string
    {
        if ($this->getQuote()->getCustomerIsGuest()) {
            $customerName = 'Customer Is Guest';
        } else {
            $customerName = $this->getQuote()->getCustomer()->getFirstname() . ' ' . $this->getQuote()->getCustomer()->getLastname();
        }
        return $customerName;
    }

    public function getCurrentAdminName()
    {
        $admin = $this->authSession->getUser();

        return $admin->getUserName();
    }

    public function getLoadBlockUrl(int $offerId): string
    {
        return $this->getUrl('offers/offer_view/loadBlock', ['entity_id' => $offerId]);
    }

    public function getOfferAttachments(): array
    {
        $attachments = $this->getOffer()->getAttachments();

        return array_map(function ($attachment) {
            return $attachment->getData();
        }, $attachments);
    }

    public function isEditable(): bool
    {
        return $this->getOffer()->getStatus() === Status::STATUS_DRAFT;
    }

    /**
     * Get all versions of the current offer
     *
     * @return array
     * @throws LocalizedException
     */
    public function getAllVersions(): array
    {
        try {
            $currentOffer = $this->getOffer();
            $offerNumber = $currentOffer->getOfferNumber();

            // Create search criteria to find all offers with the same offer number
            $searchCriteria = $this->searchCriteriaBuilder
                ->addFilter(OfferInterface::OFFER_NUMBER, $offerNumber)
                ->create();

            // Get all offers with the same offer number
            $searchResults = $this->offerRepository->getList($searchCriteria);
            $offers = $searchResults->getItems();

            // Sort offers by version
            usort($offers, function ($a, $b) {
                return (int)$a->getVersion() <=> (int)$b->getVersion();
            });

            return $offers;
        } catch (\Exception $e) {
            throw new LocalizedException(__('Failed to get offer versions: %1', $e->getMessage()));
        }
    }

    /**
     * Get URL for selecting a specific version of the offer
     *
     * @param int $entityId
     * @return string
     */
    public function getSelectVersionUrl(int $entityId): string
    {
        return $this->getUrl('offers/offer/view', ['entity_id' => $entityId]);
    }
}
