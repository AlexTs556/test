<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\ResourceModel\OfferHistory;

use OneMoveTwo\Offer\Model\Data\OfferHistory;
use OneMoveTwo\Offer\Model\ResourceModel\OfferHistory as OfferHistoryResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'history_id';

    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(OfferHistory::class, OfferHistoryResource::class);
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
            ->setOrder('history_id', 'ASC');;

        return $this;
    }
}
