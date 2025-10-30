<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class Status implements OptionSourceInterface
{

    // Main proposal workflow statuses
    const string STATUS_DRAFT = 'draft';
    const string STATUS_SENT = 'sent';
    const string STATUS_DECLINED = 'declined';
    const string STATUS_ACCEPTED = 'accepted';
    const string STATUS_CUSTOMER_QUESTION = 'customer_question';
    const string STATUS_COMPLETED = 'completed';
    const string STATUS_EXPIRED = 'expired';
    const string STATUS_CLOSED = 'closed';

    // Reminder system statuses
    const string STATUS_REMINDER_1 = 'reminder_1';
    const string STATUS_REMINDER_2 = 'reminder_2';
    const string STATUS_REMINDER_3 = 'reminder_3';
    const string STATUS_REMINDERS_EXHAUSTED = 'reminders_exhausted';

    /*public function __construct(private ConfigProvider $configProvider)
    {
    }*/

    /**
     * Get all available statuses with default labels
     */
    public function getAllStatuses(): array
    {
        return [
            // Main workflow
            self::STATUS_DRAFT => __('Draft'),
            self::STATUS_SENT => __('Sent'),
            self::STATUS_DECLINED => __('Declined'),
            self::STATUS_ACCEPTED => __('Accepted'),
            self::STATUS_CUSTOMER_QUESTION => __('Customer Question'),
            self::STATUS_COMPLETED => __('Completed'),
            self::STATUS_EXPIRED => __('Expired'),
            self::STATUS_CLOSED => __('Closed'),

            // Reminder system
            self::STATUS_REMINDER_1 => __('1st Reminder Sent'),
            self::STATUS_REMINDER_2 => __('2nd Reminder Sent'),
            self::STATUS_REMINDER_3 => __('3rd Reminder Sent'),
        ];
    }

    public function toOptionArray(): array
    {
        $options = [];
        foreach ($this->getAllStatuses() as $code => $label) {
            $options[] = [
                'value' => $code,
                'label' => $label
            ];
        }
        return $options;
    }

    /**
     * Get statuses available for manual change by admin
     */
    public function getManualStatuses(): array
    {
        return [
            self::STATUS_DRAFT => __('Draft'),
            self::STATUS_SENT => __('Sent'),
            self::STATUS_DECLINED => __('Declined'),
            self::STATUS_ACCEPTED => __('Accepted'),
            self::STATUS_CLOSED => __('Closed')
        ];
    }

    /**
     * Get statuses that are set automatically
     */
    public function getAutomaticStatuses(): array
    {
        return [
            self::STATUS_CUSTOMER_QUESTION => __('Customer Question'),
            self::STATUS_COMPLETED => __('Completed'),
            self::STATUS_EXPIRED => __('Expired'),
            self::STATUS_REMINDER_1 => __('1st Reminder Sent'),
            self::STATUS_REMINDER_2 => __('2nd Reminder Sent'),
            self::STATUS_REMINDER_3 => __('3rd Reminder Sent'),
        ];
    }

    /**
     * Get final statuses (after which proposal is not processed)
     */
    public function getFinalStatuses(): array
    {
        return [
            self::STATUS_COMPLETED,
            self::STATUS_EXPIRED,
            self::STATUS_CLOSED,
            self::STATUS_REMINDERS_EXHAUSTED
        ];
    }

    /**
     * Get statuses eligible for reminders
     */
    public function getReminderEligibleStatuses(): array
    {
        return [
            self::STATUS_SENT,
            self::STATUS_REMINDER_1,
            self::STATUS_REMINDER_2
        ];
    }
}
