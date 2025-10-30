<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Adminhtml\Offer\Create;

class Data extends \Magento\Sales\Block\Adminhtml\Order\Create\Data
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
        $session = $this->_getSession();
        if ($session->getData('customer_is_guest')) {
            $this->_template = 'OneMoveTwo_Offer::offer/create/guest/data.phtml';
        } else {
            $this->_template = $template;
        }

        return $this;
    }
}
