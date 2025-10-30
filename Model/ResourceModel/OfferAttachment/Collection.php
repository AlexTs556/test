<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\ResourceModel\OfferAttachment;

use OneMoveTwo\Offer\Model\Data\OfferAttachment;
use OneMoveTwo\Offer\Model\ResourceModel\OfferAttachment as OfferAttachmentResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'attachment_id';

    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(OfferAttachment::class, OfferAttachmentResource::class);
    }

    /**
     * Add offer filter to collection
     *
     * @param int $offerId
     * @return $this
     */
    public function addOfferFilter(int $offerId): self
    {
        $this->addFieldToFilter('parent_id', $offerId)
            ->setOrder('attachment_id', 'ASC');;

        return $this;
    }
}
