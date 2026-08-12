<?php
// cart.php
$pageTitle = 'Shopping Cart';
require_once 'header.php';

// Ensure session
if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = session_id();
}

$db = getDB();
$cartItems = [];
$subtotal  = 0;

if (isset($_SESSION['user_id'])) {
    $uid = intval($_SESSION['user_id']);
    $r   = $db->query("SELECT c.id as cart_id, c.quantity, p.id, p.name, p.price, p.sale_price, p.image
                        FROM cart c JOIN products p ON c.product_id=p.id
                        WHERE c.user_id=$uid ORDER BY c.added_at DESC");
} else {
    $sid = $db->real_escape_string($_SESSION['session_id']);
    $r   = $db->query("SELECT c.id as cart_id, c.quantity, p.id, p.name, p.price, p.sale_price, p.image
                        FROM cart c JOIN products p ON c.product_id=p.id
                        WHERE c.session_id='$sid' ORDER BY c.added_at DESC");
}
while ($row = $r->fetch_assoc()) {
    $effective_price     = (!empty($row['sale_price']) && $row['sale_price'] > 0) ? $row['sale_price'] : $row['price'];
    $row['eff_price']    = $effective_price;
    $row['line_total']   = $effective_price * $row['quantity'];
    $subtotal += $row['line_total'];
    $cartItems[] = $row;
}
$shipping = ($subtotal > 0 && $subtotal < 500) ? 100 : 0;
$total = $subtotal + $shipping;
?>

<!-- Page Hero -->
<div class="page-hero">
    <div class="container">
        <h1 class="h3 mb-2"><i class="fas fa-shopping-cart me-2"></i>Shopping Cart</h1>
    </div>
</div>

<div class="container py-4">
    <?php if (empty($cartItems)): ?>
    <div class="empty-state">
        <i class="fas fa-shopping-cart d-block"></i>
        <h4>Your cart is empty</h4>
        <p class="text-muted">Add some products to your cart and come back!</p>
        <a href="index.php" class="btn btn-primary mt-2"><i class="fas fa-store me-2"></i>Continue Shopping</a>
    </div>
    <?php else: ?>
    <div class="row g-4">
        <!-- Cart Items -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm" style="border-radius:12px;overflow:hidden">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-list me-2 text-primary"></i>Cart Items (<?= count($cartItems) ?>)</h6>
                    <a href="ajax_cart.php?action=clear" class="text-danger small" onclick="return confirm('Clear all items?')">
                        <i class="fas fa-trash me-1"></i>Clear Cart
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table cart-table mb-0">
                            <thead>
                                <tr>
                                    <th style="min-width:280px">Product</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Total</th>
                                    <th>Remove</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cartItems as $item): ?>
                                <tr id="cart_row_<?= $item['cart_id'] ?>" style="transition:all .3s ease">
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <?php if (!empty($item['image']) && file_exists(__DIR__ . '/' . $item['image'])): ?>
                                                <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>"
                                                     style="width:56px;height:56px;border-radius:8px;object-fit:cover;border:1px solid #eee;flex-shrink:0">
                                            <?php else: ?>
                                                <div class="cart-product-img">
                                                    <?= strtoupper(substr($item['name'],0,1)) ?>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <a href="product.php?id=<?= $item['id'] ?>" class="fw-600 text-dark" style="font-size:14px;font-weight:600">
                                                    <?= htmlspecialchars($item['name']) ?>
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty($item['sale_price']) && $item['sale_price'] > 0): ?>
                                            <span class="fw-bold text-primary">Rs. <?= number_format($item['sale_price']) ?></span><br>
                                            <small class="text-muted text-decoration-line-through">Rs. <?= number_format($item['price']) ?></small>
                                        <?php else: ?>
                                            <span class="fw-bold text-primary">Rs. <?= number_format($item['price']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="qty-control">
                                            <button class="qty-btn" onclick="updateQty(<?= $item['cart_id'] ?>, -1)">−</button>
                                            <input type="number" class="qty-input" id="qty_<?= $item['cart_id'] ?>" value="<?= $item['quantity'] ?>" min="1" max="99" readonly>
                                            <button class="qty-btn" onclick="updateQty(<?= $item['cart_id'] ?>, 1)">+</button>
                                        </div>
                                    </td>
                                    <td>
                                        <strong class="text-primary" id="line_total_<?= $item['cart_id'] ?>">Rs. <?= number_format($item['line_total']) ?></strong>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-danger" onclick="removeCartItem(<?= $item['cart_id'] ?>)" title="Remove">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white py-3">
                    <a href="index.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                    </a>
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="col-lg-4">
            <div class="cart-summary sticky-top" style="top:80px">
                <h6 class="fw-bold mb-3" style="font-family:'Syne',sans-serif"><i class="fas fa-receipt me-2 text-primary"></i>Order Summary</h6>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Subtotal (<?= count($cartItems) ?> items)</span>
                    <strong id="cartSubtotal">Rs. <?= number_format($subtotal) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Shipping</span>
                    <span id="cartShipping" class="<?= $shipping > 0 ? 'text-danger' : 'text-success fw-bold' ?>">
                        <?= $shipping > 0 ? 'Rs. ' . number_format($shipping) : 'FREE' ?>
                    </span>
                </div>
                <div id="shippingMsg" class="alert alert-info py-2 px-3 mb-2" style="font-size:12px;border-radius:8px;<?= $shipping > 0 ? '' : 'display:none' ?>">
                    <i class="fas fa-info-circle me-1"></i>Add Rs. <?= number_format(max(0, 500 - $subtotal)) ?> more for FREE shipping!
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-3">
                    <strong>Total</strong>
                    <strong class="text-primary fs-5" id="cartTotal">Rs. <?= number_format($total) ?></strong>
                </div>

                <?php if (isset($_SESSION['user_id'])): ?>
                <a href="checkout.php" class="btn-checkout-main text-decoration-none d-block text-center">
                    <i class="fas fa-lock me-2"></i>Proceed to Checkout
                    <i class="fas fa-arrow-right ms-2"></i>
                </a>
                <?php else: ?>
                <a href="login.php?redirect=cart.php" class="btn-checkout-main text-decoration-none d-block text-center">
                    <i class="fas fa-sign-in-alt me-2"></i>Login to Checkout
                </a>
                <?php endif; ?>

                <div class="mt-3 text-center">
                    <small class="text-muted"><i class="fas fa-shield-alt me-1 text-success"></i>Secure & Encrypted Checkout</small>
                </div>
                <div class="d-flex justify-content-center gap-2 mt-2 flex-wrap">
                    <span style="font-size:11px;color:#aaa;background:#f5f5f5;padding:3px 8px;border-radius:4px"><i class="fas fa-university me-1"></i>eSewa</span>
                    <span style="font-size:11px;color:#aaa;background:#f5f5f5;padding:3px 8px;border-radius:4px"><i class="fas fa-money-bill me-1"></i>Cash on Delivery</span>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
<style>
.btn-checkout-main {
    display: block;
    width: 100%;
    padding: 16px 24px;
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color: #fff !important;
    font-weight: 700;
    font-size: 16px;
    border-radius: 14px;
    border: none;
    letter-spacing: 0.3px;
    box-shadow: 0 6px 20px rgba(var(--primary-rgb), 0.45);
    transition: all 0.25s ease;
    position: relative;
    overflow: hidden;
}
.btn-checkout-main::before {
    content: '';
    position: absolute;
    inset: 0;
    background: rgba(255,255,255,0.08);
    opacity: 0;
    transition: opacity 0.2s;
}
.btn-checkout-main:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 28px rgba(var(--primary-rgb), 0.55);
    color: #fff !important;
}
.btn-checkout-main:hover::before { opacity: 1; }
.btn-checkout-main:active {
    transform: translateY(0);
    box-shadow: 0 4px 12px rgba(var(--primary-rgb), 0.4);
}
</style>
