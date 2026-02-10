<?php
namespace Echopay\Payment\Controller\Payment;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Checkout\Model\Session as CheckoutSession;
use Echopay\Payment\Service\EchopayApiService;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;
use Magento\Quote\Model\QuoteManagement;
use Magento\Sales\Model\Service\OrderService;

class Callback extends Action
{
    private $checkoutSession;
    private $echopayApiService;
    private $logger;
    private $quoteManagement;
    private $orderService;

    public function __construct(
        Context $context,
        CheckoutSession $checkoutSession,
        EchopayApiService $echopayApiService,
        LoggerInterface $logger,
        QuoteManagement $quoteManagement,
        OrderService $orderService
    ) {
        parent::__construct($context);
        $this->checkoutSession = $checkoutSession;
        $this->echopayApiService = $echopayApiService;
        $this->logger = $logger;
        $this->quoteManagement = $quoteManagement;
        $this->orderService = $orderService;
    }

    public function execute()
    {
        try {
            // Get payment ID from query parameter
            $paymentLinkId = $this->getRequest()->getParam('id');
            $status = $this->getRequest()->getParam('status');

            if (!$paymentLinkId) {
                throw new LocalizedException(__('Payment link ID is missing'));
            }

            $this->logger->info('Payment callback processing', [
                'link_id' => $paymentLinkId,
                'status' => $status
            ]);

            // Get payment link status from EchoPay
            $paymentLink = $this->echopayApiService->getPaymentLink($paymentLinkId);

            $quote = $this->checkoutSession->getQuote();

            switch ($paymentLink['status']) {
                case 'SUCCESS':
                case 'INITIATED':
                    // Create order from quote
                    if ($quote->getId() && !$quote->getIsVirtual()) {
                        $quote->setIsActive(false);
                        $order = $this->quoteManagement->submit($quote);
                        
                        $this->checkoutSession->setLastOrderId($order->getId());
                        $this->checkoutSession->setLastRealOrderId($order->getRealOrderId());
                        $this->checkoutSession->setLastQuoteId($order->getQuoteId());
                        
                        $this->logger->info('Order created from payment callback', [
                            'order_id' => $order->getId(),
                            'payment_link_id' => $paymentLinkId
                        ]);
                    }
                    
                    $this->messageManager->addSuccessMessage(
                        __('Payment successful! Your order has been placed.')
                    );
                    return $this->resultRedirectFactory->create()->setPath('checkout/onepage/success');

                case 'PROCESSING':
                    $this->messageManager->addNoticeMessage(
                        __('Payment is being processed. Please wait while we confirm your payment.')
                    );
                    return $this->resultRedirectFactory->create()->setPath('checkout/onepage/success');

                case 'PENDING':
                    $this->messageManager->addNoticeMessage(
                        __('Payment is pending. Please wait for confirmation.')
                    );
                    return $this->resultRedirectFactory->create()->setPath('checkout/cart');

                case 'FAILED':
                    $this->messageManager->addErrorMessage(
                        __('Payment failed. Please try again.')
                    );
                    // Restore the quote so the customer can retry
                    $quote->setIsActive(true)->save();
                    $this->checkoutSession->replaceQuote($quote);
                    return $this->resultRedirectFactory->create()->setPath('checkout/cart');

                default:
                    $this->messageManager->addWarningMessage(
                        __('Unknown payment status. Please contact support.')
                    );
                    return $this->resultRedirectFactory->create()->setPath('checkout/cart');
            }
        } catch (LocalizedException $e) {
            $this->logger->error('Payment callback error: ' . $e->getMessage());
            $this->messageManager->addErrorMessage($e->getMessage());
            return $this->resultRedirectFactory->create()->setPath('checkout/cart');
        } catch (\Exception $e) {
            $this->logger->error('Unexpected payment callback error: ' . $e->getMessage());
            $this->messageManager->addErrorMessage(
                __('An error occurred while processing your payment. Please contact support.')
            );
            return $this->resultRedirectFactory->create()->setPath('checkout/cart');
        }
    }
}
