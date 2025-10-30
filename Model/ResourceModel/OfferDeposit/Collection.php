<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\ResourceModel\OfferDeposit;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use OneMoveTwo\Offer\Model\Data\OfferDeposit;
use OneMoveTwo\Offer\Model\ResourceModel\OfferDeposit as OfferDepositResource;

class Collection extends AbstractCollection
{
    /**
     * @inheritDoc
     */
    protected function _construct(): void
    {
        $this->_init(OfferDeposit::class, OfferDepositResource::class);
    }
}
