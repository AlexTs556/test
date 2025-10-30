<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer\Grid\Renderer;

use Magento\Backend\Block\Context;
use Magento\Catalog\Helper\Image;

class ThumbnailRenderer extends \Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer
{
    /**
     * ThumbnailRenderer constructor.
     *
     * @param Context $context
     * @param Image $imageHelper
     * @param array $data
     */
    public function __construct(
        private readonly Image $imageHelper,
        Context $context,
        array $data = []
    ) {
        parent::__construct(
            $context,
            $data
        );
    }

    /**
     * Render thumbnail
     *
     * @param \Magento\Framework\DataObject $row
     * @return string
     */
    public function render(\Magento\Framework\DataObject $row): string
    {
        $imageUrl = $this->imageHelper->init(
            $row,
            'product_thumbnail_image'
        )
        ->setImageFile(
            $row->getSmallImage()
        )
        ->resize(
            50,
            50
        )
        ->getUrl();

        return '<img src="' . $imageUrl . '"/>';
    }
}
