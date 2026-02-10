<?php
namespace Echopay\Payment\Model\Payment;

use Magento\Payment\Model\Method\AbstractMethod;
use Magento\Framework\Exception\LocalizedException;
use Echopay\Payment\Service\EchopayApiService;

class Echopay extends AbstractMethod
{
    protected $_code = 'echopay';
    protected $_isOffline = true;
    protected $_canUseInternal = true;
    protected $_canUseCheckout = true;
    protected $_canUseForMultishipping = true;
    protected $_canCapture = true;
    protected $_canCapturePartial = true;
    protected $_canRefund = false;
    protected $_canVoid = false;

    private $echopayApiService;

    public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Api\ExtensionAttributesFactory $extensionFactory,
        \Magento\Framework\Api\AttributeValueFactory $customAttributeFactory,
        \Magento\Payment\Helper\Data $paymentData,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Payment\Model\Method\Logger $logger,
        EchopayApiService $echopayApiService
    ) {
        parent::__construct(
            $context,
            $registry,
            $extensionFactory,
            $customAttributeFactory,
            $paymentData,
            $scopeConfig,
            $logger
        );
        $this->echopayApiService = $echopayApiService;
    }

    /**
     * Create payment link for the given order
     *
     * @param array $data
     * @return array
     * @throws LocalizedException
     */
    public function createPaymentLink($data)
    {
        return $this->echopayApiService->createPaymentLink(
            $data['amount'] ?? 0,
            $data['reference'] ?? '',
            $data['accountNumber'] ?? '',
            $data['linkType'] ?? 'echopay'
        );
    }
}
