<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer;

use Magento\Backend\Block\Widget\Context;
use Magento\Framework\Registry;
use Magento\Backend\Block\Widget\Form\Container;

class View extends Container
{
    /**
     * @var string
     */
    protected $_blockGroup = 'OneMoveTwo_Offer';

    /**
     * @param Registry $registry
     * @param Context $context
     * @param array $data
     */
    public function __construct(
        private readonly Registry $registry,
        Context $context,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Constructor
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_objectId = 'entity_id';
        $this->_controller = 'adminhtml_offer';
        $this->_mode = 'view';

        parent::_construct();

        $this->setId('offers_offer_view');
        $offer = $this->getOffer();

        if (!$offer) {
            return;
        }

        $this->removeButton('save');
        $this->removeButton('reset');

        $this->addButton(
            'duplicate',
            [
                'label' => __('New Version'),
                'class' => 'secondary',
                'onclick' => 'setLocation("' . $this->getDuplicateUrl() . '")',
            ],
            1
        );
    }

    /**
     * @return mixed|null
     */
    public function getOffer()
    {
        return $this->registry->registry('current_offer');
    }

    /**
     * Return url for view grid
     *
     * @return string
     */
    public function getBackUrl(): string
    {
        return $this->getUrl('offers/*/');
    }

    /**
     * Duplicate URL getter
     *
     * @return string
     */
    public function getDuplicateUrl(): string
    {
        return $this->getUrl('offers/offer/newVersion', ['id' => $this->getOffer()->getEntityId()]);
    }
}
