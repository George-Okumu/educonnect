<?php
/**
 * Daraja M-Pesa STK Push callback endpoint
 * POST https://yourdomain.ac.ke/api/mpesa_callback.php
 *
 * Safaricom sends a JSON body here after the customer completes or
 * cancels the STK prompt. This script records the result in the
 * `payments` table and optionally confirms the linked session.
 */

require_once __DIR__ . '/../includes/config.php';

// Read raw JSON body
$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);

// Always acknowledge receipt immediately (Safaricom expects 200 fast)
http_response_code(200);
header('Content-Type: application/json');
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);

// Bail if malformed
if (empty($body['Body']['stkCallback'])) exit;

$callback = $body['Body']['stkCallback'];
$resultCode = (int) ($callback['ResultCode'] ?? 1);
$checkoutId = $callback['CheckoutRequestID'] ?? '';
$merchantId = $callback['MerchantRequestID'] ?? '';

// Extract metadata items on success
$mpesaRef  = null;
$paidPhone = null;
$paidAt    = date('Y-m-d H:i:s');

if ($resultCode === 0 && !empty($callback['CallbackMetadata']['Item'])) {
    foreach ($callback['CallbackMetadata']['Item'] as $item) {
        if ($item['Name'] === 'MpesaReceiptNumber') $mpesaRef  = $item['Value'];
        if ($item['Name'] === 'PhoneNumber')         $paidPhone = $item['Value'];
        if ($item['Name'] === 'TransactionDate') {
            $paidAt = date('Y-m-d H:i:s', strtotime($item['Value']));
        }
    }
}

// Look up the pending payment by checkout_request_id
$stmt = db()->prepare('SELECT id, session_id FROM payments WHERE checkout_request_id = ? LIMIT 1');
$stmt->execute([$checkoutId]);
$payment = $stmt->fetch();

if (!$payment) exit; // unknown checkout — nothing to do

if ($resultCode === 0) {
    // SUCCESS — mark cleared
    db()->prepare("
        UPDATE payments
        SET status = 'Cleared', mpesa_ref = ?, paid_at = ?
        WHERE id = ?
    ")->execute([$mpesaRef, $paidAt, $payment['id']]);

    // Auto-confirm the linked session
    db()->prepare("
        UPDATE sessions SET status = 'Confirmed' WHERE id = ? AND status = 'Pending'
    ")->execute([$payment['session_id']]);
} else {
    // FAILED / CANCELLED
    db()->prepare("
        UPDATE payments SET status = 'Failed' WHERE id = ?
    ")->execute([$payment['id']]);
}

// Optionally log raw payload for debugging
$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) mkdir($logDir, 0750, true);
file_put_contents(
    $logDir . '/mpesa_' . date('Y-m-d') . '.log',
    date('[Y-m-d H:i:s] ') . $raw . PHP_EOL,
    FILE_APPEND
);
