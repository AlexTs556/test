<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer\View\Items;

use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote\Item;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Quote\Api\Data\CartInterface;

class OfferItems extends \Magento\Sales\Block\Adminhtml\Order\View\Items
{
    /**
     * @return Item[]
     */
    public function getItems(): array
    {
        return $this->getQuote()->getAllVisibleItems();
    }

    /**
     * @return CartInterface
     */
    private function getQuote(): CartInterface
    {
        return $this->_coreRegistry->registry('current_quote');
    }
}
