<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Service;

use OneMoveTwo\Offer\Model\Config\Source\Status;
use OneMoveTwo\Offer\Model\Config\ConfigProvider;

class StatusManagement
{

    public function __construct(
        private readonly Status $statusSource,
        private readonly ConfigProvider $configProvider
    ) {

    }


    /**
     * Get status label (custom or default)
     */
    public function getStatusLabel($statusCode, $storeId = null)
    {
        $customLabels = $this->getCustomStatusLabels($storeId);

        if (isset($customLabels[$statusCode])) {
            return $customLabels[$statusCode];
        }

        $defaultStatuses = $this->statusSource->getAllStatuses();
        return isset($defaultStatuses[$statusCode]) ? $defaultStatuses[$statusCode] : $statusCode;
    }

    /**
     * Get all custom labels from configuration
     */
    public function getCustomStatusLabels($storeId = null): array
    {
        $configValue = $this->configProvider->getOfferStatuses($storeId);

        if (!$configValue) {
            return [];
        }

        $labels = [];

        foreach ($configValue as $item) {
            if (isset($item['status']) && isset($item['label'])) {
                $labels[$item['status']] = $item['label'];
            }
        }

        return $labels;
    }

    /**
     * Get all statuses with actual labels
     */
    public function getAllStatusesWithLabels($storeId = null): array
    {
        $statuses = [];
        $defaultStatuses = $this->statusSource->getAllStatuses();

        foreach ($defaultStatuses as $code => $defaultLabel) {
            $statuses[$code] = $this->getStatusLabel($code, $storeId);
        }

        return $statuses;
    }

    /**
     * Check if status is final
     */
    public function isFinalStatus($statusCode): bool
    {
        return in_array($statusCode, $this->statusSource->getFinalStatuses());
    }

    /**
     * Check if proposal can receive reminders
     */
    public function canReceiveReminders($statusCode): bool
    {
        return in_array($statusCode, $this->statusSource->getReminderEligibleStatuses());
    }

    /**
     * Get next reminder status
     */
    public function getNextReminderStatus($currentStatus)
    {
        $reminderMap = [
            Status::STATUS_SENT => Status::STATUS_REMINDER_1,
            Status::STATUS_REMINDER_1 => Status::STATUS_REMINDER_2,
            Status::STATUS_REMINDER_2 => Status::STATUS_REMINDER_3,
            Status::STATUS_REMINDER_3 => Status::STATUS_REMINDERS_EXHAUSTED
        ];

        return $reminderMap[$currentStatus] ?? null;
    }

    /**
     * Check if the status is set automatically
     */
    public function isAutomaticStatus($statusCode): bool
    {
        return in_array($statusCode, array_keys($this->statusSource->getAutomaticStatuses()));
    }

    /**
     * Get allowed status transitions
     */
    public function getAllowedStatusTransitions($currentStatus): array
    {
        $transitions = [
            Status::STATUS_DRAFT => [
                Status::STATUS_SENT,
                Status::STATUS_CLOSED
            ],
            Status::STATUS_SENT => [
                Status::STATUS_ACCEPTED,
                Status::STATUS_DECLINED,
                Status::STATUS_CUSTOMER_QUESTION,
                Status::STATUS_EXPIRED,
                Status::STATUS_CLOSED,
                Status::STATUS_REMINDER_1
            ],
            Status::STATUS_CUSTOMER_QUESTION => [
                Status::STATUS_SENT, // after admin response
                Status::STATUS_ACCEPTED,
                Status::STATUS_DECLINED,
                Status::STATUS_CLOSED
            ],
            Status::STATUS_ACCEPTED => [
                Status::STATUS_COMPLETED,
                Status::STATUS_CLOSED
            ],
            Status::STATUS_REMINDER_1 => [
                Status::STATUS_ACCEPTED,
                Status::STATUS_DECLINED,
                Status::STATUS_CUSTOMER_QUESTION,
                Status::STATUS_REMINDER_2,
                Status::STATUS_EXPIRED,
                Status::STATUS_CLOSED
            ],
            Status::STATUS_REMINDER_2 => [
                Status::STATUS_ACCEPTED,
                Status::STATUS_DECLINED,
                Status::STATUS_CUSTOMER_QUESTION,
                Status::STATUS_REMINDER_3,
                Status::STATUS_EXPIRED,
                Status::STATUS_CLOSED
            ],
            Status::STATUS_REMINDER_3 => [
                Status::STATUS_ACCEPTED,
                Status::STATUS_DECLINED,
                Status::STATUS_CUSTOMER_QUESTION,
                Status::STATUS_REMINDERS_EXHAUSTED,
                Status::STATUS_EXPIRED,
                Status::STATUS_CLOSED
            ]
        ];

        return $transitions[$currentStatus] ?? [];
    }

    /**
     * Check if status transition is allowed
     */
    public function isStatusTransitionAllowed($fromStatus, $toStatus): bool
    {
        $allowedTransitions = $this->getAllowedStatusTransitions($fromStatus);
        return in_array($toStatus, $allowedTransitions);
    }
}
