<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer\Create;

class Header extends \Magento\Sales\Block\Adminhtml\Order\Create\Header
{
    /**
     * @return \Magento\Framework\Phrase|string
     */
    protected function _toHtml(): \Magento\Framework\Phrase|string
    {
        $out = $this->_getCreateOrderTitle();
        return $this->escapeHtml($out);
    }

    /**
     * Generate title for new order creation page.
     *
     * @return string
     */
    protected function _getCreateOrderTitle(): string
    {
        $customerId = $this->getCustomerId();
        $customerIsGuest = $this->_getSession()->getData('customer_is_guest');
        $storeId = $this->getStoreId();
        $out = '';

        if ($customerId && $storeId) {
            $out .= __('Create Offer for %1 in %2', $this->_getCustomerName($customerId), $this->getStore()->getName());
        } elseif ($customerIsGuest && $storeId) {
            $out .= __('Create Offer for Guest Customer in %1', $this->getStore()->getName());
        } elseif (!$customerId && $storeId) {
            $out .= __('Create Offer for New Customer in %1', $this->getStore()->getName());
        } elseif ($customerId && !$storeId) {
            $out .= __('Create Offer for %1', $this->_getCustomerName($customerId));
        } elseif (!$customerId && !$storeId) {
            $out .= __('Create Offer');
        }

        return $out;
    }
}
