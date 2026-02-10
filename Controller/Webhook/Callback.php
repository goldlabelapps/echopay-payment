<?php
namespace Echopay\Payment\Controller\Webhook;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Echopay\Payment\Service\EchopayApiService;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Json\Helper\Data as JsonHelper;
use Magento\Sales\Model\OrderFactory;
use Psr\Log\LoggerInterface;

class Callback extends Action
{
    private $echopayApiService;
    private $jsonHelper;
    private $orderFactory;
    private $logger;
    private $scopeConfig;

    public function __construct(
        Context $context,
        EchopayApiService $echopayApiService,
        JsonHelper $jsonHelper,
        OrderFactory $orderFactory,
        LoggerInterface $logger,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
    ) {
        parent::__construct($context);
        $this->echopayApiService = $echopayApiService;
        $this->jsonHelper = $jsonHelper;
        $this->orderFactory = $orderFactory;
        $this->logger = $logger;
        $this->scopeConfig = $scopeConfig;
    }

    public function execute()
    {
        try {
            // Get the raw body for signature verification
            $rawBody = file_get_contents('php://input');
            $signature = $this->getRequest()->getHeader('echopay-signature');

            // Verify webhook signature
            if (!$this->verifyWebhookSignature($rawBody, $signature)) {
                $this->logger->warning('EchoPay webhook signature verification failed');
                $this->getResponse()->setHttpResponseCode(400);
                return;
            }

            // Parse the webhook payload
            $payload = json_decode($rawBody, true);
            if (!$payload) {
                throw new LocalizedException(__('Invalid webhook payload'));
            }

            $this->logger->info('EchoPay webhook received', ['payload' => $payload]);

            // Extract payment information
            $echopayLinkId = $payload['id'] ?? null;
            $status = $payload['payment']['status'] ?? null;
            $reference = $payload['reference'] ?? null;

            if (!$echopayLinkId || !$status) {
                throw new LocalizedException(__('Missing required webhook fields'));
            }

            // Extract quote ID from reference (we stored it as "Q" + quote_id)
            $quoteId = substr($reference, 1);

            // Find and update the corresponding order
            $order = $this->orderFactory->create();
            $order->loadByIncrementId('Q' . $quoteId);

            if (!$order->getId()) {
                $this->logger->warning('Order not found for webhook', ['reference' => $reference]);
                $this->getResponse()->setHttpResponseCode(200); // Return 200 anyway
                return;
            }

            // Update order based on payment status
            switch ($status) {
                case 'SUCCESS':
                    $order->addStatusHistoryComment(
                        'EchoPay payment successful. Link ID: ' . $echopayLinkId
                    )
                    ->setIsCustomerNotified(true);
                    $order->setState('processing');
                    $order->setStatus('processing');
                    break;

                case 'PROCESSING':
                    $order->addStatusHistoryComment(
                        'EchoPay payment is processing. Link ID: ' . $echopayLinkId
                    )
                    ->setIsCustomerNotified(false);
                    break;

                case 'FAILED':
                    $order->addStatusHistoryComment(
                        'EchoPay payment failed. Link ID: ' . $echopayLinkId
                    )
                    ->setIsCustomerNotified(true);
                    $order->setState('canceled');
                    $order->setStatus('canceled');
                    break;

                case 'INITIATED':
                    $order->addStatusHistoryComment(
                        'EchoPay payment initiated (requires manual verification). Link ID: ' . $echopayLinkId
                    )
                    ->setIsCustomerNotified(true);
                    $order->setState('pending_payment');
                    $order->setStatus('pending_payment');
                    break;
            }

            $order->save();

            $this->logger->info('Order updated from webhook', [
                'order_id' => $order->getId(),
                'status' => $status
            ]);

            $this->getResponse()->setHttpResponseCode(200);
        } catch (LocalizedException $e) {
            $this->logger->error('Webhook processing error: ' . $e->getMessage());
            $this->getResponse()->setHttpResponseCode(400);
        } catch (\Exception $e) {
            $this->logger->error('Unexpected webhook error: ' . $e->getMessage());
            $this->getResponse()->setHttpResponseCode(500);
        }
    }

    /**
     * Verify webhook signature
     *
     * @param string $body
     * @param string $signature
     * @return bool
     */
    private function verifyWebhookSignature($body, $signature)
    {
        try {
            $webhookSecret = $this->scopeConfig->getValue(
                'payment/echopay/webhook_secret',
                \Magento\Store\Model\ScopeInterface::SCOPE_STORE
            );

            if (!$webhookSecret || !$signature) {
                return false;
            }

            $hmac = hash_hmac('sha256', $body, $webhookSecret, true);
            $recreatedSignature = base64_encode($hmac);

            return hash_equals($recreatedSignature, $signature);
        } catch (\Exception $e) {
            $this->logger->error('Webhook signature verification error: ' . $e->getMessage());
            return false;
        }
    }
}
