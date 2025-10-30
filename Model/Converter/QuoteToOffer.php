<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\Converter;

use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\Data\CartInterface;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use OneMoveTwo\Offer\Model\Config\ConfigProvider;
use OneMoveTwo\Offer\Service\OfferNumberGeneratorService;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;

readonly class QuoteToOffer
{
    public function __construct(
        private ConfigProvider $configProvider,
        private OfferRepositoryInterface $offerRepository,
        private OfferNumberGeneratorService $offerNumberGeneratorService
    ) {
    }

    /**
     * Convert Magento quote to offer
     *
     * @param CartInterface $quote
     * @return OfferInterface
     * @throws LocalizedException
     */
    public function convert(CartInterface $quote): OfferInterface
    {
        try {
            $offer = $this->offerRepository->getByQuoteId((int)$quote->getId());

            $offer->setCustomerId($quote->getCustomerId() ? (int)$quote->getCustomerId() : null)
                ->setCustomerIsGuest((bool)$quote->getCustomerIsGuest() ?? false)
                ->setCustomerEmail($quote->getCustomerEmail() ?? null)
                ->setCustomerName($this->getCustomerName($quote))
                ->setStoreId((int)$quote->getStoreId())
                ->setSubtotal($quote->getSubtotal() ?? 0.0)
                ->setDiscountAmount($quote->getSubtotalWithDiscount() ? ($quote->getSubtotal() - $quote->getSubtotalWithDiscount()) : 0.0)
                ->setShippingAmount(0.0) // Will be set later if needed
                ->setTaxAmount(0.0) // Will be set later if needed
                ->setGrandTotal($quote->getGrandTotal() ?? 0.0)
                ->setPrepaymentAmount(0.0) // Empty for technical fields
                ->setPrepaymentPercent(0.0) // Empty for technical fields
                ->setItemsCount($quote->getItemsCount())
                ->setItemsQty($quote->getItemsQty() ?? 0.0);

            if (!$offer->getEntityId()) {
                // Map fields from quote to offer
                $offer->setQuoteId((int)$quote->getId())
                    ->setOfferNumber($this->offerNumberGeneratorService->generateOfferNumber(1, (int)$quote->getStoreId()))
                    ->setOfferName($this->configProvider->getOfferDefaultName() ?? '')
                    ->setStatus($this->getDefaultStatus())
                    ->setVersion(1) // Initial version
                    ->setParentOfferId(null); // No parent for new offers

                // Set the expiry date if configured
                $expiryDays = (int)$this->configProvider->getDefaultExpiryDays();
                if ($expiryDays > 0) {
                    $expiryDate = new \DateTime();
                    $expiryDate->modify("+{$expiryDays} days");
                    $offer->setExpiryDate($expiryDate->format('Y-m-d H:i:s'));
                }
            }

        } catch (\Exception $exception) {
            throw new LocalizedException(__('We can\'t convert the quote to offer. Error %1', $exception->getMessage()));
        }

        return $offer;
    }

    /**
     * Get the customer name from quote
     *
     * @param CartInterface $quote
     * @return string|null
     */
    private function getCustomerName(CartInterface $quote): ?string
    {
        if ($quote->getCustomer()) {
            $customer = $quote->getCustomer();
            return trim(sprintf(
                '%s %s',
                $customer->getFirstname() ?? '',
                $customer->getLastname() ?? ''
            ));
        }

        if ($quote->getBillingAddress()) {
            $address = $quote->getBillingAddress();
            return trim(sprintf(
                '%s %s',
                $address->getFirstname() ?? '',
                $address->getLastname() ?? ''
            ));
        }

        return null;
    }

    /**
     * Get default status for new offers from configuration
     *
     * @return string
     */
    private function getDefaultStatus(): string
    {
        return $this->configProvider->getDefaultStatus() ?: 'draft';
    }
}
