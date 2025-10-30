<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\System\Config\Form\Field;

use Magento\Framework\View\Element\Html\Select;
use Magento\Framework\View\Element\Context;
use OneMoveTwo\Offer\Model\Config\Source\Status as StatusSource;

/**
 * Class Ranges
 */
class Status extends Select
{
    /**
     * @param StatusSource $statusSource
     * @param Context $context
     * @param array $data
     */
    public function __construct(
        private readonly StatusSource $statusSource,
        Context $context,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }
    
    /**
     * Set "name" for <select> element
     *
     * @param string $value
     * @return $this
     */
    public function setInputName($value)
    {
        return $this->setName($value);
    }

    /**
     * Set "id" for <select> element
     *
     * @param $value
     * @return $this
     */
    public function setInputId($value)
    {
        return $this->setId($value);
    }

    /**
     * Render block HTML
     *
     * @return string
     */
    public function _toHtml(): string
    {
        if (!$this->getOptions()) {
            $this->setOptions($this->statusSource->toOptionArray());
        }
        return parent::_toHtml();
    }
}
