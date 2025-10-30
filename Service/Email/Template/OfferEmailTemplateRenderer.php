<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Service\Email\Template;

use Exception;
use Magento\Framework\View\Element\BlockFactory;
use Magento\Framework\View\Element\BlockInterface;
use Magento\Framework\View\LayoutFactory;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use Psr\Log\LoggerInterface;

readonly class OfferEmailTemplateRenderer
{
    public function __construct(
        private BlockFactory    $blockFactory,
        private LayoutFactory   $layoutFactory,
        private LoggerInterface $logger
    ) {
    }

    /**
     * Render offer items HTML for email template
     *
     * @param OfferInterface $offer
     * @return string
     * @throws Exception
     */
    public function renderOfferItems(OfferInterface $offer): string
    {
        try {
            $block = $this->createEmailBlock(
                \OneMoveTwo\Offer\Block\Adminhtml\Email\Items::class,
                $offer
            );

            return $block->toHtml();
        } catch (Exception $e) {
            $this->logger->error('Failed to render offer items HTML', [
                'offer_id' => $offer->getEntityId(),
                'offer_number' => $offer->getOfferNumber(),
                'block_class' => \OneMoveTwo\Offer\Block\Adminhtml\Email\Items::class,
                'exception_message' => $e->getMessage(),
                'exception_trace' => $e->getTraceAsString()
            ]);

            throw new Exception(
                sprintf('Cannot render offer items HTML for offer #%s', $offer->getOfferNumber()),
                0,
                $e
            );
        }
    }

    /**
     * Render offer totals HTML for email template
     *
     * @param OfferInterface $offer
     * @return string
     * @throws Exception
     */
    public function renderOfferTotals(OfferInterface $offer): string
    {
        try {
            $block = $this->createEmailBlock(
                \OneMoveTwo\Offer\Block\Adminhtml\Email\Totals::class,
                $offer
            );

            return $block->toHtml();
        } catch (Exception $e) {
            $this->logger->error('Failed to render offer totals HTML', [
                'offer_id' => $offer->getEntityId(),
                'offer_number' => $offer->getOfferNumber(),
                'block_class' => \OneMoveTwo\Offer\Block\Adminhtml\Email\Totals::class,
                'exception_message' => $e->getMessage(),
                'exception_trace' => $e->getTraceAsString()
            ]);

            throw new Exception(
                sprintf('Cannot render offer totals HTML for offer #%s', $offer->getOfferNumber()),
                0,
                $e
            );
        }
    }

    /**
     * Create and configure email block
     *
     * @param string $blockClass
     * @param OfferInterface $offer
     * @return BlockInterface
     */
    private function createEmailBlock(string $blockClass, OfferInterface $offer): BlockInterface
    {
        $block = $this->blockFactory->createBlock($blockClass);
        $layout = $this->layoutFactory->create();

        $block->setLayout($layout);
        $block->setOffer($offer);

        return $block;
    }


}
