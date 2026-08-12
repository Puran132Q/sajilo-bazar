<?php
// checkout.php
// FIX: All logic runs BEFORE header.php is included so no "headers already sent" errors.
// eSewa redirect outputs a standalone clean HTML page and exits — header.php never loads.

session_start();
require_once 'database.php';
require_once 'esewa_config.php';

// ── Auth check (before any output) ──────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=checkout.php');
    exit;
}

$db  = getDB();
$uid = intval($_SESSION['user_id']);

// ── Buy Now: single product direct checkout ──────────────────────────────────
$buyNowId = intval($_GET['buy_now'] ?? 0);
$isBuyNow = false;

// ── Fetch cart items ─────────────────────────────────────────────────────────
$cartItems = [];
$subtotal  = 0;

if ($buyNowId) {
    $isBuyNow = true;
    $bp = $db->query("SELECT id, name, price, sale_price, image, stock FROM products WHERE id=$buyNowId AND stock>0 LIMIT 1")->fetch_assoc();
    if (!$bp) { header('Location: index.php'); exit; }
    $bp['cart_id']   = 0;
    $bp['quantity']  = 1;
    $bp['eff_price'] = !empty($bp['sale_price']) ? floatval($bp['sale_price']) : floatval($bp['price']);
    $bp['line_total']= $bp['eff_price'];
    $cartItems[]     = $bp;
    $subtotal        = $bp['line_total'];
} else {
    $r = $db->query(
        "SELECT c.id as cart_id, c.quantity,
                p.id, p.name, p.price, p.sale_price, p.image, p.stock
         FROM cart c
         JOIN products p ON c.product_id = p.id
         WHERE c.user_id = $uid"
    );
    while ($row = $r->fetch_assoc()) {
        $row['eff_price']  = !empty($row['sale_price']) ? floatval($row['sale_price']) : floatval($row['price']);
        $row['line_total'] = $row['eff_price'] * $row['quantity'];
        $subtotal         += $row['line_total'];
        $cartItems[]       = $row;
    }
}

// ── Redirect if cart is empty (before any output) ────────────────────────────
if (empty($cartItems)) {
    header('Location: cart.php');
    exit;
}

$shipping  = $subtotal < 500 ? 100 : 0;
$total     = $subtotal + $shipping;
$ESEWA_MIN = 10;

$user    = $db->query("SELECT * FROM users WHERE id=$uid LIMIT 1")->fetch_assoc();
$success = $error = '';
$orderId = null;

// ── Handle POST ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = trim($_POST['address'] ?? '');
    $notes   = trim($_POST['notes'] ?? '');
    $payment = in_array($_POST['payment'] ?? '', ['esewa', 'cod']) ? $_POST['payment'] : 'cod';

    // Validate
    if (empty($address)) {
        $error = 'Please enter a delivery address.';
    } elseif ($total <= 0) {
        $error = 'Invalid order total. Please try again.';
    } elseif ($payment === 'esewa' && $total < $ESEWA_MIN) {
        $error = "eSewa requires a minimum of Rs. {$ESEWA_MIN}. Your total is Rs. " . number_format($total) . '.';
    } else {
        // Stock check
        $stockError = '';
        foreach ($cartItems as $item) {
            if ($item['quantity'] > $item['stock']) {
                $stockError = htmlspecialchars($item['name']) . ' only has ' . $item['stock'] . ' unit(s) left in stock.';
                break;
            }
        }

        if ($stockError) {
            $error = $stockError;

        } elseif ($payment === 'esewa') {
            // ── eSewa: Save pending order in session, redirect to eSewa ─────────
            require_once 'esewa_helper.php';

            $tempUuid = 'SB-' . $uid . '-' . time();
            $_SESSION['pending_esewa_order'] = [
                'user_id'          => $uid,
                'total'            => $total,
                'address'          => $address,
                'cart_items'       => $cartItems,
                'transaction_uuid' => $tempUuid,
                'notes'            => $notes,
                'created_at'       => time(),
            ];

            $fields = esewaGetPaymentFields(0, $total, $tempUuid);

            // Output a STANDALONE clean page — do NOT use header.php here
            ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Redirecting to eSewa…</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Arial,sans-serif;background:#f0fdf4;display:flex;align-items:center;justify-content:center;min-height:100vh}
.box{background:#fff;padding:48px 40px;border-radius:20px;box-shadow:0 8px 40px rgba(0,0,0,.10);text-align:center;max-width:380px;width:90%}
.logo{background:#60BB46;color:#fff;font-weight:800;font-size:22px;padding:12px 28px;border-radius:10px;display:inline-block;margin-bottom:24px;letter-spacing:1px}
h3{color:#1a1a1a;margin-bottom:8px;font-size:18px}
p{color:#888;font-size:14px;margin-bottom:20px}
.spinner{width:40px;height:40px;border:4px solid #e5e7eb;border-top:4px solid #60BB46;border-radius:50%;animation:spin .8s linear infinite;margin:0 auto}
@keyframes spin{to{transform:rotate(360deg)}}
.note{font-size:12px;color:#bbb;margin-top:20px}
</style>
</head>
<body>
<div class="box">
    <div class="logo">eSewa</div>
    <h3>Redirecting to eSewa…</h3>
    <p>Please wait. Do not close this window.</p>
    <div class="spinner"></div>
    <p class="note">You will be redirected in a moment</p>
</div>
<form id="esewaForm" action="<?= htmlspecialchars(ESEWA_PAYMENT_URL) ?>" method="POST">
<?php foreach ($fields as $k => $v): ?>
    <input type="hidden" name="<?= htmlspecialchars($k) ?>" value="<?= htmlspecialchars($v) ?>">
<?php endforeach; ?>
</form>
<script>setTimeout(function(){ document.getElementById('esewaForm').submit(); }, 1500);</script>
</body>
</html>
<?php
            exit;

        } else {
            // ── COD: Write order atomically ──────────────────────────────────
            $db->begin_transaction();
            try {
                // FIX: payment_status must be 'unpaid' for COD (cash collected on delivery)
                $stmt = $db->prepare(
                    "INSERT INTO orders (user_id, total_amount, shipping_address, notes, payment_method, payment_status, status)
                     VALUES (?, ?, ?, ?, 'cod', 'unpaid', 'pending')"
                );
                $stmt->bind_param('idss', $uid, $total, $address, $notes);
                $stmt->execute();
                $orderId = $db->insert_id;

                foreach ($cartItems as $item) {
                    $s2 = $db->prepare(
                        "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?,?,?,?)"
                    );
                    $s2->bind_param('iiid', $orderId, $item['id'], $item['quantity'], $item['eff_price']);
                    $s2->execute();

                    $db->query(
                        "UPDATE products SET stock = stock - {$item['quantity']}
                         WHERE id = {$item['id']} AND stock >= {$item['quantity']}"
                    );
                    if ($db->affected_rows === 0) {
                        throw new Exception('Stock unavailable for: ' . $item['name']);
                    }
                }
                // Only clear cart if this was a regular cart checkout (not Buy Now)
                if (!$isBuyNow) {
                    $db->query("DELETE FROM cart WHERE user_id = $uid");
                }
                $db->commit();
                $success = 'Order placed successfully!';
            } catch (Exception $e) {
                $db->rollback();
                $error   = 'Order failed: ' . $e->getMessage() . '. Please try again.';
                $orderId = null;
            }
        }
    }
}

// ── All logic done — now include header and render page ──────────────────────
$pageTitle = 'Checkout';
require_once 'header.php';
?>

<div class="page-hero">
    <div class="container">
        <h1 class="h3 fw-bold mb-1"><i class="fas fa-credit-card me-2"></i>Checkout</h1>
    </div>
</div>

<div class="container py-4">

<?php if ($success && $orderId): ?>
<!-- ── COD Success Screen ────────────────────────────────────────────────── -->
<div class="text-center py-5">
    <div style="font-size:80px;margin-bottom:16px">🎉</div>
    <h2 class="fw-bold mb-2" style="font-family:'Syne',sans-serif;color:#16a34a">Order Placed!</h2>
    <p class="text-muted mb-4">Thank you! Your order <strong style="color:var(--primary)">#<?= str_pad($orderId,6,'0',STR_PAD_LEFT) ?></strong> has been received.</p>
    <div class="card border-0 shadow-sm mx-auto mb-4 p-4" style="max-width:420px;border-radius:16px">
        <div class="d-flex justify-content-between mb-3 pb-2 border-bottom">
            <span class="text-muted">Order ID</span><strong style="color:var(--primary)">#<?= str_pad($orderId,6,'0',STR_PAD_LEFT) ?></strong>
        </div>
        <div class="d-flex justify-content-between mb-3 pb-2 border-bottom">
            <span class="text-muted">Total</span><strong class="text-success">Rs. <?= number_format($total) ?></strong>
        </div>
        <div class="d-flex justify-content-between mb-3 pb-2 border-bottom">
            <span class="text-muted">Payment</span><span class="badge bg-warning text-dark">Cash on Delivery</span>
        </div>
        <div class="d-flex justify-content-between">
            <span class="text-muted">Payment Status</span><span class="badge bg-secondary">Unpaid (Pay on Delivery)</span>
        </div>
        <div class="d-flex justify-content-between mt-3">
            <span class="text-muted">Order Status</span><span class="badge bg-warning text-dark">Pending</span>
        </div>
    </div>
    <div class="d-flex gap-3 justify-content-center flex-wrap">
        <a href="orders.php" class="btn fw-bold px-4" style="background:var(--primary);color:#fff;border:none;border-radius:10px"><i class="fas fa-box me-2"></i>Track Order</a>
        <a href="index.php" class="btn btn-outline-secondary fw-bold px-4" style="border-radius:10px"><i class="fas fa-store me-2"></i>Continue Shopping</a>
    </div>
</div>

<?php else: ?>

<?php if ($error): ?>
<div class="alert alert-danger mb-3 d-flex align-items-center gap-2" style="border-radius:12px">
    <i class="fas fa-exclamation-circle fa-lg flex-shrink-0"></i>
    <span><?= htmlspecialchars($error) ?></span>
</div>
<?php endif; ?>

<form method="POST" id="checkoutForm">
<div class="row g-4">

    <!-- Left: Address + Payment -->
    <div class="col-lg-7">
        <!-- Delivery Address -->
        <div class="card border-0 shadow-sm mb-4" style="border-radius:14px">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-map-marker-alt me-2 text-primary"></i>Delivery Address</h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Full Name</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Phone</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" disabled>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold small">Delivery Address *</label>
                        <textarea name="address" class="form-control" rows="3"
                                  placeholder="Street, City, Province, Postal Code…"
                                  required><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold small">Notes (optional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="Landmark, special instructions…">
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Method -->
        <div class="card border-0 shadow-sm" style="border-radius:14px">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-credit-card me-2 text-primary"></i>Payment Method</h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="payment-method-option selected" for="pay_esewa">
                            <input type="radio" name="payment" id="pay_esewa" value="esewa" checked class="d-none">
                            <div class="d-flex align-items-center gap-3">
                                <div style="background:#60BB46;width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                    <i class="fas fa-wallet text-white"></i>
                                </div>
                                <div>
                                    <div class="fw-bold small">eSewa</div>
                                    <div class="text-muted" style="font-size:11px">Pay via eSewa digital wallet</div>
                                </div>
                            </div>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <label class="payment-method-option" for="pay_cod">
                            <input type="radio" name="payment" id="pay_cod" value="cod" class="d-none">
                            <div class="d-flex align-items-center gap-3">
                                <div style="background:#28a745;width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                    <i class="fas fa-money-bill-wave text-white"></i>
                                </div>
                                <div>
                                    <div class="fw-bold small">Cash on Delivery</div>
                                    <div class="text-muted" style="font-size:11px">Pay when order arrives</div>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <div id="esewa-note" class="mt-3 p-3 rounded-3" style="background:#f0fdf4;border:1px solid #86efac">
                    <div class="d-flex align-items-start gap-2">
                        <span style="font-size:18px">🔒</span>
                        <div style="font-size:13px">
                            <strong style="color:#15803d">Secure eSewa Payment</strong><br>
                            <span class="text-muted">Redirected to eSewa to pay. Your order is created <strong>only after</strong> successful payment.</span>
                        </div>
                    </div>
                </div>

                <?php if ($total < $ESEWA_MIN): ?>
                <div id="esewa-min-warn" class="alert alert-warning mt-2 py-2 small mb-0" style="display:none">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    eSewa minimum is Rs. <?= $ESEWA_MIN ?>. Your total is Rs. <?= number_format($total) ?>.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right: Order Summary -->
    <div class="col-lg-5">
        <div class="cart-summary sticky-top" style="top:80px">
            <h6 class="fw-bold mb-3" style="font-family:'Syne',sans-serif">
                <i class="fas fa-receipt me-2 text-primary"></i>Order Summary
            </h6>
            <?php foreach ($cartItems as $item): ?>
            <div class="d-flex align-items-center gap-2 mb-3 pb-2" style="border-bottom:1px solid #f0f0f0">
                <?php if (!empty($item['image']) && file_exists(__DIR__ . '/' . $item['image'])): ?>
                    <img src="<?= htmlspecialchars($item['image']) ?>" alt="" style="width:44px;height:44px;border-radius:8px;object-fit:cover;flex-shrink:0">
                <?php else: ?>
                    <div class="cart-product-img" style="width:44px;height:44px;font-size:16px;flex-shrink:0"><?= strtoupper(substr($item['name'],0,1)) ?></div>
                <?php endif; ?>
                <div class="flex-grow-1 overflow-hidden">
                    <div class="fw-bold small text-truncate"><?= htmlspecialchars($item['name']) ?></div>
                    <div class="text-muted" style="font-size:12px">Qty: <?= $item['quantity'] ?></div>
                </div>
                <div class="fw-bold small" style="color:var(--primary)">Rs. <?= number_format($item['line_total']) ?></div>
            </div>
            <?php endforeach; ?>
            <div class="d-flex justify-content-between mb-2 mt-3">
                <span class="text-muted">Subtotal</span><span>Rs. <?= number_format($subtotal) ?></span>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Shipping</span>
                <span class="<?= $shipping ? 'text-danger' : 'text-success fw-bold' ?>">
                    <?= $shipping ? 'Rs. ' . number_format($shipping) : 'FREE' ?>
                </span>
            </div>
            <hr>
            <div class="d-flex justify-content-between mb-4">
                <strong>Total</strong>
                <strong class="text-primary fs-5">Rs. <?= number_format($total) ?></strong>
            </div>
            <button type="submit" class="btn-place-order" id="placeOrderBtn">
                <span id="btnText"><i class="fas fa-shopping-bag me-2"></i>Place Order — Rs. <?= number_format($total) ?></span>
                <span id="btnSpinner" style="display:none"><i class="fas fa-spinner fa-spin me-2"></i>Processing…</span>
            </button>
            <p class="text-center mt-3 mb-0" style="font-size:12px;color:#aaa">
                <i class="fas fa-shield-alt me-1 text-success"></i>Secure checkout
            </p>
        </div>
    </div>
</div>
</form>
<?php endif; ?>
</div>

<style>
.payment-method-option{display:block;padding:14px;border:2px solid #e5e7eb;border-radius:12px;cursor:pointer;transition:all .2s}
.payment-method-option:hover,.payment-method-option.selected{border-color:var(--primary);background:#fff8f5}
#placeOrderBtn:disabled{opacity:.65;cursor:not-allowed;transform:none !important;box-shadow:none !important}
.btn-place-order {
    display: block;
    width: 100%;
    padding: 18px 24px;
    background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
    color: #fff;
    font-weight: 700;
    font-size: 17px;
    border-radius: 14px;
    border: none;
    cursor: pointer;
    letter-spacing: 0.3px;
    box-shadow: 0 6px 22px rgba(22, 163, 74, 0.40);
    transition: all 0.25s ease;
    position: relative;
    overflow: hidden;
}
.btn-place-order::before {
    content: '';
    position: absolute;
    inset: 0;
    background: rgba(255,255,255,0.10);
    opacity: 0;
    transition: opacity 0.2s;
}
.btn-place-order:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(22, 163, 74, 0.50);
}
.btn-place-order:hover:not(:disabled)::before { opacity: 1; }
.btn-place-order:active:not(:disabled) {
    transform: translateY(0);
    box-shadow: 0 4px 12px rgba(22, 163, 74, 0.35);
}
</style>
<script>
(function(){
    var radios   = document.querySelectorAll('input[name="payment"]');
    var note     = document.getElementById('esewa-note');
    var minWarn  = document.getElementById('esewa-min-warn');
    var form     = document.getElementById('checkoutForm');
    var btn      = document.getElementById('placeOrderBtn');
    var btnText  = document.getElementById('btnText');
    var btnSpin  = document.getElementById('btnSpinner');
    var TOTAL    = <?= $total ?>;
    var MIN      = <?= $ESEWA_MIN ?>;

    function updateUI(){
        var sel = document.querySelector('input[name="payment"]:checked');
        document.querySelectorAll('.payment-method-option').forEach(function(el){el.classList.remove('selected');});
        if(sel) sel.closest('.payment-method-option').classList.add('selected');
        var isEsewa = sel && sel.value === 'esewa';
        if(note) note.style.display = isEsewa ? 'block' : 'none';
        if(minWarn){
            var show = isEsewa && TOTAL < MIN;
            minWarn.style.display = show ? 'block' : 'none';
            if(btn) btn.disabled = show;
        }
    }

    radios.forEach(function(r){ r.addEventListener('change', updateUI); });
    updateUI();

    if(form && btn){
        form.addEventListener('submit', function(){
            btnText.style.display = 'none';
            btnSpin.style.display = 'inline';
            btn.disabled = true;
        });
    }
})();
</script>

<?php require_once 'footer.php'; ?>
