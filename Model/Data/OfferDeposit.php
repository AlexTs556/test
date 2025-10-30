<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\Data;

use OneMoveTwo\Offer\Api\Data\OfferDepositInterface;
use Magento\Framework\Model\AbstractModel;

class OfferDeposit extends AbstractModel implements OfferDepositInterface
{
    /**
     * @inheritDoc
     */
    protected function _construct(): void
    {
        $this->_init(\OneMoveTwo\Offer\Model\ResourceModel\OfferDeposit::class);
    }

    /**
     * @inheritDoc
     */
    public function getEntityId(): ?int
    {
        $value = $this->getData(self::ENTITY_ID);
        return $value ? (int) $value : null;
    }

    /**
     * @inheritDoc
     */
    public function setEntityId($entityId): OfferDepositInterface
    {
        return $this->setData(self::ENTITY_ID, $entityId);
    }

    /**
     * @inheritDoc
     */
    public function getOfferId(): int
    {
        return (int) $this->getData(self::OFFER_ID);
    }

    /**
     * @inheritDoc
     */
    public function setOfferId(int $offerId): OfferDepositInterface
    {
        return $this->setData(self::OFFER_ID, $offerId);
    }

    /**
     * @inheritDoc
     */
    public function getQuoteId(): ?int
    {
        $value = $this->getData(self::QUOTE_ID);
        return $value ? (int) $value : null;
    }

    /**
     * @inheritDoc
     */
    public function setQuoteId(?int $quoteId): OfferDepositInterface
    {
        return $this->setData(self::QUOTE_ID, $quoteId);
    }

    /**
     * @inheritDoc
     */
    public function getOrderId(): ?int
    {
        $value = $this->getData(self::ORDER_ID);
        return $value ? (int) $value : null;
    }

    /**
     * @inheritDoc
     */
    public function setOrderId(?int $orderId): OfferDepositInterface
    {
        return $this->setData(self::ORDER_ID, $orderId);
    }

    /**
     * @inheritDoc
     */
    public function getDepositAmount(): float
    {
        return (float) $this->getData(self::DEPOSIT_AMOUNT);
    }

    /**
     * @inheritDoc
     */
    public function setDepositAmount(float $depositAmount): OfferDepositInterface
    {
        return $this->setData(self::DEPOSIT_AMOUNT, $depositAmount);
    }
}
