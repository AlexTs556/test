<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Service\Cloning;

use Magento\Quote\Api\Data\CartItemInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\ResourceModel\Quote\Item;

class QuoteItemCloning
{
    public function __construct(
        private readonly Item $cartItemResourceModel
    ) {
    }

    public function cloneItem(CartItemInterface $originalItem, CartInterface $quote): CartItemInterface
    {
        $clonedItem = clone $originalItem;
        $clonedItem->setId(null);
        $quote->setIsActive(true);
        $clonedItem->setQuote($quote);
        $this->cartItemResourceModel->save($clonedItem);

        return $clonedItem;
    }
}
