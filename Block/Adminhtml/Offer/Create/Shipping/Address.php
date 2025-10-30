<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer\Create\Shipping;

use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Exception\LocalizedException;

class Address extends \Magento\Sales\Block\Adminhtml\Order\Create\Shipping\Address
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
        if ($this->isGuestMode()) {
            $this->_template = 'OneMoveTwo_Offer::offer/create/guest/form/address.phtml';
        } else {
            $this->_template = $template;
        }

        return $this;
    }

    /**
     * Check if the current session is in guest mode
     *
     * @return bool
     */
    private function isGuestMode(): bool
    {
        return (bool)$this->_getSession()->getData('customer_is_guest');
    }

    /**
     * Prepare form using standard logic, then modify for guest mode
     *
     * @return $this
     */
    protected function _prepareForm(): static
    {
        // Use standard parent form preparation
        parent::_prepareForm();

        // If guest mode, modify the form after it's created
        if ($this->isGuestMode()) {
            $this->modifyFormForGuest();
        }

        return $this;
    }

    /**
     * Get configuration for required fields
     *
     * @return array
     */
    private function getRequiredFields(): array
    {
        return ['firstname', 'lastname', 'telephone'];
    }

    /**
     * Get configuration for optional fields
     *
     * @return array
     */
    private function getOptionalFields(): array
    {
        return ['street', 'city', 'postcode', 'country_id', 'region', 'region_id', 'company', 'fax'];
    }

    /**
     * Modify existing form for guest customers - keep only essential fields
     *
     * @return void
     */
    private function modifyFormForGuest(): void
    {
        $fieldset = $this->_form->getElements()->searchById('main');
        if (!$fieldset) {
            return;
        }

        // Get field configurations
        $requiredFields = $this->getRequiredFields();
        $optionalFields = $this->getOptionalFields();

        // All visible fields
        $visibleFields = array_merge($requiredFields, $optionalFields);

        // Store data for fields that need to be reordered
        $fieldsData = [];
        foreach ($visibleFields as $fieldId) {
            $element = $fieldset->getElements()->searchById($fieldId);
            if ($element) {
                $fieldsData[$fieldId] = $this->extractElementData($element);
            }
        }

        // Get all elements and collect elements to remove
        $elements = $fieldset->getElements();
        $elementsToRemove = [];

        foreach ($elements as $element) {
            $elementId = $element->getId();

            if (!in_array($elementId, $visibleFields)) {
                $elementsToRemove[] = $elementId;
            }
        }

        // Remove unwanted fields
        foreach ($elementsToRemove as $fieldId) {
            $fieldset->removeField($fieldId);
        }

        // Remove all visible fields to reorder them
        foreach ($visibleFields as $fieldId) {
            if ($fieldset->getElements()->searchById($fieldId)) {
                $fieldset->removeField($fieldId);
            }
        }

        // Add required fields first
        foreach ($requiredFields as $fieldId) {
            if (isset($fieldsData[$fieldId])) {
                $this->addFieldToFieldset($fieldset, $fieldId, $fieldsData[$fieldId], true);
            }
        }

        // Add optional fields after required ones
        foreach ($optionalFields as $fieldId) {
            if (isset($fieldsData[$fieldId])) {
                $this->addFieldToFieldset($fieldset, $fieldId, $fieldsData[$fieldId], false);
            }
        }
    }

    /**
     * Extract element data for recreation
     *
     * @param AbstractElement $element
     * @return array
     */
    private function extractElementData(AbstractElement $element): array
    {
        $data = [
            'type' => $element->getType(),
            'name' => $element->getName(),
            'label' => $this->cleanLabel($element->getLabel()),
            'class' => $element->getClass(),
            'value' => $element->getValue(),
            'title' => $element->getTitle(),
            'note' => $element->getNote(),
        ];

        // For select fields, preserve options/values
        if ($element->getType() === 'select' || $element->getType() === 'multiselect') {
            $data['values'] = $element->getValues();
        }

        // Preserve additional data
        if ($element->getData('after_element_html')) {
            $data['after_element_html'] = $element->getData('after_element_html');
        }

        return $data;
    }

    /**
     * Clean label from asterisks and required spans
     *
     * @param mixed $label
     * @return string
     */
    private function cleanLabel($label): string
    {
        if (!$label) {
            return '';
        }

        $labelString = (string)$label;
        $labelString = preg_replace('/<span[^>]*class="required"[^>]*>.*?<\/span>/', '', $labelString);
        $labelString = str_replace(' *', '', $labelString);
        return trim($labelString);
    }

    /**
     * Add field to fieldset with proper configuration
     *
     * @param mixed $fieldset
     * @param string $fieldId
     * @param array $fieldData
     * @param bool $isRequired
     * @return void
     */
    private function addFieldToFieldset($fieldset, string $fieldId, array $fieldData, bool $isRequired): void
    {
        // Prepare field configuration
        $config = [
            'name' => $fieldData['name'],
            'label' => __($fieldData['label']),
            'class' => $this->cleanCssClasses($fieldData['class'] ?? ''),
            'required' => $isRequired,
        ];

        // Add optional parameters if they exist
        if (!empty($fieldData['value'])) {
            $config['value'] = $fieldData['value'];
        }
        if (!empty($fieldData['title'])) {
            $config['title'] = $fieldData['title'];
        }
        if (!empty($fieldData['note'])) {
            $config['note'] = $fieldData['note'];
        }
        if (!empty($fieldData['after_element_html'])) {
            $config['after_element_html'] = $fieldData['after_element_html'];
        }

        // Create the field
        $field = $fieldset->addField(
            $fieldId,
            $fieldData['type'],
            $config
        );

        // For select fields, set values/options
        if (($fieldData['type'] === 'select' || $fieldData['type'] === 'multiselect') && !empty($fieldData['values'])) {
            $field->setValues($fieldData['values']);
        }

        // Apply required or optional styling
        if ($isRequired) {
            $this->makeFieldRequired($field);
        } else {
            $this->makeFieldOptional($field);
        }
    }

    /**
     * Clean CSS classes from required validation
     *
     * @param string $cssClass
     * @return string
     */
    private function cleanCssClasses(string $cssClass): string
    {
        $cssClass = preg_replace('/\s*required-entry\s*/', ' ', $cssClass);
        $cssClass = preg_replace('/\s*validate-required-entry\s*/', ' ', $cssClass);
        $cssClass = preg_replace('/\s+/', ' ', trim($cssClass));
        return $cssClass;
    }

    /**
     * Make field required
     *
     * @param AbstractElement $element
     * @return void
     */
    private function makeFieldRequired(AbstractElement $element): void
    {
        $element->setRequired(true);

        // Add required CSS classes if not present
        $cssClass = $element->getClass() ?: '';
        if (!str_contains($cssClass, 'required-entry')) {
            $cssClass = trim($cssClass . ' required-entry');
            $element->setClass($cssClass);
        }

        // Add asterisk to label
        $label = $element->getLabel();
        if ($label) {
            $labelString = $this->cleanLabel($label);
            $element->setLabel($labelString);
        }
    }

    /**
     * Make the field optional (remove validation)
     *
     * @param AbstractElement $element
     * @return void
     */
    private function makeFieldOptional(AbstractElement $element): void
    {
        // Set required to false
        $element->setRequired(false);

        // Remove required validation classes
        $cssClass = $element->getClass();
        if ($cssClass) {
            $cssClass = $this->cleanCssClasses($cssClass);
            $element->setClass($cssClass);
        }

        // Clean label (already cleaned during field creation, but ensure it stays clean)
        $label = $element->getLabel();
        if ($label) {
            $labelString = $this->cleanLabel($label);
            $element->setLabel($labelString);
        }
    }

    /**
     * Get form values - override to provide only needed fields for guest
     *
     * @return array
     */
    public function getFormValues()
    {
        $values = parent::getFormValues();

        if ($this->isGuestMode()) {
            // Get all allowed fields (required + optional)
            $allowedFields = array_merge(
                $this->getRequiredFields(),
                $this->getOptionalFields()
            );

            $filteredValues = [];

            foreach ($allowedFields as $field) {
                if (isset($values[$field])) {
                    $filteredValues[$field] = $values[$field];
                }
            }

            return $filteredValues;
        }

        return $values;
    }
}
