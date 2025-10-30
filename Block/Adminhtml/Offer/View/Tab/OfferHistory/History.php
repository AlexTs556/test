<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer\View\Tab\OfferHistory;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use OneMoveTwo\Offer\Service\History\OfferHistoryManagementService;
use OneMoveTwo\Offer\Model\Config\Source\Status;

class History extends Template
{
    /**
     * @var array|null
     */
    private ?array $statusesCache = null;

    public function __construct(
        private readonly Registry $registry,
        private readonly OfferHistoryManagementService $historyManagementService,
        private readonly Status $statusProvider,
        Context $context,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Preparing global layout
     *
     * @return $this
     * @throws LocalizedException
     */
    protected function _prepareLayout(): static
    {
        $button = $this->getLayout()->createBlock(
            \Magento\Backend\Block\Widget\Button::class
        )->setData(
            ['label' => __('Submit Comment'), 'class' => 'action-save action-secondary', 'id' => 'submit-history-button']
        );
        $this->setChild('submit_button', $button);
        return parent::_prepareLayout();
    }

    /**
     * Get offer statuses from configuration
     *
     * @return array
     */
    public function getStatuses(): array
    {
        if ($this->statusesCache === null) {
            $this->statusesCache = $this->statusProvider->getManualStatuses();
        }

        return $this->statusesCache;
    }

    /**
     * Retrieve offer model
     *
     * @return \OneMoveTwo\Offer\Api\Data\OfferInterface
     */
    public function getOffer(): \OneMoveTwo\Offer\Api\Data\OfferInterface
    {
        return $this->registry->registry('current_offer');
    }

    /**
     * Get current offer ID
     *
     * @return int
     */
    public function getOfferId(): int
    {
        return (int)$this->getOffer()->getId();
    }

    /**
     * Get history items for the current offer
     *
     * @return array|\Traversable
     * @throws LocalizedException
     */
    public function getHistoryItems(): array
    {
        return $this->historyManagementService->getOfferHistory($this->getOfferId());
    }

    /**
     * Check allow adding comment
     *
     * @return bool
     */
    public function canAddComment(): bool
    {
        return $this->_authorization->isAllowed('OneMoveTwo_Offer::offer_comment');
    }

    /**
     * Check if status can be changed
     *
     * @return bool
     */
    public function canChangeStatus(): bool
    {
        return $this->_authorization->isAllowed('OneMoveTwo_Offer::offer_status');
    }

    /**
     * Get URL for AJAX request
     *
     * @return string
     */
    public function getSubmitUrl(): string
    {
        return $this->getUrl('offers/offer_view/addComment');
    }

    /**
     * Customer Notification Applicable check method
     *
     * @param \OneMoveTwo\Offer\Api\Data\OfferHistoryInterface|null $history
     * @return bool
     */
    public function isCustomerNotificationNotApplicable(?\OneMoveTwo\Offer\Api\Data\OfferHistoryInterface $history = null): bool
    {
        // Check if a customer notification is applicable based on the offer status
        if ($history && in_array($history->getStatus(), $this->statusProvider->getFinalStatuses())) {
            return true;
        }

        return false;
    }
}
