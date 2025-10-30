<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\Quote\Address\Total;

use Magento\Quote\Model\Quote;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Model\Quote\Address\Total;
use Magento\Quote\Model\Quote\Address\Total\AbstractTotal;

class Deposit extends AbstractTotal
{
    public function __construct(
    ) {
        $this->setCode('deposit');
    }

    /**
     * Collect deposit total
     *
     * @param Quote $quote
     * @param ShippingAssignmentInterface $shippingAssignment
     * @param Total $total
     * @return $this
     */
    public function collect(
        Quote $quote,
        ShippingAssignmentInterface $shippingAssignment,
        Total $total
    ): self {
        parent::collect($quote, $shippingAssignment, $total);

        // Skip if not billing address
        if ($shippingAssignment->getShipping()->getAddress()->getAddressType() !== 'billing') {
            return $this;
        }

        // Get deposit data from extension attributes
        $extensionAttributes = $quote->getExtensionAttributes();

        if (!$extensionAttributes) {
            return $this;
        }

        if (!method_exists($extensionAttributes, 'getDepositAmount')) {
            return $this;
        }

        $depositAmount = $extensionAttributes->getDepositAmount();

        // Only show deposit info if there is a deposit amount
        if ($depositAmount > 0) {
            $grandTotal = $total->getGrandTotal();
            $balanceDue = max(0, $grandTotal - $depositAmount);

            // Set deposit info on quote for display purposes
            $quote->setData('deposit_amount', $depositAmount);
            $quote->setData('balance_due', $balanceDue);
        }

        return $this;
    }

    /**
     * Fetch deposit total for display
     *
     * @param Quote $quote
     * @param Total $total
     * @return array
     */
    public function fetch(Quote $quote, Total $total): array
    {
        $result = [];

        $extensionAttributes = $quote->getExtensionAttributes();
        if (!$extensionAttributes) {
            return $result;
        }

        if (!method_exists($extensionAttributes, 'getDepositAmount')) {
            return $result;
        }

        $depositAmount = $extensionAttributes->getDepositAmount();

        if ($depositAmount > 0) {
            $grandTotal = $total->getGrandTotal();
            $balanceDue = max(0, $grandTotal - $depositAmount);

            $result[] = [
                'code' => 'deposit_amount',
                'title' => __('Required Deposit'),
                'value' => $depositAmount,
                'area' => 'footer',
            ];

            $result[] = [
                'code' => 'balance_due',
                'title' => __('Remaining Balance'),
                'value' => $balanceDue,
                'area' => 'footer',
            ];
        }

        return $result;
    }

    /**
     * Get label for total
     *
     * @return \Magento\Framework\Phrase
     */
    public function getLabel(): \Magento\Framework\Phrase
    {
        return __('Deposit');
    }
}
