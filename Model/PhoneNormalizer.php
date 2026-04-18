<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\OrderWhatsapp\Model;

class PhoneNormalizer
{
    /**
     * Best-effort E.164: uses default prefix when the number has no leading +.
     */
    public function toE164(string $raw, string $defaultPrefix): string
    {
        $t = preg_replace('/[\s\-().]/', '', trim($raw)) ?? '';
        if ($t === '') {
            return '';
        }
        if (str_starts_with($t, '+')) {
            return $t;
        }
        $prefix = trim($defaultPrefix);
        if ($prefix === '') {
            return '';
        }
        if (!str_starts_with($prefix, '+')) {
            $prefix = '+' . ltrim($prefix, '+');
        }
        if (str_starts_with($t, '0')) {
            return $prefix . substr($t, 1);
        }

        return $prefix . $t;
    }

    /**
     * WhatsApp Cloud API expects international format without + (digits only).
     */
    public function toWhatsAppDigits(string $e164): string
    {
        return preg_replace('/\D/', '', $e164) ?? '';
    }
}
