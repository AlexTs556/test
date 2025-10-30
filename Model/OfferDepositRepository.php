<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model;

use OneMoveTwo\Offer\Api\Data\OfferDepositInterface;
use OneMoveTwo\Offer\Api\Data\OfferDepositInterfaceFactory;
use OneMoveTwo\Offer\Api\OfferDepositRepositoryInterface;
use OneMoveTwo\Offer\Model\ResourceModel\OfferDeposit as OfferDepositResource;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;

readonly class OfferDepositRepository implements OfferDepositRepositoryInterface
{
    public function __construct(
        private OfferDepositResource         $resource,
        private OfferDepositInterfaceFactory $offerDepositFactory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function save(OfferDepositInterface $offerDeposit): OfferDepositInterface
    {
        try {
            $this->resource->save($offerDeposit);
        } catch (\Exception $exception) {
            throw new CouldNotSaveException(
                __('Could not save the offer deposit: %1', $exception->getMessage())
            );
        }

        return $offerDeposit;
    }

    /**
     * @inheritDoc
     */
    public function getByOfferId(int $offerId): OfferDepositInterface
    {
        $offerDeposit = $this->offerDepositFactory->create();
        $this->resource->load($offerDeposit, $offerId, OfferDepositInterface::OFFER_ID);;

        if (!$offerDeposit->getEntityId()) {
            $offerDeposit = $this->offerDepositFactory->create();
        }

        return $offerDeposit;
    }

    /**
     * @inheritDoc
     */
    public function getByQuoteId(int $quoteId): OfferDepositInterface
    {
        $offerDeposit = $this->offerDepositFactory->create();
        $this->resource->load($offerDeposit, $quoteId, OfferDepositInterface::QUOTE_ID);;

        if (!$offerDeposit->getEntityId()) {
            $offerDeposit = $this->offerDepositFactory->create();
        }

        return $offerDeposit;
    }


    /**
     * @inheritDoc
     */
    public function getByOrderId(int $orderId): ?OfferDepositInterface
    {
        $offerDeposit = $this->offerDepositFactory->create();
        $this->resource->load($offerDeposit, $orderId, OfferDepositInterface::ORDER_ID);;

        if (!$offerDeposit->getEntityId()) {
            $offerDeposit = $this->offerDepositFactory->create();
        }

        return $offerDeposit;
    }


    /**
     * @inheritDoc
     */
    public function delete(OfferDepositInterface $offerDeposit): bool
    {
        try {
            $this->resource->delete($offerDeposit);
        } catch (\Exception $exception) {
            throw new CouldNotDeleteException(__($exception->getMessage()));
        }

        return true;
    }
}
