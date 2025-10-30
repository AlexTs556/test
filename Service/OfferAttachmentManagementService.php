<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Service;

use OneMoveTwo\Offer\Api\OfferAttachmentManagementInterface;
use OneMoveTwo\Offer\Api\OfferAttachmentRepositoryInterface;
use OneMoveTwo\Offer\Api\Data\OfferAttachmentInterface;
use OneMoveTwo\Offer\Service\File\AttachmentFileManager;
use OneMoveTwo\Offer\Service\History\OfferHistoryManagementService;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Log\LoggerInterface;
use OneMoveTwo\Offer\Api\Data\OfferAttachmentInterfaceFactory;

readonly class OfferAttachmentManagementService implements OfferAttachmentManagementInterface
{
    public function __construct(
        private OfferAttachmentRepositoryInterface $attachmentRepository,
        private OfferAttachmentInterfaceFactory    $attachmentFactory,
        private AttachmentFileManager              $fileManager,
        private OfferHistoryManagementService      $historyManager,
        private FileUploadService                  $fileUploadService,
        private LoggerInterface                    $logger
    ) {}


    /**
     * @throws LocalizedException
     */
    public function addAttachmentToOffer(int $offerId, array $attachments): array
    {
        if (!isset($attachments['add'])) {
            return [];
        }

        return $this->processFileUploads(
            $offerId,
            $attachments['add'],
            $attachments['add']
        );
    }

    /**
     * @throws LocalizedException
     */
    public function removeAttachmentFromOffer(int $offerId, array $attachments): bool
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
            $attachments = $this->fileUploadService->processUploadedFiles($uploadedFiles, $filesInfo);

            $savedAttachments = [];

            foreach ($attachments as $attachmentData) {
                $attachmentObject = $this->attachmentFactory->create(['data' => $attachmentData]);;
                $attachmentObject->setParentId($parentId);

                // Save attachment to a database
                $savedAttachment = $this->attachmentRepository->save($attachmentObject);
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
    private function removeAttachment(int $attachmentId): bool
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
