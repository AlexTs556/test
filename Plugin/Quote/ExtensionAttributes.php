<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Plugin\Quote;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\Data\CartExtensionFactory;
use Magento\Quote\Api\Data\CartExtensionInterface;
use Magento\Quote\Api\Data\CartInterface;
use OneMoveTwo\Offer\Api\OfferDepositRepositoryInterface;

readonly class ExtensionAttributes
{
    public function __construct(
        private CartExtensionFactory $cartExtensionFactory,
        private OfferDepositRepositoryInterface $offerDepositRepository
    ) {
    }

    /**
     * After get extension attributes plugin
     *
     * @param CartInterface $entity
     * @param CartExtensionInterface|null $extension
     * @return CartExtensionInterface
     */
    public function afterGetExtensionAttributes(
        CartInterface $entity,
        ?CartExtensionInterface $extension = null
    ): CartExtensionInterface {
        if ($extension === null) {
            $extension = $this->cartExtensionFactory->create();
        }

        // Load deposit data if not already loaded
        //if ($extension->getDepositAmount() === null) {
            $this->loadDepositData($entity, $extension);
       // }

        return $extension;
    }

    /**
     * Load deposit data for quote
     *
     * @param CartInterface $quote
     * @param CartExtensionInterface $extension
     * @return void
     */
    private function loadDepositData(CartInterface $quote, CartExtensionInterface $extension): void
    {
        try {
            $deposit = $this->offerDepositRepository->getByQuoteId((int)$quote->getId());

            if ($deposit) {
                $extension->setDepositAmount($deposit->getDepositAmount());
            } else {
                $extension->setDepositAmount(0.0);
            }
        } catch (NoSuchEntityException $e) {
            $extension->setDepositAmount(0.0);
        }
    }

}
