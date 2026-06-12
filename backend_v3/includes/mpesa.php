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
    public function getAccessToken(): string
    {
        $credentials = base64_encode(MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET);
        $ch = curl_init($this->baseUrl . '/oauth/v1/generate?grant_type=client_credentials');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Basic ' . $credentials],
        ]);
        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);
        return $response['access_token'] ?? '';
    }

    /* ── 2. STK Push (Lipa Na M-Pesa Express) ────────────────── */
    /**
     * @param string $phone  Kenyan phone in 254 format, e.g. 254712345678
     * @param float  $amount Amount in KSh (rounded up to whole shillings)
     * @param int    $sessionId  For the AccountReference / TransactionDesc
     * @return array  Daraja response array
     */
    public function stkPush(string $phone, float $amount, int $sessionId): array
    {
        $token     = $this->getAccessToken();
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

        $ch = curl_init($this->baseUrl . '/mpesa/stkpush/v1/processrequest');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return ['error' => 'cURL error: ' . $err];
        }

        $resp = json_decode($raw, true);
        return $resp ?? ['error' => 'Invalid Daraja response'];
    }

    /* ── 3. STK Push query (poll status) ────────────────────── */
    public function stkQuery(string $checkoutRequestId): array
    {
        $token     = $this->getAccessToken();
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
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
        ]);
        $resp = json_decode(curl_exec($ch), true);
        curl_close($ch);
        return $resp ?? [];
    }

    /* ── Helper: normalise phone to 254XXXXXXXXX ────────────── */
    public static function normalisePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        }
        if (str_starts_with($phone, '+')) {
            $phone = ltrim($phone, '+');
        }
        return $phone;
    }
}
