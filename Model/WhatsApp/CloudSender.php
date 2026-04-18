<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\OrderWhatsapp\Model\WhatsApp;

use Psr\Log\LoggerInterface;
use WebSupportDesk\OrderWhatsapp\Model\Config;

class CloudSender
{
    private const GRAPH_HOST = 'https://graph.facebook.com';

    public function __construct(
        private readonly Config $config,
        private readonly LoggerInterface $logger,
        private readonly GraphHttpClient $graphHttpClient
    ) {
    }

    /**
     * @param string $toDigits International number, digits only (no +), e.g. 31612345678
     */
    public function sendText(string $toDigits, string $body, int $storeId): bool
    {
        if (!$this->config->isWhatsAppConfigured($storeId)) {
            $this->logger->warning(
                'WebSupportDesk_OrderWhatsapp: WhatsApp Cloud API is not fully configured.',
                ['store_id' => $storeId]
            );

            return false;
        }

        if ($toDigits === '') {
            return false;
        }

        $phoneNumberId = $this->config->getWhatsAppPhoneNumberId($storeId);
        $token = $this->config->getWhatsAppAccessToken($storeId);
        $version = $this->config->getWhatsAppGraphApiVersion($storeId);

        $url = sprintf(
            '%s/%s/%s/messages',
            self::GRAPH_HOST,
            rawurlencode($version),
            rawurlencode($phoneNumberId)
        );

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $toDigits,
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body' => $body,
            ],
        ];

        try {
            $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        } catch (\JsonException $e) {
            $this->logger->error('WebSupportDesk_OrderWhatsapp: failed to encode WhatsApp payload.', ['exception' => $e]);

            return false;
        }

        $http = $this->graphHttpClient->postJson($url, $token, $json);
        if (!empty($http['curl_error'])) {
            $this->logger->error(
                'WebSupportDesk_OrderWhatsapp: WhatsApp HTTP client failed.',
                ['store_id' => $storeId, 'error' => $http['curl_error']]
            );

            return false;
        }

        $status = $http['status'];
        if ($status >= 200 && $status < 300) {
            return true;
        }

        $this->logger->error(
            'WebSupportDesk_OrderWhatsapp: WhatsApp Cloud API request failed.',
            [
                'store_id' => $storeId,
                'status' => $status,
                'response' => $http['body'],
            ]
        );

        return false;
    }
}
