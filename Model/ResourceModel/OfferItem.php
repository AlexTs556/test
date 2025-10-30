<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\Model\ResourceModel\Db\Context;
use OneMoveTwo\Offer\Model\ResourceModel\OfferItemAttachment\CollectionFactory as OfferItemAttachmentCollectionFactory;


class OfferItem extends AbstractDb
{

    public function __construct(
        private readonly OfferItemAttachmentCollectionFactory $attachmentCollectionFactory,
        Context $context,
        $connectionName = null
    ) {
        parent::__construct($context, $connectionName);
    }

    /**
     * Resource initialization
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init('onemovetwo_offer_items', 'item_id');
    }

    /**
     * Load object with attachments
     *
     * @param \Magento\Framework\Model\AbstractModel $object
     * @param mixed $value
     * @param string|null $field
     * @return $this
     */
    public function load(\Magento\Framework\Model\AbstractModel $object, $value, $field = null): static
    {
        // Load main object
        parent::load($object, $value, $field);

        // Load attachments if object was loaded successfully
        if ($object->getId()) {
            $this->loadAttachments($object);
        }

        return $this;
    }

    /**
     * Load attachments for offer item
     *
     * @param \Magento\Framework\Model\AbstractModel $object
     * @return void
     */
    private function loadAttachments(\Magento\Framework\Model\AbstractModel $object): void
    {
        $itemId = $object->getId();

        // Load attachments
        $attachmentsCollection = $this->attachmentCollectionFactory->create();
        $attachmentsCollection->addItemFilter((int)$itemId);
        $object->setData('attachments', $attachmentsCollection->getItems());
    }
}
