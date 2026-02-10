<?php
namespace Echopay\Payment\Service;

use Magento\Framework\HTTP\ClientInterface;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

class EchopayApiService
{
    const API_BASE_URL_DEV = 'https://dev.cloud.echopay.co.uk/v2';
    const API_BASE_URL_PROD = 'https://api.echopay.co.uk/v2';
    const ENDPOINT_TOKEN = '/token';
    const ENDPOINT_PAYMENT_LINKS = '/links';
    const TOKEN_EXPIRY_BUFFER = 300; // 5 minutes buffer

    private $httpClient;
    private $logger;
    private $scopeConfig;
    private $idToken;
    private $tokenExpiry;

    public function __construct(
        ClientInterface $httpClient,
        LoggerInterface $logger,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
    ) {
        $this->httpClient = $httpClient;
        $this->logger = $logger;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Get or create a valid ID token
     *
     * @return string
     * @throws LocalizedException
     */
    public function getIdToken()
    {
        // Check if we have a valid cached token
        if ($this->idToken && $this->tokenExpiry && time() < $this->tokenExpiry) {
            return $this->idToken;
        }

        // Create a new token
        return $this->createIdToken();
    }

    /**
     * Create a new ID token
     *
     * @return string
     * @throws LocalizedException
     */
    private function createIdToken()
    {
        try {
            $apiKey = $this->getApiKey();
            if (!$apiKey) {
                throw new LocalizedException(__('EchoPay API key is not configured'));
            }

            $url = $this->getBaseUrl() . self::ENDPOINT_TOKEN;

            $this->httpClient->setHeaders([
                'ep-api-key' => $apiKey,
                'Content-Type' => 'application/json'
            ]);

            $this->httpClient->post($url, '{}');
            $response = $this->parseResponse($this->httpClient->getBody());

            if ($response['status'] !== 'success') {
                throw new LocalizedException(__('Failed to create EchoPay token: %1', implode(', ', $response['message'] ?? ['Unknown error'])));
            }

            $this->idToken = $response['data']['idToken'];
            $this->tokenExpiry = time() + $response['data']['expiriesIn'] - self::TOKEN_EXPIRY_BUFFER;

            $this->logger->info('EchoPay ID token created successfully');

            return $this->idToken;
        } catch (\Exception $e) {
            $this->logger->error('Failed to create EchoPay token: ' . $e->getMessage());
            throw new LocalizedException(__('Failed to authenticate with EchoPay: %1', $e->getMessage()));
        }
    }

    /**
     * Create a payment link
     *
     * @param float $amount
     * @param string $reference
     * @param string $accountNumber
     * @param string $linkType
     * @return array
     * @throws LocalizedException
     */
    public function createPaymentLink($amount, $reference, $accountNumber, $linkType = 'echopay')
    {
        try {
            $idToken = $this->getIdToken();
            $url = $this->getBaseUrl() . self::ENDPOINT_PAYMENT_LINKS;

            // Validate inputs
            $amount = floatval($amount);
            if ($amount <= 0 || $amount > 25000) {
                throw new LocalizedException(__('Amount must be between 0 and £25,000'));
            }

            // Remove special characters from reference and account number
            $reference = preg_replace('/[^a-zA-Z0-9]/', '', $reference);
            $accountNumber = preg_replace('/[^a-zA-Z0-9]/', '', $accountNumber);

            if (strlen($reference) < 1 || strlen($reference) > 16) {
                throw new LocalizedException(__('Reference must be between 1-16 characters'));
            }

            if (strlen($accountNumber) < 1 || strlen($accountNumber) > 16) {
                throw new LocalizedException(__('Account number must be between 1-16 characters'));
            }

            $payload = [
                'amount' => $amount,
                'reference' => $reference,
                'accountNumber' => $accountNumber,
                'linkType' => $linkType,
                'notification' => 'api',
                'hideUntilClicked' => false
            ];

            $this->httpClient->setHeaders([
                'Authorization' => 'Bearer ' . $idToken,
                'Content-Type' => 'application/json'
            ]);

            $this->httpClient->post($url, json_encode($payload));
            $response = $this->parseResponse($this->httpClient->getBody());

            if ($response['status'] !== 'success') {
                throw new LocalizedException(__('Failed to create payment link: %1', implode(', ', $response['message'] ?? ['Unknown error'])));
            }

            $this->logger->info('Payment link created: ' . $response['data']['id']);

            return $response['data'];
        } catch (LocalizedException $e) {
            throw $e;
        } catch (\Exception $e) {
            $this->logger->error('Failed to create payment link: ' . $e->getMessage());
            throw new LocalizedException(__('Failed to create payment link: %1', $e->getMessage()));
        }
    }

    /**
     * Get payment link status
     *
     * @param string $linkId
     * @return array
     * @throws LocalizedException
     */
    public function getPaymentLink($linkId)
    {
        try {
            $idToken = $this->getIdToken();
            $url = $this->getBaseUrl() . self::ENDPOINT_PAYMENT_LINKS . '/' . $linkId;

            $this->httpClient->setHeaders([
                'Authorization' => 'Bearer ' . $idToken,
                'Content-Type' => 'application/json'
            ]);

            $this->httpClient->get($url);
            $response = $this->parseResponse($this->httpClient->getBody());

            if ($response['status'] !== 'success') {
                throw new LocalizedException(__('Failed to get payment link: %1', implode(', ', $response['message'] ?? ['Unknown error'])));
            }

            return $response['data'];
        } catch (LocalizedException $e) {
            throw $e;
        } catch (\Exception $e) {
            $this->logger->error('Failed to get payment link: ' . $e->getMessage());
            throw new LocalizedException(__('Failed to get payment link: %1', $e->getMessage()));
        }
    }

    /**
     * Get API key from config
     *
     * @return string
     */
    private function getApiKey()
    {
        return $this->scopeConfig->getValue(
            'payment/echopay/api_key',
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get environment (dev or prod)
     *
     * @return string
     */
    private function getEnvironment()
    {
        return $this->scopeConfig->getValue(
            'payment/echopay/environment',
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        ) ?? 'dev';
    }

    /**
     * Get base URL based on environment
     *
     * @return string
     */
    private function getBaseUrl()
    {
        $environment = $this->getEnvironment();
        return $environment === 'prod' ? self::API_BASE_URL_PROD : self::API_BASE_URL_DEV;
    }

    /**
     * Parse JSON response
     *
     * @param string $body
     * @return array
     * @throws LocalizedException
     */
    private function parseResponse($body)
    {
        try {
            $response = json_decode($body, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new LocalizedException(__('Invalid JSON response from EchoPay'));
            }
            return $response;
        } catch (\Exception $e) {
            throw new LocalizedException(__('Failed to parse EchoPay response: %1', $e->getMessage()));
        }
    }
}
