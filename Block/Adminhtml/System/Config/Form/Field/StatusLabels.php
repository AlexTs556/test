<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\System\Config\Form\Field;

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use OneMoveTwo\Offer\Block\Adminhtml\System\Config\Form\Field\Status;

/**
 * Class Ranges
 */
class StatusLabels extends AbstractFieldArray
{
    private $renderer;

    /**
     * Prepare to render the new field by adding all the needed columns
     */
    protected function _prepareToRender(): void
    {
        //$this->addColumn('code', ['label' => __('Status'), 'class' => 'required-entry']);

        $this->addColumn('status', [
            'label' => __('Status'),
            'renderer' => $this->getStatusRenderer(),
            'class' => 'required-entry'
        ]);

        $this->addColumn('label', ['label' => __('Status Label'), 'class' => 'required-entry']);
        $this->_addAfter = false;
        $this->_addButtonLabel = __('Add');
    }

    private function getStatusRenderer(): Status
    {
        if (!$this->renderer) {
            $this->renderer = $this->getLayout()->createBlock(
                Status::class,
                '',
                ['data' => ['is_render_to_js_template' => true]]
            );
        }
        return $this->renderer;
    }

    /**
     * Prepare an existing row data object
     *
     * @param DataObject $row
     * @throws LocalizedException
     */
    protected function _prepareArrayRow(DataObject $row): void
    {
        $options = [];

        $status = $row->getStatus();
        if ($status !== null) {
            $options['option_' . $this->getStatusRenderer()->calcOptionHash($status)] = 'selected="selected"';
        }

        $row->setData('option_extra_attrs', $options);
    }
}
