<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\OrderWhatsapp\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public const XML_PATH_ENABLED = 'websupportdesk_orderwhatsapp/general/enabled';

    public const XML_PATH_MESSAGE_TEMPLATE = 'websupportdesk_orderwhatsapp/general/message_template';

    public const XML_PATH_DEFAULT_PHONE_PREFIX = 'websupportdesk_orderwhatsapp/general/default_phone_prefix';

    public const XML_PATH_NOTIFY_SHOP_ENABLED = 'websupportdesk_orderwhatsapp/recipients/notify_shop_enabled';

    public const XML_PATH_SHOP_PHONE_NUMBERS = 'websupportdesk_orderwhatsapp/recipients/shop_phone_numbers';

    public const XML_PATH_NOTIFY_CUSTOMER_ENABLED = 'websupportdesk_orderwhatsapp/recipients/notify_customer_enabled';

    public const XML_PATH_WHATSAPP_PHONE_NUMBER_ID = 'websupportdesk_orderwhatsapp/whatsapp/phone_number_id';

    public const XML_PATH_WHATSAPP_ACCESS_TOKEN = 'websupportdesk_orderwhatsapp/whatsapp/access_token';

    public const XML_PATH_WHATSAPP_GRAPH_API_VERSION = 'websupportdesk_orderwhatsapp/whatsapp/graph_api_version';

    public const XML_PATH_WHATSAPP_TEST_RECIPIENT = 'websupportdesk_orderwhatsapp/whatsapp/test_recipient';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        [$scopeType, $scopeCode] = $this->resolveScope($storeId);

        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, $scopeType, $scopeCode);
    }

    public function getMessageTemplate(?int $storeId = null): string
    {
        [$scopeType, $scopeCode] = $this->resolveScope($storeId);

        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_MESSAGE_TEMPLATE,
            $scopeType,
            $scopeCode
        );
    }

    public function getDefaultPhonePrefix(?int $storeId = null): string
    {
        [$scopeType, $scopeCode] = $this->resolveScope($storeId);

        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_DEFAULT_PHONE_PREFIX,
            $scopeType,
            $scopeCode
        );
    }

    public function isNotifyShopEnabled(?int $storeId = null): bool
    {
        [$scopeType, $scopeCode] = $this->resolveScope($storeId);

        return $this->scopeConfig->isSetFlag(self::XML_PATH_NOTIFY_SHOP_ENABLED, $scopeType, $scopeCode);
    }

    public function isNotifyCustomerEnabled(?int $storeId = null): bool
    {
        [$scopeType, $scopeCode] = $this->resolveScope($storeId);

        return $this->scopeConfig->isSetFlag(self::XML_PATH_NOTIFY_CUSTOMER_ENABLED, $scopeType, $scopeCode);
    }

    /**
     * Comma-separated shop numbers from configuration (raw).
     */
    public function getShopPhoneNumbersRaw(?int $storeId = null): string
    {
        [$scopeType, $scopeCode] = $this->resolveScope($storeId);

        return trim((string)$this->scopeConfig->getValue(
            self::XML_PATH_SHOP_PHONE_NUMBERS,
            $scopeType,
            $scopeCode
        ));
    }

    /**
     * @return list<string>
     */
    public function getShopPhoneNumbersList(?int $storeId = null): array
    {
        $raw = $this->getShopPhoneNumbersRaw($storeId);
        if ($raw === '') {
            return [];
        }

        $parts = preg_split('/\s*,\s*/', $raw) ?: [];
        $out = [];
        foreach ($parts as $p) {
            $t = trim((string)$p);
            if ($t !== '') {
                $out[] = $t;
            }
        }

        return $out;
    }

    public function getWhatsAppPhoneNumberId(?int $storeId = null): string
    {
        [$scopeType, $scopeCode] = $this->resolveScope($storeId);

        return trim((string)$this->scopeConfig->getValue(
            self::XML_PATH_WHATSAPP_PHONE_NUMBER_ID,
            $scopeType,
            $scopeCode
        ));
    }

    public function getWhatsAppAccessToken(?int $storeId = null): string
    {
        [$scopeType, $scopeCode] = $this->resolveScope($storeId);
        $raw = (string)$this->scopeConfig->getValue(
            self::XML_PATH_WHATSAPP_ACCESS_TOKEN,
            $scopeType,
            $scopeCode
        );

        return $this->normalizeAccessToken($raw);
    }

    /**
     * Cleans pasted tokens: BOM, quotes, "Bearer ", whitespace (Meta returns "Cannot parse" if the string is not exact).
     */
    private function normalizeAccessToken(string $raw): string
    {
        $t = trim($raw);
        if ($t === '') {
            return '';
        }
        if (str_starts_with($t, "\xEF\xBB\xBF")) {
            $t = substr($t, 3);
            $t = trim($t);
        }
        // Pasted from docs with surrounding quotes
        $t = trim($t, " \t\n\r\0\x0B\"'`«»");
        $t = (string)preg_replace('/^Bearer\s+/i', '', $t);
        $t = trim($t, " \t\n\r\0\x0B\"'`«»");
        // Zero-width / BOM remnants
        $t = (string)preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $t);
        // Remove all whitespace (newlines in middle of copy-paste)
        $t = (string)preg_replace('/\s+/', '', $t);

        return $t;
    }

    public function getWhatsAppGraphApiVersion(?int $storeId = null): string
    {
        [$scopeType, $scopeCode] = $this->resolveScope($storeId);
        $v = trim((string)$this->scopeConfig->getValue(
            self::XML_PATH_WHATSAPP_GRAPH_API_VERSION,
            $scopeType,
            $scopeCode
        ));

        return $v !== '' ? $v : 'v25.0';
    }

    public function getTestRecipientRaw(?int $storeId = null): string
    {
        [$scopeType, $scopeCode] = $this->resolveScope($storeId);

        return trim((string)$this->scopeConfig->getValue(
            self::XML_PATH_WHATSAPP_TEST_RECIPIENT,
            $scopeType,
            $scopeCode
        ));
    }

    public function isWhatsAppConfigured(?int $storeId = null): bool
    {
        return $this->getWhatsAppPhoneNumberId($storeId) !== ''
            && $this->getWhatsAppAccessToken($storeId) !== '';
    }

    /**
     * @return array{0: string, 1: int|string|null}
     */
    private function resolveScope(?int $storeId): array
    {
        if ($storeId !== null) {
            if ($storeId > 0) {
                return [ScopeInterface::SCOPE_STORE, $storeId];
            }

            return [ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null];
        }

        // null = global "Default Config" scope (admin Test without ?store= / ?website= must match Save, not admin emulated store).
        return [ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null];
    }
}
