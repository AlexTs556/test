<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer\Create;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;

class Customer extends \Magento\Sales\Block\Adminhtml\Order\Create\AbstractCreate
{
    /**
     * Constructor
     *
     * @return void
     */
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('sales_order_create_customer');
    }

    /**
     * Get header text
     *
     * @return Phrase
     */
    public function getHeaderText(): Phrase
    {
        return __('Please select a customer or continue as a guest.');
    }

    /**
     * Get buttons html
     *
     * @return string
     * @throws LocalizedException
     */
    public function getNewCustomerButtonsHtml(): string
    {
        if ($this->_authorization->isAllowed('Magento_Customer::manage')) {
            $addButtonData = [
                'label' => __('Create New Customer'),
                'onclick' => 'order.setCustomerId(false)',
                'class' => 'primary',
            ];
            return $this->getLayout()->createBlock(\Magento\Backend\Block\Widget\Button::class)
                ->setData($addButtonData)
                ->toHtml();
        }
        return '';
    }

    public function getGuestCustomerButtonsHtml(): string
    {
        if ($this->_authorization->isAllowed('Magento_Customer::manage')) {
            $addButtonData = [
                'label' => __('Continue as Guest'),
                'onclick' => 'order.setCustomerId("customer_is_guest")',
                'class' => 'action-secondary',
            ];
            return $this->getLayout()->createBlock(\Magento\Backend\Block\Widget\Button::class)
                ->setData($addButtonData)
                ->toHtml();
        }
        return '';
    }
}
