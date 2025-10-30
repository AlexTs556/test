<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Helper class for encrypting and decrypting offer IDs in URLs
 */
class UrlEncryption extends AbstractHelper
{
    /**
     * @param EncryptorInterface $encryptor
     * @param Context $context
     */
    public function __construct(
        private readonly EncryptorInterface $encryptor,
        Context $context
    ) {
        parent::__construct($context);
    }

    /**
     * Encrypt an offer ID for use in URLs
     *
     * @param int $offerId
     * @return string
     */
    public function encryptOfferId(int $offerId): string
    {
        if ($offerId <= 0) {
            return '';
        }

        try {
            // Encrypt the offer ID
            $encrypted = $this->encryptor->encrypt((string)$offerId);
            
            // Make the encrypted string URL-safe
            return $this->makeUrlSafe($encrypted);
        } catch (\Exception $e) {
            $this->_logger->error('Error encrypting offer ID: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * Decrypt an encrypted offer ID from a URL
     *
     * @param string $encryptedId
     * @return int
     * @throws LocalizedException
     */
    public function decryptOfferId(string $encryptedId): int
    {
        if (empty($encryptedId)) {
            throw new LocalizedException(__('Invalid encrypted offer ID'));
        }

        try {
            // Restore the original encrypted string
            $encrypted = $this->makeUrlUnsafe($encryptedId);
            
            // Decrypt the offer ID
            $offerId = (int)$this->encryptor->decrypt($encrypted);
            
            if ($offerId <= 0) {
                throw new LocalizedException(__('Invalid offer ID'));
            }
            
            return $offerId;
        } catch (\Exception $e) {
            $this->_logger->error('Error decrypting offer ID: ' . $e->getMessage());
            throw new LocalizedException(__('Invalid encrypted offer ID'));
        }
    }

    /**
     * Make an encrypted string safe for use in URLs
     *
     * @param string $encrypted
     * @return string
     */
    private function makeUrlSafe(string $encrypted): string
    {
        return rtrim(strtr(base64_encode($encrypted), '+/', '-_'), '=');
    }

    /**
     * Restore an encrypted string from its URL-safe form
     *
     * @param string $urlSafe
     * @return string
     */
    private function makeUrlUnsafe(string $urlSafe): string
    {
        return base64_decode(strtr($urlSafe, '-_', '+/'));
    }
}