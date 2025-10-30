<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\ResourceModel\OfferItem;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use OneMoveTwo\Offer\Model\Data\OfferItem;
use OneMoveTwo\Offer\Model\ResourceModel\OfferItem as OfferItemResource;

class Collection extends AbstractCollection
{
    /**
     * ID field name
     *
     * @var string
     */
    protected $_idFieldName = 'item_id';

    /**
     * Resource initialization
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(OfferItem::class, OfferItemResource::class);
    }

    /**
     * Add offer filter to collection
     *
     * @param int $offerId
     * @return $this
     */
    public function addOfferFilter(int $offerId): self
    {
        $this->addFieldToFilter('offer_id', $offerId)
            ->setOrder('item_id', 'ASC');;

        return $this;
    }

}
