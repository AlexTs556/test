<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\Admin;

use Magento\Backend\Model\Auth\Session;
use Magento\User\Model\UserFactory;
use Magento\User\Model\User;
use OneMoveTwo\Offer\Api\Data\OfferInterface;

readonly class OfferCreator
{
    public function __construct(
        private Session $authSession,
        private UserFactory $userFactory,
    ) {
    }

    /**
     * Get creator of offer
     */
    public function getOfferCreator(): string
    {
        return $this->authSession->getUser()->getUserName();
    }

    public function getManager(OfferInterface $offer): User
    {
        $user = $this->userFactory->create();

        if ($manager = $offer->getManager()) {
            $user->loadByUsername($manager);
        }

        return $user;
    }
}
