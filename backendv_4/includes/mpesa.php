<?php
/**
 * Daraja API — M-Pesa STK Push (Lipa Na M-Pesa Online)
 * MT. Kenya University Tutor Management System
 *
 * Docs: https://developer.safaricom.co.ke/APIs/MpesaExpressSimulate
 */

require_once __DIR__ . '/config.php';

class MpesaService
{
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = MPESA_ENV === 'live'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    /* ── 1. OAuth token ─────────────────────────────────────── */
    /**
     * Returns ['token' => '...'] on success or ['error' => '...'] on failure.
     */
    public function getAccessToken(): array
    {
        if (!defined('MPESA_CONSUMER_KEY') || MPESA_CONSUMER_KEY === 'your_consumer_key_here') {
            return ['error' => 'Daraja credentials not configured in config.php'];
        }

        $credentials = base64_encode(MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET);
        $url         = $this->baseUrl . '/oauth/v1/generate?grant_type=client_credentials';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,   // keep true in production
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Basic ' . $credentials,
                'Cache-Control: no-cache',
            ],
        ]);

        $raw      = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // cURL transport failure
        if ($raw === false) {
            return ['error' => 'cURL failed (token): ' . $curlErr];
        }

        // Daraja returned non-JSON (e.g. HTML 401 / 403 error page)
        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $plain = strip_tags($raw);
            return ['error' => "Daraja auth returned non-JSON (HTTP $httpCode): " . substr($plain, 0, 200)];
        }

        // Daraja error response
        if (empty($decoded['access_token'])) {
            $msg = $decoded['errorMessage'] ?? $decoded['error_description'] ?? json_encode($decoded);
            return ['error' => "Daraja auth failed (HTTP $httpCode): $msg"];
        }

        return ['token' => $decoded['access_token']];
    }

    /* ── 2. STK Push (Lipa Na M-Pesa Express) ────────────────── */
    /**
     * @param string $phone     Kenyan phone in 254 format, e.g. 254712345678
     * @param float  $amount    Amount in KSh (rounded up to whole shillings)
     * @param int    $sessionId For AccountReference / TransactionDesc
     * @return array  Always returns an array; has 'error' key on failure
     */
    public function stkPush(string $phone, float $amount, int $sessionId): array
    {
        // Get token — propagate errors
        $tokenResult = $this->getAccessToken();
        if (isset($tokenResult['error'])) {
            return $tokenResult;
        }
        $token = $tokenResult['token'];

        $timestamp = date('YmdHis');
        $password  = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);

        $payload = [
            'BusinessShortCode' => MPESA_SHORTCODE,
            'Password'          => $password,
            'Timestamp'         => $timestamp,
            'TransactionType'   => 'CustomerPayBillOnline',
            'Amount'            => (int) ceil($amount),
            'PartyA'            => $phone,
            'PartyB'            => MPESA_SHORTCODE,
            'PhoneNumber'       => $phone,
            'CallBackURL'       => MPESA_CALLBACK_URL,
            'AccountReference'  => 'MKU-SESSION-' . $sessionId,
            'TransactionDesc'   => 'MKU Tutor Session #' . $sessionId,
        ];

        $url = $this->baseUrl . '/mpesa/stkpush/v1/processrequest';
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
        ]);

        $raw      = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ['error' => 'cURL failed (STK push): ' . $curlErr];
        }

        $resp = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $plain = strip_tags($raw);
            return ['error' => "Daraja STK returned non-JSON (HTTP $httpCode): " . substr($plain, 0, 200)];
        }

        // Daraja-level error (e.g. wrong shortcode, wrong passkey)
        if (!empty($resp['errorCode']) || !empty($resp['ResponseCode']) && $resp['ResponseCode'] !== '0') {
            $msg = $resp['errorMessage'] ?? $resp['ResponseDescription'] ?? json_encode($resp);
            return ['error' => "Daraja STK error: $msg", 'raw' => $resp];
        }

        return $resp;
    }

    /* ── 3. STK Push query (poll status) ────────────────────── */
    public function stkQuery(string $checkoutRequestId): array
    {
        $tokenResult = $this->getAccessToken();
        if (isset($tokenResult['error'])) {
            return $tokenResult;
        }
        $token = $tokenResult['token'];

        $timestamp = date('YmdHis');
        $password  = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);

        $payload = [
            'BusinessShortCode' => MPESA_SHORTCODE,
            'Password'          => $password,
            'Timestamp'         => $timestamp,
            'CheckoutRequestID' => $checkoutRequestId,
        ];

        $ch = curl_init($this->baseUrl . '/mpesa/stkpushquery/v1/query');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
        ]);

        $raw      = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ['error' => 'cURL failed (STK query): ' . $curlErr];
        }

        $resp = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $plain = strip_tags($raw);
            return ['error' => "Daraja query returned non-JSON (HTTP $httpCode): " . substr($plain, 0, 200)];
        }

        return $resp ?? [];
    }

    /* ── Helper: normalise phone to 254XXXXXXXXX ─────────────── */
    public static function normalisePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        // 07... → 2547...
        if (strlen($phone) === 10 && str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        }
        // +254... → 254...
        if (str_starts_with($phone, '+')) {
            $phone = ltrim($phone, '+');
        }
        return $phone;
    }
}
