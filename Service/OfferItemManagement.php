<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Service;

use OneMoveTwo\Offer\Api\OfferItemManagementInterface;
use OneMoveTwo\Offer\Api\OfferItemRepositoryInterface;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use OneMoveTwo\Offer\Api\Data\OfferItemInterface;
use OneMoveTwo\Offer\Api\Data\OfferItemInterfaceFactory;
use OneMoveTwo\Offer\Service\Validation\OfferItemValidator;
use OneMoveTwo\Offer\Service\History\OfferHistoryManagementService;
use Magento\Framework\Exception\LocalizedException;

readonly class OfferItemManagement implements OfferItemManagementInterface
{
    public function __construct(
        private OfferItemRepositoryInterface $offerItemRepository,
        private OfferRepositoryInterface     $offerRepository,
        private OfferItemInterfaceFactory    $itemFactory,
        private OfferItemValidator           $itemValidator,
        private OfferHistoryManagementService          $historyManager,
    ) {
    }

    public function addItemToOffer(int $offerId, OfferItemInterface $item): OfferItemInterface
    {
        // Validate offer exists and is editable
        $offer = $this->offerRepository->getById($offerId);
        $this->validateOfferIsEditable($offer);

        // Set offer ID and validate item
        $item->setOfferId($offerId);
        $this->itemValidator->validate($item);

        // Save item
        $savedItem = $this->offerItemRepository->save($item);

        // Add to history
        $this->historyManager->addRecord(
            $offerId,
            'item_added',
            sprintf('Item "%s" (SKU: %s) added to offer', $item->getName(), $item->getSku())
        );

        return $savedItem;
    }

    public function updateItem(OfferItemInterface $item): OfferItemInterface
    {
        $this->itemValidator->validate($item);

        // Save item
        $savedItem = $this->offerItemRepository->save($item);

        // Add to history
        $this->historyManager->addRecord(
            $savedItem->getOfferId(),
            'item_updated',
            sprintf('Item "%s" (SKU: %s) updated', $item->getItemId(), $item->getSku())
        );

        return $savedItem;
    }

    public function removeItem(int $itemId): bool
    {
        $item = $this->offerItemRepository->getById($itemId);
        $offerId = $item->getOfferId();

        // Validate offer is editable
        $offer = $this->offerRepository->getById($offerId);
        $this->validateOfferIsEditable($offer);

        // Remove item
        $result = $this->offerItemRepository->deleteById($itemId);

        if ($result) {
            // Recalculate offer totals
           // $this->offerManagement->calculateTotals($offerId);

            // Add to history
            $this->historyManager->addRecord(
                $offerId,
                'item_removed',
                sprintf('Item "%s" (SKU: %s) removed from offer', $item->getName(), $item->getSku())
            );
        }

        return $result;
    }

    public function duplicateItem(int $itemId): OfferItemInterface
    {
        $originalItem = $this->offerItemRepository->getById($itemId);

        // Create new item with same data
        $newItem = $this->itemFactory->create();
        $newItem->setData($originalItem->getData());
        $newItem->setItemId(null); // Reset ID for new item
        $newItem->setName($originalItem->getName() . ' (Copy)');

        return $this->addItemToOffer($originalItem->getOfferId(), $newItem);
    }

    public function copyItemToOffer(int $itemId, int $targetOfferId): OfferItemInterface
    {
        $originalItem = $this->offerItemRepository->getById($itemId);

        // Create new item for target offer
        $newItem = $this->itemFactory->create();
        $newItem->setData($originalItem->getData());
        $newItem->setItemId(null); // Reset ID for new item

        return $this->addItemToOffer($targetOfferId, $newItem);
    }

    public function getItemWithFullData(int $itemId): OfferItemInterface
    {
        return $this->offerItemRepository->getById($itemId);
    }

    /**
     * @throws LocalizedException
     */
    private function validateOfferIsEditable($offer): void
    {
        if (in_array($offer->getStatus(), ['completed', 'cancelled', 'expired'])) {
            throw new LocalizedException(__('Cannot modify items in offer with status: %1', $offer->getStatus()));
        }
    }
}
