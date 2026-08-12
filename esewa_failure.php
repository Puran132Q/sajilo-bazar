<?php
// esewa_failure.php — Payment failed/cancelled handler
// On RELOAD: reads reason from session so page still shows the correct failure message

session_start();

// Preserve cart — nothing was written to DB
unset($_SESSION['pending_esewa_order']);

// Read reason: from URL first (fresh hit), fall back to session (reload)
$reason = $_GET['reason'] ?? '';
if (empty($reason) && !empty($_SESSION['esewa_last_failure'])) {
    $reason = $_SESSION['esewa_last_failure'];
    $isReload = true;
} else {
    // Store for reload
    if (!empty($reason)) $_SESSION['esewa_last_failure'] = $reason;
    $isReload = false;
}

$msgs = [
    'incomplete'          => 'You cancelled or did not complete the payment on eSewa.',
    'verify_failed'       => 'We could not verify your payment with eSewa. If money was deducted, contact support with your eSewa transaction ID.',
    'invalid_response'    => 'No payment data received from eSewa. Please try again.',
    'decode_failed'       => 'The response from eSewa could not be read. Please try again.',
    'session_expired'     => 'Your session expired during payment. Please place your order again.',
    'uuid_mismatch'       => 'Payment reference mismatch. Please try again.',
    'not_found'           => 'No matching order found. Please try again.',
    'order_create_failed' => 'Your payment was received but we could not create your order. Contact support — you will NOT be charged twice.',
];
$msg      = $msgs[$reason] ?? 'Your payment could not be processed. Please try again.';
$isUrgent = ($reason === 'order_create_failed');

require_once __DIR__ . '/database.php';
$pageTitle = 'Payment Failed';
require_once __DIR__ . '/header.php';
?>

<div class="container py-5">
    <div class="text-center">

        <?php if ($isReload): ?>
        <!-- Reload banner -->
        <div class="alert alert-danger d-inline-flex align-items-center gap-2 mb-4 px-4 py-3"
             style="border-radius:14px;font-size:14px;font-weight:600">
            <i class="fas fa-sync-alt"></i> Page reloaded — your payment was not completed
        </div>
        <?php endif; ?>

        <div style="font-size:80px;margin-bottom:16px"><?= $isUrgent ? '⚠️' : '❌' ?></div>
        <h2 class="fw-bold mb-2 <?= $isUrgent ? 'text-warning' : 'text-danger' ?>"
            style="font-family:'Syne',sans-serif">
            <?= $isUrgent ? 'Order Not Created' : 'Payment Failed' ?>
        </h2>
        <p class="text-muted mb-4" style="max-width:500px;margin-inline:auto">
            <?= htmlspecialchars($msg) ?>
        </p>

        <?php if ($isUrgent): ?>
        <div class="alert alert-warning mx-auto mb-4" style="max-width:480px;border-radius:14px">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>Action required:</strong> Email
            <a href="mailto:support@sajilobazar.com">support@sajilobazar.com</a>
            with your eSewa transaction ID. We'll resolve this within 24 hours.
        </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm mx-auto mb-4 p-4 text-start" style="max-width:440px;border-radius:16px">
            <h6 class="fw-bold mb-3"><i class="fas fa-info-circle me-2 text-primary"></i>What happened?</h6>
            <?php if ($isUrgent): ?>
            <p class="small text-muted mb-1">✅ Your payment was received by eSewa.</p>
            <p class="small text-muted mb-1">❌ We could not save your order to our system.</p>
            <p class="small text-muted mb-0">💬 Contact support — your cart items are safe.</p>
            <?php else: ?>
            <p class="small text-muted mb-1">❌ Payment was not completed.</p>
            <p class="small text-muted mb-1">🛒 Your cart items are <strong>still saved</strong>.</p>
            <p class="small text-muted mb-0">🔄 You can try again or use Cash on Delivery.</p>
            <?php endif; ?>
        </div>

        <div class="d-flex gap-3 justify-content-center flex-wrap">
            <?php if (!$isUrgent): ?>
            <a href="checkout.php" class="btn fw-bold px-4"
               style="background:var(--primary);color:#fff;border:none;border-radius:10px">
                <i class="fas fa-redo me-2"></i>Try Again
            </a>
            <?php endif; ?>
            <a href="cart.php" class="btn btn-outline-secondary fw-bold px-4" style="border-radius:10px">
                <i class="fas fa-shopping-cart me-2"></i>Back to Cart
            </a>
            <a href="index.php" class="btn btn-outline-secondary fw-bold px-4" style="border-radius:10px">
                <i class="fas fa-home me-2"></i>Go Home
            </a>
        </div>

        <p class="mt-4 text-muted small">
            Need help?
            <a href="mailto:support@sajilobazar.com" style="color:var(--primary)">support@sajilobazar.com</a>
        </p>

    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
