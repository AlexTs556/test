<?php
declare(strict_types=1);

namespace OneMoveTwo\Offer\Model;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteFactory;
use OneMoveTwo\Offer\Api\OfferCartManagementInterface;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Service for managing offers in cart
 */
readonly class OfferCartManagement implements OfferCartManagementInterface
{
    /**
     * @param CheckoutSession $checkoutSession
     * @param CartRepositoryInterface $cartRepository
     * @param QuoteFactory $quoteFactory
     * @param OfferRepositoryInterface $offerRepository
     * @param Json $jsonSerializer
     * @param LoggerInterface $logger
     */
    public function __construct(
        private CheckoutSession          $checkoutSession,
        private CartRepositoryInterface  $cartRepository,
        private QuoteFactory             $quoteFactory,
        private OfferRepositoryInterface $offerRepository,
        private Json                     $jsonSerializer,
        private LoggerInterface          $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function hasItemsInCart(): bool
    {
        try {
            $quote = $this->checkoutSession->getQuote();
            return $quote && $quote->getItemsCount() > 0;
        } catch (\Exception $e) {
            $this->logger->error('Error checking cart status: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @inheritDoc
     */
    public function applyOfferToCart(int $offerId, string $mode): array
    {
        try {
            // Validate mode
            if (!in_array($mode, [self::MODE_MERGE, self::MODE_OVERWRITE])) {
                throw new LocalizedException(__('Invalid mode specified'));
            }

            // Get offer
            $offer = $this->offerRepository->getById($offerId);
            if (!$offer) {
                throw new NoSuchEntityException(__('Offer with ID "%1" does not exist.', $offerId));
            }

            // Validate offer
            if (!$offer->getQuoteId()) {
                throw new LocalizedException(__('Offer does not have an associated quote'));
            }

            // Get customer quote (current cart)
            $customerQuote = $this->checkoutSession->getQuote();
            if (!$customerQuote->getId()) {
                $customerQuote->save(); // Ensure quote has an ID
            }

            // Get admin quote (from offer)
            $adminQuoteId = $offer->getQuoteId();
            $adminQuote = $this->cartRepository->get($adminQuoteId);

            // Apply offer based on mode
            if ($mode === self::MODE_OVERWRITE) {
                $this->overwriteCart($customerQuote, $adminQuote);
            } else {
                $this->mergeCart($customerQuote, $adminQuote);
            }

            // Save customer quote
            $customerQuote->collectTotals();
            $this->cartRepository->save($customerQuote);

            // Log the successful application
            $this->logger->info(
                'Offer applied to cart',
                [
                    'offer_id' => $offerId,
                    'customer_id' => $customerQuote->getCustomerId(),
                    'mode' => $mode,
                    'result' => 'success'
                ]
            );

            return [
                'success' => true,
                'redirectUrl' => '/checkout/cart',
                'message' => __('Offer applied successfully')
            ];
        } catch (NoSuchEntityException $e) {
            $this->logger->error('Offer not found: ' . $e->getMessage());
            throw $e;
        } catch (LocalizedException $e) {
            $this->logger->error('Error applying offer: ' . $e->getMessage());
            throw $e;
        } catch (\Exception $e) {
            $this->logger->critical('Unexpected error applying offer: ' . $e->getMessage());
            throw new LocalizedException(__('An error occurred while applying the offer'));
        }
    }

    /**
     * Merge admin quote items into customer quote
     *
     * @param Quote $customerQuote
     * @param Quote $adminQuote
     * @return void
     * @throws LocalizedException
     */
    private function mergeCart(Quote $customerQuote, Quote $adminQuote): void
    {
        foreach ($adminQuote->getAllItems() as $item) {
            $product = $item->getProduct();

            // Get the buyRequest data
            $buyRequest = $item->getBuyRequest();
            if (!$buyRequest) {
                $buyRequestData = $item->getOptionByCode('info_buyRequest');
                if ($buyRequestData) {
                    $buyRequest = $this->jsonSerializer->unserialize($buyRequestData->getValue());
                } else {
                    $buyRequest = ['qty' => $item->getQty()];
                }
            }

            // Add product to customer quote
            $customerQuote->addProduct($product, $buyRequest);
        }
    }

    /**
     * Overwrite customer quote with admin quote items
     *
     * @param Quote $customerQuote
     * @param Quote $adminQuote
     * @return void
     * @throws LocalizedException
     */
    private function overwriteCart(Quote $customerQuote, Quote $adminQuote): void
    {
        // Remove all items from customer quote
        foreach ($customerQuote->getAllItems() as $item) {
            $customerQuote->removeItem($item->getId());
        }

        // Add admin quote items to customer quote
        $this->mergeCart($customerQuote, $adminQuote);
    }
}
