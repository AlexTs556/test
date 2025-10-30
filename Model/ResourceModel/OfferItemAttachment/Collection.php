<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\ResourceModel\OfferItemAttachment;

use OneMoveTwo\Offer\Model\Data\OfferItemAttachment;
use OneMoveTwo\Offer\Model\ResourceModel\OfferItemAttachment as OfferItemAttachmentResource;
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
    protected function _construct(): void
    {
        $this->_init(OfferItemAttachment::class, OfferItemAttachmentResource::class);
    }

    /**
     * Add offer filter to collection
     *
     * @param int $itemId
     * @return $this
     */
    public function addItemFilter(int $itemId): self
    {
        $this->addFieldToFilter('parent_id', $itemId)
            ->setOrder('attachment_id', 'ASC');;

        return $this;
    }
}
