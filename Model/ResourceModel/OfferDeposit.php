<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class OfferDeposit extends AbstractDb
{
    /**
     * @inheritDoc
     */
    protected function _construct(): void
    {
        $this->_init('onemovetwo_offer_deposit', 'entity_id');
    }
}
