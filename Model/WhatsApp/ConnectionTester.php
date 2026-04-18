<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\OrderWhatsapp\Model\WhatsApp;

use WebSupportDesk\OrderWhatsapp\Model\Config;
use WebSupportDesk\OrderWhatsapp\Model\PhoneNormalizer;

/**
 * Validates the same way as a working Meta curl: POST /{phone-number-id}/messages with template hello_world.
 * (GET on the phone object often returns 401 with the same token that works for POST /messages.)
 */
class ConnectionTester
{
    private const GRAPH_HOST = 'https://graph.facebook.com';

    public function __construct(
        private readonly Config $config,
        private readonly PhoneNormalizer $phoneNormalizer,
        private readonly GraphHttpClient $graphHttpClient
    ) {
    }

    /**
     * @return array{success: bool, message: string, http_status: int, detail?: string, hint?: string}
     */
    public function test(?int $storeId = null): array
    {
        if (!$this->config->isWhatsAppConfigured($storeId)) {
            return [
                'success' => false,
                'message' => 'Fill Phone number ID and access token, then Save Config.',
                'http_status' => 0,
                'hint' => $this->hintSaveScope(),
            ];
        }

        $phoneNumberId = $this->config->getWhatsAppPhoneNumberId($storeId);
        $token = $this->config->getWhatsAppAccessToken($storeId);
        $version = $this->config->getWhatsAppGraphApiVersion($storeId);

        if ($token === '') {
            return [
                'success' => false,
                'message' => 'Access token is empty after save (wrong scope?).',
                'http_status' => 0,
                'hint' => $this->hintSaveScope(),
            ];
        }

        if (preg_match('/^[a-f0-9]{32}$/i', $token)) {
            return [
                'success' => false,
                'message' => 'This value looks like an App Secret (32 hex chars), not an access token.',
                'http_status' => 0,
                'hint' => $this->hintTokenSource(),
            ];
        }

        if (!ctype_digit($phoneNumberId)) {
            return [
                'success' => false,
                'message' => 'Phone number ID should be digits only (from WhatsApp → API setup).',
                'http_status' => 0,
                'hint' => 'Do not use App ID here. Copy the field named Phone number ID from the WhatsApp product.',
            ];
        }

        $rawRecipient = $this->config->getTestRecipientRaw($storeId);
        if ($rawRecipient === '') {
            $shopList = $this->config->getShopPhoneNumbersList($storeId);
            $rawRecipient = $shopList[0] ?? '';
        }
        if ($rawRecipient === '') {
            return [
                'success' => false,
                'message' => 'Set "Test recipient number" (curl "to") or at least one "Shop / staff phone number", then Save Config.',
                'http_status' => 0,
                'hint' => 'Test uses POST /messages + hello_world template (same as Meta curl).',
            ];
        }

        $prefix = $this->config->getDefaultPhonePrefix($storeId);
        $e164 = $this->phoneNormalizer->toE164($rawRecipient, $prefix);
        $toDigits = $e164 === '' ? '' : $this->phoneNormalizer->toWhatsAppDigits($e164);
        if ($toDigits === '') {
            return [
                'success' => false,
                'message' => 'Test recipient number is not a valid international number.',
                'http_status' => 0,
                'hint' => 'Use digits only after normalizing (e.g. 31628594337 or +31…).',
            ];
        }

        $url = sprintf(
            '%s/%s/%s/messages',
            self::GRAPH_HOST,
            rawurlencode($version),
            rawurlencode($phoneNumberId)
        );

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $toDigits,
            'type' => 'template',
            'template' => [
                'name' => 'hello_world',
                'language' => ['code' => 'en_US'],
            ],
        ];

        try {
            $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        } catch (\JsonException $e) {
            return [
                'success' => false,
                'message' => 'Failed to build test JSON.',
                'http_status' => 0,
            ];
        }

        $http = $this->graphHttpClient->postJson($url, $token, $json);
        if (!empty($http['curl_error'])) {
            return [
                'success' => false,
                'message' => 'HTTP error: ' . $http['curl_error'],
                'http_status' => 0,
                'hint' => 'Check PHP curl extension in the server/container.',
            ];
        }

        $status = $http['status'];
        $body = $http['body'];

        if ($status >= 200 && $status < 300) {
            $snippet = $body;
            if (strlen($snippet) > 500) {
                $snippet = substr($snippet, 0, 500) . '…';
            }

            return [
                'success' => true,
                'message' => 'Connection OK. POST /messages (hello_world) succeeded — same as your curl.',
                'http_status' => $status,
                'detail' => $snippet,
            ];
        }

        $metaMessage = '';
        $metaCode = null;
        $decoded = json_decode($body, true);
        if (is_array($decoded) && isset($decoded['error']['message'])) {
            $metaMessage = (string)$decoded['error']['message'];
            if (isset($decoded['error']['code'])) {
                $metaCode = (int)$decoded['error']['code'];
            }
        }

        $hint = $this->hintForFailure($status, $metaCode, strlen($token));

        $detail = strlen($body) > 800 ? substr($body, 0, 800) . '…' : $body;
        $message = $metaMessage !== ''
            ? 'Meta: ' . $metaMessage
            : 'Meta API error. Check Phone number ID, token, and API version.';

        return [
            'success' => false,
            'message' => $message,
            'http_status' => $status,
            'detail' => $detail,
            'hint' => $hint,
        ];
    }

    private function hintForFailure(int $httpStatus, ?int $metaCode, int $tokenLength): string
    {
        if ($httpStatus === 401 || $metaCode === 190) {
            $lengthLine = $tokenLength < 80
                ? "Token lengte: {$tokenLength} (te kort?).\n"
                : "Token lengte: {$tokenLength} — bij 401: scope/token opnieuw plakken en Save.\n";

            return "POST /messages faalde met 401.\n"
                . "1) Zelfde token als in je werkende curl?\n"
                . "2) Zelfde Phone number ID in de URL?\n"
                . "3) Magento: Save Config op hetzelfde scope als Test.\n"
                . $lengthLine;
        }

        if ($httpStatus === 404) {
            return 'Phone number ID hoort bij deze app. Controleer WhatsApp → API setup.';
        }

        return $this->hintTokenSource();
    }

    private function hintSaveScope(): string
    {
        return 'Sla waarden op op hetzelfde configuratieniveau als waar je op Test klikt (Default Config vs store view).';
    }

    private function hintTokenSource(): string
    {
        return 'Token alleen van: Meta app → WhatsApp → API setup. Nooit App Secret van Settings → Basic.';
    }
}
