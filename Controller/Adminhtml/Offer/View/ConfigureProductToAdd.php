<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Controller\Adminhtml\Offer\View;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\Session\Quote;
use Magento\Catalog\Helper\Product\Composite;
use Magento\Backend\App\Action;

class ConfigureProductToAdd extends Action
{
    public function __construct(
        Context $context,
        private readonly Quote $sessionQuote,
        private readonly Composite $compositeHelper,
    ) {
        parent::__construct(
            $context
        );
    }

    public function execute(): \Magento\Framework\View\Result\Layout|\Magento\Framework\Controller\ResultInterface|\Magento\Framework\App\ResponseInterface
    {
        $productId = (int)$this->getRequest()->getParam('id');
        $configureResult = new \Magento\Framework\DataObject();
        $configureResult->setOk(true);
        $configureResult->setProductId($productId);
        $configureResult->setCurrentStoreId($this->sessionQuote->getStore()->getId());
        $configureResult->setCurrentCustomerId($this->sessionQuote->getCustomerId());
        return $this->compositeHelper->renderConfigureResult($configureResult);
    }
}
