<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Service;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use OneMoveTwo\Offer\Api\OfferManagementInterface;
use OneMoveTwo\Offer\Service\History\OfferHistoryManagementService;
use OneMoveTwo\Offer\Service\Validation\OfferValidator;

readonly class OfferManagementService implements OfferManagementInterface
{
    public function __construct(
        private OfferRepositoryInterface     $offerRepository,
        private OfferHistoryManagementService $historyManager,
        private OfferValidator               $offerValidator,
        private ScopeConfigInterface         $scopeConfig,
        private StoreManagerInterface        $storeManager,
        private OfferVersionManager          $offerVersionManager
    ) {
    }

    public function createOffer(
        OfferInterface $offer
    ): OfferInterface {
        // Validate offer data
        $this->offerValidator->validate($offer);

        // Generate offer number if not provided or auto-generate is requested
        if (!$offer->getOfferNumber() || $offer->getData('auto_generate_number')) {
            $offer->setOfferNumber($this->generateOfferNumber());
        }

        // Save offer
        $savedOffer = $this->offerRepository->save($offer);

        // Add to history
        $this->historyManager->addRecord(
            $savedOffer->getEntityId(),
            'created',
            'Offer created'
        );

        return $savedOffer;
    }

    public function updateOffer(
        OfferInterface $offer
    ): OfferInterface {
        // Validate offer data
        $this->offerValidator->validate($offer);

        // Check if an auto-generate number is requested
        if ($offer->getData('auto_generate_number')) {
            // Generate a new offer number using the template
            $offer->setOfferNumber($this->generateOfferNumber());
        }

        // Update offer
        $savedOffer = $this->offerRepository->save($offer);

        // Add to history
        $this->historyManager->addRecord(
            $savedOffer->getEntityId(),
            'updated',
            'Offer updated'
        );

        return $savedOffer;
    }

    //Todo:: Use this method when changing status during comment addition, and when changing status
    public function changeOfferStatus(int $offerId, string $status, ?string $comment = null): OfferInterface
    {
        // Get offer
        $offer = $this->offerRepository->getById($offerId);

        // Validate status transition
        //TODO:: Проверка можно ли поменять статус (нельзя изменить статус если офер уже обработан, или письмо отправлено)
        // $this->offerValidator->validateStatusChange($offer->getStatus(), $status);

        // Update status
        $oldStatus = $offer->getStatus();
        $offer->setStatus($status);
        $savedOffer = $this->offerRepository->save($offer);

        // Add to history
        $this->historyManager->addRecord(
            $offerId,
            $status,
            $comment ?: sprintf('Status changed from %s to %s', $oldStatus, $status)
        );

        return $savedOffer;
    }

    /**
     * @param int $parentOfferId
     * @return OfferInterface
     * @throws LocalizedException
     */
    public function createNewOfferVersion(int $parentOfferId): OfferInterface
    {
        $savedOffer = $this->offerVersionManager->createNewVersion($parentOfferId);

        // Add to history
        $this->historyManager->addRecord(
            $savedOffer->getEntityId(),
            'version_created',
            sprintf('New version created from offer %s', $parentOfferId)
        );

        return $savedOffer;
    }

    // Private helper methods
    private function generateOfferNumber(): string
    {
        // Check if auto-generate is enabled
        $autoGenerate = $this->scopeConfig->getValue('offers_general/general/auto_generate_number');
        if (!$autoGenerate) {
            // Fallback to the old method if auto-generate is disabled
            return 'OF' . date('Y') . str_pad((string)rand(1, 99999), 5, '0', STR_PAD_LEFT);
        }

        // Get the template from configuration
        $template = $this->scopeConfig->getValue('offers_general/general/offer_number_template');
        if (empty($template)) {
            $template = 'OF-{store}-{datetime}'; // Default template
        }

        // Get current store ID
        $storeId = $this->storeManager->getStore()->getId();

        // Generate datetime with milliseconds
        $datetime = date('YmdHis') . substr(microtime(), 2, 3); // Format: YYYYMMDDHHMMSSmmm

        // Replace placeholders
        return str_replace(
            ['{store}', '{datetime}'],
            [$storeId, $datetime],
            $template
        );
    }

    private function generateVersionNumber(string $baseNumber): string
    {
        return $baseNumber . '-V' . time();
    }
}
