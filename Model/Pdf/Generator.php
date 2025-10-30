<?php
declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\Pdf;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\BlockInterface;
use Mpdf\Mpdf;
use Mpdf\MpdfException;
use Psr\Log\LoggerInterface;
use Magento\Framework\Module\Dir;

class Generator
{
    /**
     * @param LoggerInterface $logger
     * @param Dir $dir
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly Dir $dir
    ) {
    }

    /**
     * Generate PDF from block
     *
     * @param string $html
     * @return string
     * @throws LocalizedException
     */
    public function generatePdf($block): string
    {
        try {
            $html = $block->toHtml();

            if (empty($html)) {
                throw new LocalizedException(__('Block rendered empty HTML content'));
            }

            return $this->createPdfFromHtml($html);

        } catch (\Exception $e) {
            $this->logger->error('Error generating PDF from block', [
                'block_class' => get_class($block),
                'exception' => $e
            ]);
            throw new LocalizedException(__('Unable to generate PDF: %1', $e->getMessage()));
        }
    }

    /**
     * Create PDF from HTML string
     *
     * @param string $html
     * @return string
     * @throws MpdfException
     */
    private function createPdfFromHtml(string $html): string
    {
        // Basic mPDF configuration - all settings are now in the block/template
        $mpdf = new Mpdf([
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 16,
            'margin_bottom' => 16,
            'tempDir' => BP . '/var/tmp'
        ]);

        $moduleViewPath = $this->dir->getDir('OneMoveTwo_Offer') . '/view/adminhtml/web/css/pdf/offer.css';
        $stylesheet = file_get_contents($moduleViewPath);
        $mpdf->WriteHTML($stylesheet, \Mpdf\HTMLParserMode::HEADER_CSS);
        $mpdf->WriteHTML($html, \Mpdf\HTMLParserMode::HTML_BODY);

        return $mpdf->Output('', 'S');
    }
}
