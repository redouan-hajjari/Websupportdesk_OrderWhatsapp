<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\OrderWhatsapp\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use WebSupportDesk\OrderWhatsapp\Model\Config;
use WebSupportDesk\OrderWhatsapp\Model\PhoneNormalizer;
use WebSupportDesk\OrderWhatsapp\Model\WhatsApp\CloudSender;

class SendOrderWhatsApp implements ObserverInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly PhoneNormalizer $phoneNormalizer,
        private readonly CloudSender $whatsAppSender,
        private readonly StoreManagerInterface $storeManager,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getOrder();
        if (!$order instanceof Order) {
            return;
        }

        $storeId = (int)$order->getStoreId();
        $incrementId = (string)$order->getIncrementId();

        $this->logger->info(
            'WebSupportDesk_OrderWhatsapp: sales_order_place_after received.',
            ['increment_id' => $incrementId, 'store_id' => $storeId]
        );

        if (!$this->config->isEnabled($storeId)) {
            $this->logger->info(
                'WebSupportDesk_OrderWhatsapp: skipped (module disabled for this store).',
                ['increment_id' => $incrementId, 'store_id' => $storeId]
            );

            return;
        }

        $prefix = $this->config->getDefaultPhonePrefix($storeId);
        $recipientDigits = [];

        if ($this->config->isNotifyShopEnabled($storeId)) {
            foreach ($this->config->getShopPhoneNumbersList($storeId) as $raw) {
                $digits = $this->normalizeToWhatsAppDigits($raw, $prefix);
                if ($digits !== '') {
                    $recipientDigits[$digits] = true;
                }
            }
        }

        if ($this->config->isNotifyCustomerEnabled($storeId)) {
            $billing = $order->getBillingAddress();
            if ($billing !== null) {
                $rawPhone = (string)$billing->getTelephone();
                $digits = $this->normalizeToWhatsAppDigits($rawPhone, $prefix);
                if ($digits !== '') {
                    $recipientDigits[$digits] = true;
                }
            }
        }

        if ($recipientDigits === []) {
            $this->logger->notice(
                'WebSupportDesk_OrderWhatsapp: no WhatsApp recipients (check shop numbers and/or customer billing phone).',
                ['increment_id' => $incrementId, 'store_id' => $storeId]
            );

            return;
        }

        $message = $this->buildMessage($order);
        if ($message === '') {
            $this->logger->notice(
                'WebSupportDesk_OrderWhatsapp: skipped (empty message template or body after placeholders).',
                ['increment_id' => $incrementId, 'store_id' => $storeId]
            );

            return;
        }

        $this->logger->info(
            'WebSupportDesk_OrderWhatsapp: sending WhatsApp to recipient(s).',
            [
                'increment_id' => $incrementId,
                'store_id' => $storeId,
                'recipient_count' => count($recipientDigits),
            ]
        );

        foreach (array_keys($recipientDigits) as $toDigits) {
            $ok = $this->whatsAppSender->sendText($toDigits, $message, $storeId);
            $this->logger->info(
                'WebSupportDesk_OrderWhatsapp: send attempt finished.',
                [
                    'increment_id' => $incrementId,
                    'store_id' => $storeId,
                    'api_accepted' => $ok,
                    'to_suffix' => $this->maskPhoneSuffix($toDigits),
                ]
            );
        }
    }

    private function maskPhoneSuffix(string $digits): string
    {
        $digits = preg_replace('/\D/', '', $digits) ?? '';

        return strlen($digits) > 4 ? '…' . substr($digits, -4) : '****';
    }

    private function normalizeToWhatsAppDigits(string $raw, string $prefix): string
    {
        $e164 = $this->phoneNormalizer->toE164(trim($raw), $prefix);

        return $e164 === '' ? '' : $this->phoneNormalizer->toWhatsAppDigits($e164);
    }

    private function buildMessage(Order $order): string
    {
        $storeId = (int)$order->getStoreId();
        $template = $this->config->getMessageTemplate($storeId);
        if ($template === '') {
            return '';
        }

        $grandTotal = $order->formatPrice((float)$order->getGrandTotal());

        $billing = $order->getBillingAddress();
        $name = trim((string)$billing?->getFirstname() . ' ' . (string)$billing?->getLastname());

        try {
            $storeName = $this->storeManager->getStore($storeId)->getName();
        } catch (\Throwable) {
            $storeName = '';
        }

        $replacements = [
            '{{increment_id}}' => (string)$order->getIncrementId(),
            '{{grand_total}}' => $grandTotal,
            '{{customer_name}}' => $name,
            '{{store_name}}' => $storeName,
            '{{shipping_address}}' => $this->formatShippingAddress($order),
            '{{shipping_method}}' => $this->formatShippingMethod($order),
            '{{items_lines}}' => $this->formatOrderItemsLines($order),
        ];

        return strtr($template, $replacements);
    }

    private function formatShippingAddress(Order $order): string
    {
        $addr = $order->getShippingAddress() ?? $order->getBillingAddress();
        if ($addr === null) {
            return '';
        }

        $lines = [];
        $street = trim(implode("\n", array_filter((array)$addr->getStreet())));
        if ($street !== '') {
            $lines[] = $street;
        }
        $cityLine = trim($addr->getPostcode() . ' ' . (string)$addr->getCity());
        if ($cityLine !== '') {
            $lines[] = $cityLine;
        }
        $region = trim((string)$addr->getRegion());
        if ($region !== '') {
            $lines[] = $region;
        }
        $country = trim((string)$addr->getCountryId());
        if ($country !== '') {
            $lines[] = $country;
        }

        return implode("\n", $lines);
    }

    private function formatShippingMethod(Order $order): string
    {
        $desc = trim((string)$order->getShippingDescription());
        if ($desc !== '') {
            return $desc;
        }

        return trim((string)$order->getShippingMethod());
    }

    private function formatOrderItemsLines(Order $order): string
    {
        $lines = [];
        foreach ($order->getAllVisibleItems() as $item) {
            $qty = (float)$item->getQtyOrdered();
            if ($qty <= 0) {
                continue;
            }
            $qtyStr = fmod($qty, 1.0) === 0.0 ? (string)(int)$qty : rtrim(rtrim(sprintf('%.4f', $qty), '0'), '.');
            $name = trim((string)$item->getName());
            $sku = trim((string)$item->getSku());
            $lines[] = sprintf('%sx %s (%s)', $qtyStr, $name, $sku);
        }

        return implode("\n", $lines);
    }
}
