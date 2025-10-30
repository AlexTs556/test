<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Service\Processor;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use OneMoveTwo\Offer\Api\Data\OfferAttachmentInterface;
use OneMoveTwo\Offer\Api\OfferAttachmentRepositoryInterface;
use OneMoveTwo\Offer\Service\File\AttachmentFileManager;
use OneMoveTwo\Offer\Service\FileUploadService;
use OneMoveTwo\Offer\Service\History\OfferHistoryManagementService;
use Psr\Log\LoggerInterface;

class Attachment
{

    public function __construct(
        private OfferAttachmentRepositoryInterface $attachmentRepository,
        private AttachmentFileManager              $fileManager,
        private OfferHistoryManagementService      $historyManager,
        private FileUploadService                  $fileUploadService,
        private LoggerInterface                    $logger
    ) {}


    /**
     * Process multiple file uploads for an offer
     *
     * @param int $parentId
     * @param array $uploadedFiles Files from $_FILES
     * @param array $filesInfo Additional file information from frontend
     * @return OfferAttachmentInterface[]
     * @throws LocalizedException
     */
    private function processFileUploads(int $parentId, array $uploadedFiles, array $filesInfo = []): array
    {
        try {
            // Use FileUploadService to handle file uploads and create attachment objects
            $attachmentObjects = $this->fileUploadService->processUploadedFiles($uploadedFiles, $filesInfo);

            $savedAttachments = [];

            foreach ($attachmentObjects as $index => $attachment) {
                // Set offer ID for each attachment
                $attachment->setParentId($parentId);

                // Save attachment to database
                $savedAttachment = $this->attachmentRepository->save($attachment);
                $savedAttachments[] = $savedAttachment;

                // Log successful attachment
                $this->logger->info('Attachment saved successfully', [
                    'parent_id' => $parentId,
                    'attachment_id' => $savedAttachment->getAttachmentId(),
                    'file_name' => $savedAttachment->getFileName()
                ]);
            }

            // Add to history if attachments were processed
            if (!empty($savedAttachments)) {
                $fileNames = array_map(fn($att) => $att->getFileName(), $savedAttachments);
                $this->historyManager->addRecord(
                    $parentId,
                    'attachments_added',
                    sprintf('Attachments uploaded: %s', implode(', ', $fileNames))
                );
            }

            return $savedAttachments;

        } catch (\Exception $e) {
            $this->logger->error('Failed to process file uploads for offer', [
                'parent_id' => $parentId,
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
        $fileName = $attachment->getFileName();
        $parentId = $attachment->getParentId();
        try {
            // Delete file
            $this->fileManager->deleteFile($attachment->getFilePath());

            // Delete record
            $result = $this->attachmentRepository->deleteById($attachmentId);

            if ($result) {
                // Add to history
                $this->historyManager->addRecord(
                    $parentId,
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
