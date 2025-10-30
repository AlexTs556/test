<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Service\Cloning;

use Magento\Framework\Exception\LocalizedException;
use OneMoveTwo\Offer\Api\Data\OfferItemInterface;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use OneMoveTwo\Offer\Api\OfferItemAttachmentRepositoryInterface;
use OneMoveTwo\Offer\Api\OfferItemRepositoryInterface;
use Magento\Quote\Api\Data\CartItemInterface;
use Psr\Log\LoggerInterface;

readonly class OfferItemCloning
{
    public function __construct(
        private OfferItemRepositoryInterface           $offerItemRepository,
        private OfferItemAttachmentRepositoryInterface $itemAttachmentRepository,
        private LoggerInterface                        $logger
    ) {
    }

    /**
     * @throws LocalizedException
     */
    public function cloneItem(OfferItemInterface $originalItem, CartItemInterface $quoteItem, OfferInterface $offer): OfferItemInterface
    {
        $clonedItem = clone $originalItem;
        $clonedItem->setId(null);
        $clonedItem->setOfferId((int)$offer->getEntityId());
        $clonedItem->setQuoteItemId((int)$quoteItem->getItemId());
        $clonedItem = $this->offerItemRepository->save($clonedItem);
        $this->cloneOfferItemAttachments($originalItem, $clonedItem);

        return $clonedItem;
    }

    /**
     * @throws LocalizedException
     */
    private function cloneOfferItemAttachments(OfferItemInterface $originalItem, OfferItemInterface $newOfferItem): void
    {
        try {
            // Get all attachments from the parent offer
            $parentAttachments = $originalItem->getAttachments();

            // Clone each attachment
            foreach ($parentAttachments as $parentAttachment) {
                $newAttachment = clone $parentAttachment;
                $newAttachment->setAttachmentId(null);
                $newAttachment->setParentId((int)$newOfferItem->getItemId());

                // Save the new attachment
                $this->itemAttachmentRepository->save($newAttachment);
            }
        } catch (\Exception $e) {
            $this->logger->error('Failed to clone offer item attachments', [
                'original_item_id' => $originalItem->getItemId(),
                'new_item_id' => $newOfferItem->getItemId(),
                'error' => $e->getMessage()
            ]);
            throw new LocalizedException(__('Failed to clone offer item attachments: %1', $e->getMessage()));
        }
    }
}
