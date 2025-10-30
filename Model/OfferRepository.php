<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model;

use Exception;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterfaceFactory;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use OneMoveTwo\Offer\Api\Data\OfferInterfaceFactory;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use OneMoveTwo\Offer\Model\ResourceModel\Offer as OfferResource;
use OneMoveTwo\Offer\Model\ResourceModel\Offer\CollectionFactory as OfferCollectionFactory;

readonly class OfferRepository implements OfferRepositoryInterface
{
    public function __construct(
        private OfferResource $resource,
        private OfferInterfaceFactory $offerFactory,
        private OfferCollectionFactory $offerCollectionFactory,
        private SearchResultsInterfaceFactory $searchResultsFactory,
        private CollectionProcessorInterface $collectionProcessor
    ) {
    }

    /**
     * @param OfferInterface $offer
     * @return OfferInterface
     * @throws CouldNotSaveException
     */
    public function save(OfferInterface $offer): OfferInterface
    {
        try {
            $this->resource->save($offer);
        } catch (\Exception $exception) {
            throw new CouldNotSaveException(
                __('Could not save the offer: %1', $exception->getMessage()),
                $exception
            );
        }
        return $offer;
    }

    /**
     * @inheritDoc
     * Load offer with ALL related data
     * @throws NoSuchEntityException
     */
    public function getById(int $offerId): OfferInterface
    {
        $offer = $this->offerFactory->create();
        $this->resource->load($offer, $offerId);

        if (!$offer->getEntityId()) {
            throw new NoSuchEntityException(__('Offer with id "%1" does not exist.', $offerId));
        }

        return $offer;
    }

    /**
     * Load offer by offer number with all related data
     *
     * @param string $offerNumber
     * @return OfferInterface
     * @throws NoSuchEntityException
     */
    public function getByOfferNumber(string $offerNumber): OfferInterface
    {
        $offer = $this->offerFactory->create();
        $this->resource->load($offer, $offerNumber, OfferInterface::OFFER_NUMBER);

        if (!$offer->getEntityId()) {
            throw new NoSuchEntityException(__('Offer with number "%1" does not exist.', $offerNumber));
        }

        return $offer;
    }

    public function getByQuoteId(int $quoteId): OfferInterface
    {
        $offer = $this->offerFactory->create();
        $this->resource->load($offer, $quoteId, OfferInterface::QUOTE_ID);

        if (!$offer->getEntityId()) {
            $offer = $this->offerFactory->create();
        }

        return $offer;
    }

    /**
     * @param SearchCriteriaInterface $criteria
     * @return \Magento\Framework\Api\SearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $criteria): \Magento\Framework\Api\SearchResultsInterface
    {
        $collection = $this->offerCollectionFactory->create();
        $this->collectionProcessor->process($criteria, $collection);
        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($criteria);
        $searchResults->setTotalCount($collection->getSize());
        $searchResults->setItems($collection->getItems());

        return $searchResults;
    }

    /**
     * @param OfferInterface $offer
     * @return bool
     * @throws CouldNotDeleteException
     */
    public function delete(OfferInterface $offer): bool
    {
        try {
            $this->resource->delete($offer);
        } catch (Exception $exception) {
            throw new CouldNotDeleteException(__($exception->getMessage()));
        }
        return true;
    }

    /**
     * @param int $id
     * @return bool
     * @throws CouldNotDeleteException
     * @throws NoSuchEntityException
     */
    public function deleteById(int $id): bool
    {
        return $this->delete($this->getById($id));
    }
}
