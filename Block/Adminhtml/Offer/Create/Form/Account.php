<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer\Create\Form;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Block\Adminhtml\Order\Create\Form\Account as CoreOrderCreateFormAccount;

class Account extends CoreOrderCreateFormAccount
{
    /**
     * Path to a template file in theme.
     *
     * @var string
     */
    protected $_template;

    /**
     * Set path to template used for generating block's output.
     *
     * @param string $template
     * @return $this
     */
    public function setTemplate($template): static
    {
        if ($this->isCustomerGuest()) {
            $this->_template = 'OneMoveTwo_Offer::offer/create/guest/form/account.phtml';
        } else {
            $this->_template = $template;
        }

        return $this;
    }

    public function getHeaderText(): \Magento\Framework\Phrase
    {
        if ($this->isCustomerGuest()) {
            $headerText = __('Customer Information');
        } else {
            $headerText = __('Account Information');
        }

        return $headerText;
    }

    private function isCustomerGuest(): bool
    {
        return (bool)$this->_getSession()->getData('customer_is_guest') || (bool)$this->getQuote()->getCustomerIsGuest();
    }

    /**
     * Prepare Form and add elements to form
     *
     * @return $this
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    protected function _prepareForm(): static
    {
        $customerForm = $this->_metadataFormFactory->create('customer', 'adminhtml_checkout');

        // prepare customer attributes to show
        $attributes = [];

        // add system required attributes
        foreach ($customerForm->getSystemAttributes() as $attribute) {
            if ($attribute->isRequired()) {
                $attributes[$attribute->getAttributeCode()] = $attribute;
            }
        }

        if ($this->isCustomerGuest()) {
            unset($attributes['group_id']);
        }

        // add user-defined attributes
        foreach ($customerForm->getUserAttributes() as $attribute) {
            $attributes[$attribute->getAttributeCode()] = $attribute;
        }

        $fieldset = $this->_form->addFieldset('main', []);

        $this->_addAttributesToForm($attributes, $fieldset);

        $this->_form->addFieldNameSuffix('order[account]');
        $this->_form->setValues($this->extractValuesFromAttributes($attributes));

        return $this;
    }

    /**
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    private function extractValuesFromAttributes(array $attributes): array
    {
        $formValues = $this->getFormValues();
        foreach ($attributes as $code => $attribute) {
            $defaultValue = $attribute->getDefaultValue();
            if (isset($defaultValue) && !isset($formValues[$code])) {
                $formValues[$code] = $defaultValue;
            }
        }

        return $formValues;
    }
}
