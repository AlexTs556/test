<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Pdf;

use Magento\Framework\View\Element\Template;
use Magento\User\Model\User;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use Magento\Framework\View\Element\Template\Context;
use OneMoveTwo\Offer\Model\Admin\OfferCreator;
use OneMoveTwo\Offer\Model\Config\ConfigProvider;

class Offer extends Template
{
    public function __construct(
        private readonly OfferCreator $offerCreator,
        private readonly ConfigProvider $configProvider,
        Context $context,
        array $data = []
    ){
        parent::__construct($context, $data);
    }

    public function getOffer(): ?OfferInterface
    {
        return $this->getData('offer');
    }

    public function formatPrice(float $price): string
    {
        return number_format($price, 2) . ' €';
    }

    public function getManager(): User
    {
        $offer = $this->getOffer();
        return $this->offerCreator->getManager($offer);
    }

    public function getConfigProvider(): ConfigProvider
    {
        return $this->configProvider;
    }

    public function getCustomerData(): array
    {
        $offer = $this->getOffer();
        $quote = $offer->getMagentoQuote();
        $billingAddress = $quote->getBillingAddress();

        return [
            'name' => $offer->getCustomerName() ?: ($billingAddress ? $billingAddress->getName() : 'Customer Name'),
            'address' => $billingAddress && $billingAddress->getStreet() ? implode(', ', $billingAddress->getStreet()) : 'Customer Address',
            'city' => $billingAddress ? ($billingAddress->getPostcode() . ' ' . $billingAddress->getCity()) : 'City, Postal Code',
            'country' => $billingAddress && $billingAddress->getCountryId() ? $billingAddress->getCountryId() : 'Country'
        ];
    }

    public function getOfferItems(): array
    {
        $items = [];
        $offer = $this->getOffer();
        $quote = $offer->getMagentoQuote();
        $quoteItems = $quote->getAllItems();

        foreach ($quoteItems as $quoteItem) {
            if ($quoteItem->getParentItemId()) {
                continue; // Skip child items
            }

            $items[] = [
                'item_no' => $quoteItem->getSku(),
                'description' => $quoteItem->getName(),
                'unit' => $quoteItem->getProductType() == 'simple' ? 'pcs' : '',
                'qty' => $quoteItem->getQty(),
                'unit_price' => $quoteItem->getPrice(),
                'total_price' => $quoteItem->getRowTotal(),
                'deleted' => $quoteItem->getIsDeleted()
            ];
        }

        // Add discount if applicable
        if ($offer->getDiscountAmount() > 0) {
            $items[] = [
                'item_no' => '',
                'description' => __('Discount'),
                'unit' => '',
                'qty' => '',
                'unit_price' => '',
                'total_price' => -$offer->getDiscountAmount(),
                'deleted' => false
            ];
        }

        return $items;
    }

    //TODO: add data
    public function getCompanyData(): array
    {
        return [
            'logo_text' => 'COMPANY LOGO',
            'name' => 'Your Company Name',
            'address' => 'Company Address',
            'city' => 'City, Postal Code',
            'phone' => 'Phone Number',
            'fax' => 'Fax Number',
            'email' => 'company@example.com'
        ];
    }

    public function getOfferInfo(): array
    {
        $offer = $this->getOffer();
        $manager = $this->getManager();
        return [
            'prepared_by' => $manager->getName(),
            'offer_number' => $offer->getOfferNumber(),
            'date' => date('F j, Y', strtotime($offer->getCreatedAt()))
        ];
    }

    public function getTotals(): array
    {
        $offer = $this->getOffer();
        // Calculate totals from the offer
        $subtotal = $offer->getSubtotal();
        $taxAmount = $offer->getTaxAmount();
        $total = $offer->getGrandTotal();
        $depositAmount = $offer->getDepositAmount();

        // Calculate tax rate (avoid division by zero)
        $taxRate = $subtotal > 0 ? ($taxAmount / $subtotal) * 100 : 0;

        return [
            'subtotal' => $subtotal,
            'tax_rate' => round($taxRate, 2),
            'tax_amount' => $taxAmount,
            'deposit_amount' => $depositAmount ?? 0,
            'total' => $total
        ];
    }

}
