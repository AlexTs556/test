<?php
declare(strict_types=1);

namespace OneMoveTwo\Offer\Controller\Adminhtml\Offer;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use OneMoveTwo\Offer\Model\Pdf\Generator;
use Psr\Log\LoggerInterface;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\View\LayoutFactory;
use OneMoveTwo\Offer\Block\Pdf\Offer;

class Pdf extends Action implements HttpGetActionInterface
{
    const string ADMIN_RESOURCE = 'OneMoveTwo_Offer::offer_view';

    public function __construct(
        Context $context,
        private readonly OfferRepositoryInterface $offerRepository,
        private readonly Generator $pdfGenerator,
        private readonly FileFactory $fileFactory,
        private readonly PageFactory $pageFactory,
        private readonly LayoutFactory $layoutFactory,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $offerId = (int) $this->getRequest()->getParam('id');

        if (!$offerId) {
            $this->messageManager->addErrorMessage(__('Invalid offer ID.'));
            return $this->_redirect('*/*/');
        }

        try {
            // Load offer
            $offer = $this->offerRepository->getById($offerId);

            // Get PDF block from layout and pass offer in data
            $block = $this->layoutFactory->create()->createBlock(Offer::class)
                ->setTemplate('OneMoveTwo_Offer::offer/view/pdf/preview_offer.phtml');

            if (!$block) {
                throw new LocalizedException(__('PDF block not found in layout'));
            }

            $block->setData('offer', $offer);

            // Generate PDF from block
            $pdfContent = $this->pdfGenerator->generatePdf($block);

            // Return PDF file
            $fileName = sprintf('offer_%s.pdf', $offer->getOfferNumber() ?: $offerId);

            return $this->fileFactory->create(
                $fileName,
                $pdfContent,
                \Magento\Framework\App\Filesystem\DirectoryList::VAR_DIR,
                'application/pdf'
            );

        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('Offer not found.'));
            $this->logger->error('Offer not found for PDF generation: ' . $offerId, ['exception' => $e]);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            $this->logger->error('Error generating offer PDF: ' . $e->getMessage(), ['exception' => $e]);
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('An error occurred while generating the PDF.'));
            $this->logger->error('Unexpected error generating offer PDF', ['exception' => $e]);
        }

        return $this->_redirect('*/*/view', ['id' => $offerId]);
    }
}
