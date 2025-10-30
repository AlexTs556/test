<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Service;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use OneMoveTwo\Offer\Api\Data\OfferInterfaceFactory;
use OneMoveTwo\Offer\Api\OfferAttachmentRepositoryInterface;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use OneMoveTwo\Offer\Service\Cloning\OfferItemCloning;
use OneMoveTwo\Offer\Service\Cloning\QuoteItemCloning;
use Psr\Log\LoggerInterface;
use OneMoveTwo\Offer\Api\OfferItemManagementInterface;

/**
 * Service for creating new versions of offers
 */
class OfferVersionManager
{

    private array $quoteItemMapping = [];

    /**
     * @param CartRepositoryInterface $quoteRepository
     * @param OfferRepositoryInterface $offerRepository
     * @param OfferAttachmentRepositoryInterface $attachmentRepository
     * @param OfferInterfaceFactory $offerFactory
     * @param QuoteItemCloning $quoteItemCloning
     * @param OfferItemCloning $offerItemCloning
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @param OfferItemManagementInterface $offerItemManagement
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly CartRepositoryInterface $quoteRepository,
        private readonly OfferRepositoryInterface $offerRepository,
        private readonly OfferAttachmentRepositoryInterface $attachmentRepository,
        private readonly OfferInterfaceFactory $offerFactory,
        private readonly QuoteItemCloning $quoteItemCloning,
        private readonly OfferItemCloning $offerItemCloning,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly OfferItemManagementInterface $offerItemManagement,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Create a new version of an offer
     *
     * @param int $offerId ID of the offer to create a new version from
     * @return OfferInterface The newly created offer
     * @throws LocalizedException
     */
    public function createNewVersion(int $offerId): OfferInterface
    {
        try {
            // Get the parent offer
            $parentOffer = $this->offerRepository->getById($offerId);

            // Create a new quote based on the parent offer's quote
            $newQuote = $this->cloneQuote((int)$parentOffer->getQuoteId());

            // Create a new offer based on the parent offer
            $newOffer = $this->createNewOffer($parentOffer, $newQuote);

            // Clone offer items
            $this->cloneOfferItems($parentOffer, $newOffer);

            // Clone offer attachments
            $this->cloneOfferAttachments($parentOffer, $newOffer);

            return $newOffer;
        } catch (\Exception $e) {
            $this->logger->error('Failed to create new offer version', [
                'parent_offer_id' => $offerId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new LocalizedException(__('Failed to create new offer version: %1', $e->getMessage()));
        }
    }

    /**
     * Clone a quote with all its items and data
     *
     * @param int $quoteId ID of the quote to clone
     * @return CartInterface The newly created quote
     * @throws LocalizedException
     */
    private function cloneQuote(int $quoteId): CartInterface
    {
        try {
            // Get the original quote
            $originalQuote = $this->quoteRepository->get($quoteId);

            // Create a new quote
            /** @var Quote $newQuote */
            $newQuote = clone $originalQuote;
            $newQuote->setId(null);
            $newQuote->setIsActive(true);
            $newQuote->setItems([]);
            $newQuote->setTotalsCollectedFlag(false);

            // Explicitly copy billing and shipping addresses
            if ($originalQuote->getBillingAddress()) {
                $billingAddress = clone $originalQuote->getBillingAddress();
                $billingAddress->setId(null);
                $newQuote->setBillingAddress($billingAddress);
            }

            if ($originalQuote->getShippingAddress()) {
                $shippingAddress = clone $originalQuote->getShippingAddress();
                $shippingAddress->setId(null);

                // Explicitly copy shipping method and shipping data
                if ($originalShippingMethod = $originalQuote->getShippingAddress()->getShippingMethod()) {
                    $shippingAddress->setShippingMethod($originalShippingMethod);
                    $shippingAddress->setCollectShippingRates(true);

                    // Copy shipping amount
                    if ($originalShippingAmount = $originalQuote->getShippingAddress()->getShippingAmount()) {
                        $shippingAddress->setShippingAmount($originalShippingAmount);
                    }

                    // Copy shipping description
                    if ($originalShippingDescription = $originalQuote->getShippingAddress()->getShippingDescription()) {
                        $shippingAddress->setShippingDescription($originalShippingDescription);
                    }
                }

                $newQuote->setShippingAddress($shippingAddress);
            }

            // Save the new quote to get an ID
            $this->quoteRepository->save($newQuote);

            // Clone quote items
            foreach ($originalQuote->getAllItems() as $originalItem) {
                $clonedItem = $this->quoteItemCloning->cloneItem($originalItem, $newQuote);

                if ($clonedItem->getId()) {
                    $newQuote->getItemsCollection()->addItem($clonedItem);
                    $this->quoteItemMapping[$originalItem->getId()] = $clonedItem;
                }
            }

            // Collect totals and save again
            $newQuote->collectTotals();
            $this->quoteRepository->save($newQuote);

            return $newQuote;
        } catch (\Exception $e) {
            $this->logger->error('Failed to clone quote', [
                'quote_id' => $quoteId,
                'error' => $e->getMessage()
            ]);
            throw new LocalizedException(__('Failed to clone quote: %1', $e->getMessage()));
        }
    }

    /**
     * Create a new offer based on a parent offer
     *
     * @param OfferInterface $parentOffer The parent offer
     * @param CartInterface $newQuote The new quote
     * @return OfferInterface The newly created offer
     */
    private function createNewOffer(OfferInterface $parentOffer, CartInterface $newQuote): OfferInterface
    {
        // Create a new offer
        $newOffer = $this->offerFactory->create();

        // Copy data from parent offer
        $newOffer->setData($parentOffer->getData());

        // Reset ID and set parent offer ID
        $newOffer->setEntityId(null);
        $newOffer->setParentOfferId((int)$parentOffer->getEntityId());

        // Set new quote ID
        $newOffer->setQuoteId((int)$newQuote->getId());

        // Keep the offer_number unchanged and set the version based on the maximum existing version
        $offerNumber = $parentOffer->getOfferNumber();
        $nextVersion = $this->findNextVersionNumber($offerNumber);
        $newOffer->setVersion($nextVersion);

        // Set status to draft
        $newOffer->setStatus('draft');


        // Save the new offer
        return $this->offerRepository->save($newOffer);
    }

    /**
     * Clone offer items from parent offer to new offer
     *
     * @param OfferInterface $parentOffer The parent offer
     * @param OfferInterface $newOffer The new offer
     * @throws LocalizedException
     */
    private function cloneOfferItems(
        OfferInterface $parentOffer,
        OfferInterface $newOffer
    ): void {
        try {
            // Get all items from parent offer
            $parentItems = $parentOffer->getItems();

            // Clone each offer item
            foreach ($parentItems as $parentItem) {
                // Find the corresponding quote item in the new quote
                $originalQuoteItemId = $parentItem->getQuoteItemId();
                if (!isset($this->quoteItemMapping[$originalQuoteItemId])) {
                    $this->logger->warning('Could not find matching quote item for offer item', [
                        'offer_item_id' => $parentItem->getItemId(),
                        'quote_item_id' => $originalQuoteItemId
                    ]);
                    continue;
                }

                $newQuoteItem = $this->quoteItemMapping[$originalQuoteItemId];
                // Clone the offer item
                $clonedOfferItem = $this->offerItemCloning->cloneItem($parentItem, $newQuoteItem, $newOffer);
                $this->offerItemManagement->addItemToOffer($newOffer->getEntityId(), $clonedOfferItem);
            }
        } catch (\Exception $e) {
            $this->logger->error('Failed to clone offer items', [
                'parent_offer_id' => $parentOffer->getEntityId(),
                'new_offer_id' => $newOffer->getEntityId(),
                'error' => $e->getMessage()
            ]);
            throw new LocalizedException(__('Failed to clone offer items: %1', $e->getMessage()));
        }
    }

    /**
     * Clone offer attachments from parent offer to new offer
     *
     * @param OfferInterface $parentOffer The parent offer
     * @param OfferInterface $newOffer The new offer
     * @throws LocalizedException
     */
    private function cloneOfferAttachments(OfferInterface $parentOffer, OfferInterface $newOffer): void
    {
        try {
            // Get all attachments from parent offer
            $parentAttachments = $parentOffer->getAttachments();

            // Clone each attachment
            foreach ($parentAttachments as $parentAttachment) {
                $newAttachment = clone $parentAttachment;
                $newAttachment->setAttachmentId(null);
                $newAttachment->setParentId((int)$newOffer->getEntityId());

                // Save the new attachment
                $this->attachmentRepository->save($newAttachment);
            }
        } catch (\Exception $e) {
            $this->logger->error('Failed to clone offer attachments', [
                'parent_offer_id' => $parentOffer->getEntityId(),
                'new_offer_id' => $newOffer->getEntityId(),
                'error' => $e->getMessage()
            ]);
            throw new LocalizedException(__('Failed to clone offer attachments: %1', $e->getMessage()));
        }
    }

    /**
     * Find the next version number for a given offer number
     *
     * @param string $offerNumber The offer number
     * @return int The next version number
     */
    private function findNextVersionNumber(string $offerNumber): int
    {
        try {
            // Create search criteria to find all offers with the same offer number
            $searchCriteria = $this->searchCriteriaBuilder
                ->addFilter(OfferInterface::OFFER_NUMBER, $offerNumber)
                ->create();

            // Get all offers with the same offer number
            $searchResults = $this->offerRepository->getList($searchCriteria);
            $offers = $searchResults->getItems();

            if (empty($offers)) {
                // If no offers found, start with version 1
                return 1;
            }

            // Find the maximum version number
            $maxVersion = 0;
            foreach ($offers as $offer) {
                $version = (int)$offer->getVersion();
                if ($version > $maxVersion) {
                    $maxVersion = $version;
                }
            }

            // Return the next version number (max + 1)
            return $maxVersion + 1;
        } catch (\Exception $e) {
            $this->logger->error('Failed to find next version number', [
                'offer_number' => $offerNumber,
                'error' => $e->getMessage()
            ]);

            // Fallback to version 1 if there's an error
            return 1;
        }
    }
}
