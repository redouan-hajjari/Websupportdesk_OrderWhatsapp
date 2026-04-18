<?php

/**
 * Minimal POST JSON using PHP curl — matches CLI curl behavior (Magento Curl wrapper can mangle headers/body).
 *
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\OrderWhatsapp\Model\WhatsApp;

class GraphHttpClient
{
    /**
     * @return array{status: int, body: string, curl_error?: string}
     */
    public function postJson(string $url, string $bearerToken, string $jsonBody): array
    {
        if (!function_exists('curl_init')) {
            return ['status' => 0, 'body' => '', 'curl_error' => 'PHP curl extension is not enabled.'];
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return ['status' => 0, 'body' => '', 'curl_error' => 'curl_init failed'];
        }

        $headers = [
            'Authorization: Bearer ' . $bearerToken,
            'Content-Type: application/json',
        ];

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $jsonBody,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
        ]);

        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            return ['status' => $status, 'body' => '', 'curl_error' => $err !== '' ? $err : 'curl_exec failed'];
        }

        return ['status' => $status, 'body' => (string)$body];
    }
}
