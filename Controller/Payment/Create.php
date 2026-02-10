<?php
namespace Echopay\Payment\Controller\Payment;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Checkout\Model\Session as CheckoutSession;
use Echopay\Payment\Service\EchopayApiService;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Json\Helper\Data as JsonHelper;

class Create extends Action
{
    private $checkoutSession;
    private $echopayApiService;
    private $jsonHelper;

    public function __construct(
        Context $context,
        CheckoutSession $checkoutSession,
        EchopayApiService $echopayApiService,
        JsonHelper $jsonHelper
    ) {
        parent::__construct($context);
        $this->checkoutSession = $checkoutSession;
        $this->echopayApiService = $echopayApiService;
        $this->jsonHelper = $jsonHelper;
    }

    public function execute()
    {
        try {
            // Get the current quote
            $quote = $this->checkoutSession->getQuote();

            if (!$quote->getId()) {
                throw new LocalizedException(__('No active quote found'));
            }

            // Get order data
            $grandTotal = $quote->getGrandTotal();
            $quoteId = $quote->getId();
            $storeName = $this->_objectManager->get('Magento\Store\Model\StoreManagerInterface')->getStore()->getName();

            // Create the payment link reference
            $reference = 'Q' . str_pad($quoteId, 15, '0', STR_PAD_LEFT);
            $reference = substr($reference, 0, 16); // Ensure max 16 chars

            // Create payment link with EchoPay
            $paymentLink = $this->echopayApiService->createPaymentLink(
                $grandTotal,
                $reference,
                $quoteId,
                'echopay'
            );

            // Return success response
            $this->getResponse()->representJson(
                $this->jsonHelper->jsonEncode([
                    'success' => true,
                    'message' => 'Payment link created',
                    'paymentLink' => $paymentLink
                ])
            );
        } catch (LocalizedException $e) {
            $this->getResponse()->setHttpResponseCode(400);
            $this->getResponse()->representJson(
                $this->jsonHelper->jsonEncode([
                    'success' => false,
                    'message' => $e->getMessage()
                ])
            );
        } catch (\Exception $e) {
            $this->getResponse()->setHttpResponseCode(500);
            $this->getResponse()->representJson(
                $this->jsonHelper->jsonEncode([
                    'success' => false,
                    'message' => 'An error occurred while creating the payment link'
                ])
            );
        }
    }
}
