<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Service;

use Magento\Framework\Exception\NoSuchEntityException;
use OneMoveTwo\Offer\Api\OfferItemAttachmentManagementInterface;
use OneMoveTwo\Offer\Api\OfferItemAttachmentRepositoryInterface;
use OneMoveTwo\Offer\Api\Data\OfferAttachmentInterface;
use OneMoveTwo\Offer\Service\File\AttachmentFileManager;
use OneMoveTwo\Offer\Service\History\OfferHistoryManagementService;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;
use OneMoveTwo\Offer\Api\Data\OfferItemAttachmentInterfaceFactory;


readonly class OfferItemAttachmentManagement implements OfferItemAttachmentManagementInterface
{
    public function __construct(
        private OfferItemAttachmentRepositoryInterface $attachmentRepository,
        private OfferItemAttachmentInterfaceFactory $itemAttachmentFactory,
        private AttachmentFileManager              $fileManager,
        private OfferHistoryManagementService      $historyManager,
        private FileUploadService                  $fileUploadService,
        private LoggerInterface                    $logger
    ) {}


    /**
     * @throws LocalizedException
     */
    public function addAttachmentToItem(int $itemId, array $attachments): array
    {
        if (!isset($attachments['add'])) {
            return [];
        }

        return $this->processFileUploads(
            $itemId,
            $attachments['add'],
            $attachments['add']
        );
    }

    /**
     * @throws LocalizedException
     */
    public function removeAttachmentFromItem(int $itemId, array $attachments): bool
    {
        if (!isset($attachments['remove'])) {
            return false;
        }

        foreach ($attachments['remove'] as $attachmentId) {
            $this->removeAttachment((int)$attachmentId);
        }

        return true;
    }

    /**
     * Process multiple file uploads for an offer
     *
     * @param int $itemId
     * @param array $uploadedFiles Files from $_FILES
     * @param array $filesInfo Additional file information from frontend
     * @return OfferAttachmentInterface[]
     * @throws LocalizedException
     */
    private function processFileUploads(int $itemId, array $uploadedFiles, array $filesInfo = []): array
    {
        try {
            // Use FileUploadService to handle file uploads and create attachment objects
            $attachments = $this->fileUploadService->processUploadedFiles($uploadedFiles, $filesInfo);

            $savedAttachments = [];

            foreach ($attachments as $attachmentData) {
                $attachmentObject = $this->itemAttachmentFactory->create(['data' => $attachmentData]);

                // Set offer ID for each attachment
                $attachmentObject->setParentId($itemId);

                // Save attachment to a database
                $savedAttachment = $this->attachmentRepository->save($attachmentObject);
                $savedAttachments[] = $savedAttachment;

                // Log successful attachment
                $this->logger->info('Attachment for item saved successfully', [
                    'item_id' => $itemId,
                    'attachment_id' => $savedAttachment->getAttachmentId(),
                    'file_name' => $savedAttachment->getFileName()
                ]);
            }

            return $savedAttachments;

        } catch (\Exception $e) {
            $this->logger->error('Failed to process file uploads for offer', [
                'offer_id' => $itemId,
                'error' => $e->getMessage(),
                'files_count' => count($uploadedFiles)
            ]);

            throw new LocalizedException(
                __('Failed to process file uploads: %1', $e->getMessage())
            );
        }
    }

    /**
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    public function removeAttachment(int $attachmentId): bool
    {
        $attachment = $this->attachmentRepository->getById($attachmentId);
        $offerId = $attachment->getParentId();
        $fileName = $attachment->getFileName();

        try {
            // Delete a file
            $this->fileManager->deleteFile($attachment->getFilePath());

            // Delete record
            $result = $this->attachmentRepository->deleteById($attachmentId);

            if ($result) {
                // Add to history
                $this->historyManager->addRecord(
                    $offerId,
                    'attachment_removed',
                    sprintf('Attachment "%s" removed', $fileName)
                );
            }

            return $result;
        } catch (\Exception $e) {
            $this->logger->error('Failed to remove attachment', [
                'attachment_id' => $attachmentId,
                'error' => $e->getMessage()
            ]);

            throw new LocalizedException(
                __('Failed to remove attachment: %1', $e->getMessage())
            );
        }
    }
}
