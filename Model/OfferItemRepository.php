<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model;

use Exception;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use OneMoveTwo\Offer\Api\Data\OfferItemInterface;
use OneMoveTwo\Offer\Api\Data\OfferItemInterfaceFactory;
use OneMoveTwo\Offer\Api\OfferItemRepositoryInterface;
use OneMoveTwo\Offer\Model\ResourceModel\OfferItem as OfferItemResource;
use OneMoveTwo\Offer\Model\ResourceModel\OfferItem\CollectionFactory;

readonly class OfferItemRepository implements OfferItemRepositoryInterface
{
    /**
     * @param OfferItemResource $offerItemResource
     * @param OfferItemInterfaceFactory $offerItemFactory
     * @param CollectionFactory $offerItemCollectionFactory
     */
    public function __construct(
        private OfferItemResource                      $offerItemResource,
        private OfferItemInterfaceFactory              $offerItemFactory,
        private CollectionFactory                      $offerItemCollectionFactory,
    ) {
    }

    /**
     * @param OfferItemInterface $offerItem
     * @return OfferItemInterface
     * @throws CouldNotSaveException
     */
    public function save(OfferItemInterface $offerItem): OfferItemInterface
    {
        try {
            $this->offerItemResource->save($offerItem);
        } catch (Exception $exception) {
            throw new CouldNotSaveException(
                __('Could not save the offer item: %1', $exception->getMessage())
            );
        }
        return $offerItem;
    }

    /**
     * @param int $itemId
     * @return OfferItemInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $itemId): OfferItemInterface
    {
        $offerItem = $this->offerItemFactory->create();
        $this->offerItemResource->load($offerItem, $itemId);

        if (!$offerItem->getItemId()) {
            throw new NoSuchEntityException(__('Offer item with id "%1" does not exist.', $itemId));
        }

        return $offerItem;
    }

    public function getByQuoteItemId(int $quoteItemId): OfferItemInterface
    {
        $offerItem = $this->offerItemFactory->create();
        $this->offerItemResource->load($offerItem, $quoteItemId, OfferItemInterface::QUOTE_ITEM_ID);

        if (!$offerItem->getItemId()) {
            $offerItem = $this->offerItemFactory->create();
        }

        return $offerItem;
    }

    /**
     * @param int $offerId
     * @return array|OfferItemInterface[]
     * @throws NoSuchEntityException
     */
    public function getList(int $offerId): array
    {
        $collection = $this->offerItemCollectionFactory->create();
        $collection->addOfferFilter($offerId);
        $collection->addFieldToSelect(OfferItemInterface::ITEM_ID);

        $items = [];
        foreach ($collection->getItems() as $item) {
            $itemModel = $this->getById((int)$item->getItemId());
            $items[] = $itemModel;
        }

        return $items;
    }

    /**
     * @param OfferItemInterface $offerItem
     * @return bool
     * @throws CouldNotDeleteException
     */
    public function delete(OfferItemInterface $offerItem): bool
    {
        try {
            $this->offerItemResource->delete($offerItem);
        } catch (Exception $exception) {
            throw new CouldNotDeleteException(
                __('Could not delete the offer item: %1', $exception->getMessage())
            );
        }
        return true;
    }

    /**
     * @param int $itemId
     * @return bool
     * @throws CouldNotDeleteException
     * @throws NoSuchEntityException
     */
    public function deleteById(int $itemId): bool
    {
        return $this->delete($this->getById($itemId));
    }

    /**
     * @param int $offerId
     * @return bool
     * @throws CouldNotDeleteException
     */
    public function deleteByOfferId(int $offerId): bool
    {
        try {
            $connection = $this->offerItemResource->getConnection();
            $tableName = $this->offerItemResource->getMainTable();

            $connection->delete($tableName, ['offer_id = ?' => $offerId]);
        } catch (Exception $exception) {
            throw new CouldNotDeleteException(
                __('Could not delete offer items: %1', $exception->getMessage())
            );
        }

        return true;
    }
}
