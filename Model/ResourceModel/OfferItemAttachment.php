<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class OfferItemAttachment extends AbstractDb
{
    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('onemovetwo_offer_item_attachments', 'attachment_id');
    }
}
