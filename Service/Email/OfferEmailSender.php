<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Service\Email;

use Exception;
use Magento\Framework\App\Area;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use OneMoveTwo\Offer\Api\Data\OfferInterface;
use OneMoveTwo\Offer\Model\Config\ConfigProvider;
use OneMoveTwo\Offer\Service\Email\Template\OfferEmailTemplateRenderer;
use Psr\Log\LoggerInterface;

readonly class OfferEmailSender
{
    public function __construct(
        private StateInterface             $inlineTranslation,
        private TransportBuilder           $transportBuilder,
        private ConfigProvider             $configProvider,
        private LoggerInterface            $logger,
        private StoreManagerInterface      $storeManager,
        private OfferEmailTemplateRenderer $templateRenderer
    ) {
    }

    /**
     * Send offer email to customer
     *
     * @param OfferInterface $offer
     * @return bool
     * @throws LocalizedException
     */
    public function sendOfferEmail(OfferInterface $offer): bool
    {
        $this->validateOffer($offer);

        try {
            $this->inlineTranslation->suspend();

            $templateData = $this->prepareTemplateData($offer);
            $transport = $this->buildEmailTransport($offer, $templateData);

            $transport->sendMessage();

            $this->logger->info('Offer email sent successfully', [
                'offer_id' => $offer->getEntityId(),
                'offer_number' => $offer->getOfferNumber(),
                'customer_email' => $offer->getCustomerEmail()
            ]);

            return true;
        } catch (MailException $e) {
            $this->logEmailError('Failed to send offer email due to mail error', $offer, $e);
            throw new LocalizedException(
                __('Unable to send offer email. Please try again later or contact support.'),
                $e
            );
        } catch (Exception $e) {
            $this->logEmailError('Failed to send offer email due to template rendering or other error', $offer, $e);
            throw new LocalizedException(
                __('Unable to prepare offer email content. Please contact support.'),
                $e
            );
        } finally {
            $this->inlineTranslation->resume();
        }
    }

    /**
     * Validate offer data before sending email
     *
     * @param OfferInterface $offer
     * @throws LocalizedException
     */
    private function validateOffer(OfferInterface $offer): void
    {
        if (!$offer->getCustomerEmail()) {
            throw new LocalizedException(
                __('Customer email is required to send offer notification for offer #%1', $offer->getOfferNumber())
            );
        }

        if (!filter_var($offer->getCustomerEmail(), FILTER_VALIDATE_EMAIL)) {
            throw new LocalizedException(
                __('Invalid customer email format for offer #%1: %2', $offer->getOfferNumber(), $offer->getCustomerEmail())
            );
        }

        if (!$offer->getStoreId()) {
            throw new LocalizedException(
                __('Store ID is required for offer #%1', $offer->getOfferNumber())
            );
        }
    }

    /**
     * Prepare template data for email
     *
     * @param OfferInterface $offer
     * @return array
     * @throws NoSuchEntityException
     */
    private function prepareTemplateData(OfferInterface $offer): array
    {
        $store = $this->getStore($offer->getStoreId());
        $customerName = $offer->getCustomerName();

        return [
            'customer_name' => $customerName,
            'store' => $store,
            'offer' => $offer,
            'offer_items' => $this->templateRenderer->renderOfferItems($offer),
            'offer_totals' => $this->templateRenderer->renderOfferTotals($offer),
            'store_name' => $store->getName()
        ];
    }

    /**
     * Build email transport with all necessary data
     *
     * @param OfferInterface $offer
     * @param array $templateData
     * @return \Magento\Framework\Mail\TransportInterface
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    private function buildEmailTransport(OfferInterface $offer, array $templateData): \Magento\Framework\Mail\TransportInterface
    {
        $templateId = $this->getEmailTemplateId();
        $sender = $this->getEmailSender();
        $customerEmail = $offer->getCustomerEmail();
        $customerName = $offer->getCustomerName();

        return $this->transportBuilder
            ->setTemplateIdentifier($templateId)
            ->setTemplateOptions([
                'area' => Area::AREA_FRONTEND,
                'store' => $offer->getStoreId()
            ])
            ->setTemplateVars($templateData)
            ->setFromByScope($sender, $offer->getStoreId())
            ->addTo($customerEmail, $customerName)
            ->getTransport();
    }

    /**
     * Get a store instance by ID
     *
     * @param int $storeId
     * @return StoreInterface
     * @throws NoSuchEntityException
     */
    private function getStore(int $storeId): StoreInterface
    {
        return $this->storeManager->getStore($storeId);
    }

    /**
     * Get email template ID from configuration
     *
     * @return string
     * @throws LocalizedException
     */
    private function getEmailTemplateId(): string
    {
        $templateId = $this->configProvider->getOfferEmailTemplate();

        if (empty($templateId)) {
            throw new LocalizedException(__('Offer email template is not configured'));
        }

        return $templateId;
    }

    /**
     * Get email sender configuration
     *
     * @return string|array
     * @throws LocalizedException
     */
    private function getEmailSender(): array|string
    {
        $sender = $this->configProvider->getNotificationSender();

        if (empty($sender)) {
            throw new LocalizedException(__('Email sender is not configured'));
        }

        return $sender;
    }

    /**
     * Log email sending errors
     *
     * @param string $message
     * @param OfferInterface $offer
     * @param Exception $exception
     */
    private function logEmailError(string $message, OfferInterface $offer, Exception $exception): void
    {
        $this->logger->error($message, [
            'offer_id' => $offer->getEntityId(),
            'offer_number' => $offer->getOfferNumber(),
            'customer_email' => $offer->getCustomerEmail(),
            'store_id' => $offer->getStoreId(),
            'exception_message' => $exception->getMessage(),
            'exception_trace' => $exception->getTraceAsString()
        ]);
    }
}
