<?php
// esewa_helper.php — eSewa v2 HMAC signature + payment verification
// Sandbox-safe: if server-to-server verify times out, signature fallback is used

require_once __DIR__ . '/esewa_config.php';

/**
 * Generate HMAC-SHA256 signature for eSewa v2 API.
 * Message format: total_amount=X,transaction_uuid=Y,product_code=Z
 */
function esewaGenerateSignature(string $message): string {
    return base64_encode(hash_hmac('sha256', $message, ESEWA_SECRET_KEY, true));
}

/**
 * Build all POST fields needed to redirect the user to eSewa payment page.
 */
function esewaGetPaymentFields(int $orderId, float $amount, string $uuid = ''): array {
    if ($uuid === '') {
        $uuid = 'SB-' . ($orderId ?: 'NEW') . '-' . time();
    }
    $total   = number_format($amount, 2, '.', '');
    $message = "total_amount={$total},transaction_uuid={$uuid},product_code=" . ESEWA_PRODUCT_CODE;

    return [
        'amount'                    => $total,
        'tax_amount'                => '0',
        'total_amount'              => $total,
        'transaction_uuid'          => $uuid,
        'product_code'              => ESEWA_PRODUCT_CODE,
        'product_service_charge'    => '0',
        'product_delivery_charge'   => '0',
        'success_url'               => ESEWA_SUCCESS_URL,
        'failure_url'               => ESEWA_FAILURE_URL,
        'signed_field_names'        => 'total_amount,transaction_uuid,product_code',
        'signature'                 => esewaGenerateSignature($message),
    ];
}

/**
 * Server-to-server payment verification with eSewa.
 * Returns true when eSewa confirms status = COMPLETE.
 * Returns false on network error — caller falls back to signature verification.
 *
 * Note: On localhost/sandbox this call may time out if the server can't reach
 * eSewa's API (firewall, proxy). The signature fallback in esewa_success.php
 * handles this case safely.
 */
function esewaVerifyPayment(string $uuid, float $amount): bool {
    $params = http_build_query([
        'product_code'     => ESEWA_PRODUCT_CODE,
        'transaction_uuid' => $uuid,
        'total_amount'     => number_format($amount, 2, '.', ''),
    ]);

    $ch = curl_init(ESEWA_VERIFY_URL . '?' . $params);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        CURLOPT_TIMEOUT        => 8,          // short timeout for localhost
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $response = curl_exec($ch);
    $curlErr  = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlErr || !$response || $httpCode < 200 || $httpCode >= 300) {
        error_log('[Sajilo Bazar] eSewa verify failed (will use sig fallback): ' . $curlErr . ' HTTP ' . $httpCode);
        return false;
    }

    $data = json_decode($response, true);
    if (!is_array($data)) return false;

    // Accept both "COMPLETE" and "complete" from sandbox
    $status = strtoupper(trim($data['status'] ?? ''));
    return $status === 'COMPLETE';
}
