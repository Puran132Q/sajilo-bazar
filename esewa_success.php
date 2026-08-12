<?php
// esewa_success.php — Payment verified → order written → success page shown
// On RELOAD: session key 'esewa_paid_order' persists so page still shows success

session_start();
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/esewa_helper.php';

$db = getDB();

// ── If user reloads the success page, re-show from session ───────────────────
if (isset($_SESSION['esewa_paid_order']) && empty($_GET['data'])) {
    $orderId = (int)$_SESSION['esewa_paid_order'];
    $order   = $db->query("SELECT * FROM orders WHERE id=$orderId LIMIT 1")->fetch_assoc();
    if ($order && $order['payment_status'] === 'paid') {
        show_success_page($db, $orderId, 'reload');
    }
}

// ── 1. Decode eSewa callback ?data= ──────────────────────────────────────────
$encodedData = $_GET['data'] ?? '';
if (empty($encodedData)) {
    redirect_fail('invalid_response');
}

$decoded = json_decode(base64_decode($encodedData), true);
if (!$decoded || !is_array($decoded)) {
    redirect_fail('decode_failed');
}

$uuid            = trim($decoded['transaction_uuid'] ?? '');
$esewaStatus     = strtoupper(trim($decoded['status'] ?? ''));
$transactionCode = trim($decoded['transaction_code'] ?? '');
$signedFields    = trim($decoded['signed_field_names'] ?? '');
$esewaSignature  = trim($decoded['signature'] ?? '');

if (empty($uuid) || $esewaStatus !== 'COMPLETE') {
    redirect_fail('incomplete');
}

// ── 2. Duplicate callback — already paid ─────────────────────────────────────
$uuidSafe = $db->real_escape_string($uuid);
$existing = $db->query("SELECT id, payment_status FROM orders WHERE transaction_uuid='$uuidSafe' LIMIT 1")->fetch_assoc();
if ($existing && $existing['payment_status'] === 'paid') {
    $_SESSION['esewa_paid_order'] = (int)$existing['id'];
    show_success_page($db, (int)$existing['id'], 'duplicate');
}

// ── 3. Pending order from session ────────────────────────────────────────────
$pending = $_SESSION['pending_esewa_order'] ?? null;
if (!$pending) {
    redirect_fail('session_expired');
}
if ($pending['transaction_uuid'] !== $uuid) {
    redirect_fail('uuid_mismatch');
}

$uid       = (int)$pending['user_id'];
$total     = (float)$pending['total'];
$address   = $pending['address'];
$notes     = $pending['notes'] ?? '';
$cartItems = $pending['cart_items'];

// ── 4. Signature check (client-side fallback) ─────────────────────────────────
$verifiedBySignature = false;
if (!empty($signedFields) && !empty($esewaSignature)) {
    $parts = [];
    foreach (explode(',', $signedFields) as $fn) {
        $fn = trim($fn);
        if (isset($decoded[$fn])) $parts[] = $fn . '=' . $decoded[$fn];
    }
    $expectedSig = base64_encode(hash_hmac('sha256', implode(',', $parts), ESEWA_SECRET_KEY, true));
    $verifiedBySignature = hash_equals($expectedSig, $esewaSignature);
}

// ── 5. Server-to-server verification ─────────────────────────────────────────
$serverVerified = esewaVerifyPayment($uuid, $total);

if (!$serverVerified && !$verifiedBySignature) {
    unset($_SESSION['pending_esewa_order']);
    redirect_fail('verify_failed');
}

// ── 6. Write order atomically ─────────────────────────────────────────────────
$db->begin_transaction();
try {
    $stmt = $db->prepare(
        "INSERT INTO orders (user_id, total_amount, shipping_address, notes, payment_method, payment_status, status, transaction_uuid, esewa_ref_id)
         VALUES (?, ?, ?, ?, 'esewa', 'paid', 'processing', ?, ?)"
    );
    $stmt->bind_param('idssss', $uid, $total, $address, $notes, $uuid, $transactionCode);
    $stmt->execute();
    $orderId = (int)$db->insert_id;

    foreach ($cartItems as $item) {
        $itemId = (int)$item['id'];
        $qty    = (int)$item['quantity'];
        $price  = (float)($item['eff_price'] ?? $item['price']);
        $s2 = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?,?,?,?)");
        $s2->bind_param('iiid', $orderId, $itemId, $qty, $price);
        $s2->execute();
        $db->query("UPDATE products SET stock = stock - $qty WHERE id = $itemId AND stock >= $qty");
        if ($db->affected_rows === 0) {
            throw new Exception('Stock unavailable for: ' . htmlspecialchars($item['name']));
        }
    }

    $db->query("DELETE FROM cart WHERE user_id = $uid");
    $db->commit();
    unset($_SESSION['pending_esewa_order']);

    // ── Store order ID in session so reload still shows success ──────────────
    $_SESSION['esewa_paid_order'] = $orderId;

    show_success_page($db, $orderId, 'fresh');

} catch (Exception $e) {
    $db->rollback();
    error_log('[Sajilo Bazar] eSewa order create failed UUID=' . $uuid . ': ' . $e->getMessage());
    redirect_fail('order_create_failed');
}

// ── Helpers ───────────────────────────────────────────────────────────────────

function redirect_fail(string $reason): void {
    // Store failure reason in session so reload still shows failure
    $_SESSION['esewa_last_failure'] = $reason;
    header('Location: esewa_failure.php?reason=' . urlencode($reason));
    exit;
}

function show_success_page($db, int $orderId, string $context = 'fresh'): void {
    $order = $db->query("SELECT * FROM orders WHERE id=$orderId LIMIT 1")->fetch_assoc();
    $GLOBALS['pageTitle'] = 'Payment Successful';
    require_once __DIR__ . '/header.php';
?>
<div class="container py-5">
    <div class="text-center">

        <?php if ($context === 'reload'): ?>
        <!-- Reload banner -->
        <div class="alert alert-success d-inline-flex align-items-center gap-2 mb-4 px-4 py-3"
             style="border-radius:14px;font-size:14px;font-weight:600">
            <i class="fas fa-sync-alt"></i> Page reloaded — your payment is still confirmed ✓
        </div>
        <?php endif; ?>

        <div style="font-size:80px;margin-bottom:16px">✅</div>
        <h2 class="fw-bold mb-2" style="color:#16a34a;font-family:'Syne',sans-serif">Payment Successful!</h2>
        <p class="text-muted mb-4">Your eSewa payment was verified and your order is confirmed.</p>

        <div class="card border-0 shadow-sm mx-auto p-4 mb-4" style="max-width:440px;border-radius:16px">
            <div class="d-flex justify-content-between mb-3 pb-2 border-bottom">
                <span class="text-muted">Order ID</span>
                <strong style="color:var(--primary)">#<?= str_pad($orderId,6,'0',STR_PAD_LEFT) ?></strong>
            </div>
            <div class="d-flex justify-content-between mb-3 pb-2 border-bottom">
                <span class="text-muted">Amount Paid</span>
                <strong class="text-success">Rs. <?= number_format($order['total_amount']) ?></strong>
            </div>
            <div class="d-flex justify-content-between mb-3 pb-2 border-bottom">
                <span class="text-muted">Payment</span>
                <span class="badge" style="background:#60BB46;font-size:12px">eSewa ✓ Verified</span>
            </div>
            <?php if (!empty($order['esewa_ref_id'])): ?>
            <div class="d-flex justify-content-between mb-3 pb-2 border-bottom">
                <span class="text-muted">eSewa Ref</span>
                <code style="font-size:12px"><?= htmlspecialchars($order['esewa_ref_id']) ?></code>
            </div>
            <?php endif; ?>
            <div class="d-flex justify-content-between mb-3 pb-2 border-bottom">
                <span class="text-muted">Order Status</span>
                <span class="badge bg-info">Processing</span>
            </div>
            <div class="d-flex justify-content-between">
                <span class="text-muted">Date</span>
                <span class="text-muted small"><?= date('M j, Y h:i A', strtotime($order['created_at'])) ?></span>
            </div>
        </div>

        <div class="d-flex gap-3 justify-content-center flex-wrap">
            <a href="orders.php" class="btn fw-bold px-4"
               style="background:var(--primary);color:#fff;border:none;border-radius:10px">
                <i class="fas fa-box me-2"></i>Track My Order
            </a>
            <a href="index.php" class="btn btn-outline-secondary fw-bold px-4" style="border-radius:10px">
                <i class="fas fa-store me-2"></i>Continue Shopping
            </a>
        </div>

    </div>
</div>
<?php
    require_once __DIR__ . '/footer.php';
    exit;
}
