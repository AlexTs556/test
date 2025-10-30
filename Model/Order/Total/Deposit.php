<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\Order\Total;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Total\AbstractTotal;
use OneMoveTwo\Offer\Api\OfferDepositRepositoryInterface;

class Deposit extends AbstractTotal
{
    public function __construct(
        private readonly OfferDepositRepositoryInterface $offerDepositRepository,
        array $data = []
    ) {
        parent::__construct($data);
        $this->setCode('deposit');
    }

    /**
     * Collect deposit total for order
     *
     * @param Order $order
     * @return $this
     */
    public function collect(Order $order): self
    {
        try {
            $deposits = $this->offerDepositRepository->getByOrderId((int)$order->getId());

            if (!empty($deposits)) {
                $deposit = reset($deposits);

                $order->setData('deposit_amount', $deposit->getDepositAmount());
                $order->setData('balance_due', $deposit->getBalanceDue());
                $order->setData('original_grand_total', $deposit->getOriginalGrandTotal());
                $order->setData('is_deposit_order', true);
            }
        } catch (\Exception $e) {
            // Log error but don't break order processing
        }

        return $this;
    }
}
