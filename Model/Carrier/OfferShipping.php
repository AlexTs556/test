<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Model\Carrier;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Shipping\Model\Carrier\AbstractCarrier;
use Magento\Shipping\Model\Carrier\CarrierInterface;
use Magento\Shipping\Model\Rate\Result;
use Magento\Shipping\Model\Rate\ResultFactory;
use Magento\Quote\Model\Quote\Address\RateResult\ErrorFactory;
use Magento\Quote\Model\Quote\Address\RateResult\MethodFactory;
use Psr\Log\LoggerInterface;
use OneMoveTwo\Offer\Api\OfferRepositoryInterface;

class OfferShipping extends AbstractCarrier implements CarrierInterface
{
    /**
     * @var string
     */
    protected $_code = 'offer_shipping';

    public function __construct(
        private readonly ResultFactory $rateResultFactory,
        private readonly MethodFactory $rateMethodFactory,
        private readonly OfferRepositoryInterface $offerRepository,
        ScopeConfigInterface $scopeConfig,
        ErrorFactory $rateErrorFactory,
        LoggerInterface $logger,
        array $data = []
    ) {
        parent::__construct($scopeConfig, $rateErrorFactory, $logger, $data);
    }

    /**
     * @return array
     */
    public function getAllowedMethods(): array
    {
        return [$this->_code => $this->getConfigData('method_title')];
    }

    /**
     * @param RateRequest $request
     * @return Result|bool
     */
    public function collectRates(RateRequest $request): Result|bool
    {
        if (!$this->getConfigFlag('active')) {
            return false;
        }

        $offerShippingData = $this->getOfferShippingData($request);

        if (empty($offerShippingData)) {
            return false;
        }

        $result = $this->rateResultFactory->create();
        $method = $this->rateMethodFactory->create();

        $method->setCarrier($this->_code);
        $method->setCarrierTitle($this->getConfigData('title'));
        $method->setMethod($this->_code);
        $method->setMethodTitle($this->getConfigData('method_title'));

        $price = $offerShippingData['free_shipping'] ? 0 : $offerShippingData['price'];

        $method->setPrice($price);
        $method->setCost($price);

        $result->append($method);

        return $result;
    }

    /**
     * Get shipping data from offer
     *
     * @param RateRequest $request
     * @return array
     */
    protected function getOfferShippingData(RateRequest $request): array
    {
        $items = $request->getAllItems();
        if (empty($items)) {
            return [];
        }

        $quote = $items[0]->getQuote();
        if (!$quote || !$quote->getId()) {
            return [];
        }

        $offer = $this->offerRepository->getByQuoteId((int)$quote->getId());
        if ($offer->getShippingMethod() !== $this->_code) {
            return [];
        }

        return [
            'price' => (float)$offer->getShippingPrice(),
            'free_shipping' => (bool)$offer->getShippingFree(),
        ];
    }
}
