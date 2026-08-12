<?php
session_start();
require_once '../database.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    echo '<div class="alert alert-danger">Unauthorized</div>'; exit;
}

$db  = getDB();
$oid = intval($_GET['id'] ?? 0);
if (!$oid) { echo '<div class="alert alert-danger">Invalid order ID.</div>'; exit; }

$order = $db->query(
    "SELECT o.*, u.name as customer_name, u.email, u.phone
     FROM orders o JOIN users u ON o.user_id=u.id
     WHERE o.id=$oid LIMIT 1"
)->fetch_assoc();

if (!$order) { echo '<div class="alert alert-danger">Order not found.</div>'; exit; }

$items = [];
$ir = $db->query(
    "SELECT oi.*, p.name as product_name, p.image
     FROM order_items oi JOIN products p ON oi.product_id=p.id
     WHERE oi.order_id=$oid"
);
while ($row = $ir->fetch_assoc()) $items[] = $row;

$statusColors = ['pending'=>'warning','processing'=>'info','shipped'=>'primary','delivered'=>'success','cancelled'=>'danger'];
$sc = $statusColors[$order['status']] ?? 'secondary';
?>
<!-- Customer Info -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="p-3 rounded-3" style="background:#f8f9fa">
            <h6 class="fw-bold mb-3"><i class="fas fa-user me-2" style="color:var(--primary)"></i>Customer Info</h6>
            <div class="small"><strong>Name:</strong> <?= htmlspecialchars($order['customer_name']) ?></div>
            <div class="small"><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></div>
            <div class="small"><strong>Phone:</strong> <?= htmlspecialchars($order['phone'] ?? 'N/A') ?></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="p-3 rounded-3" style="background:#f8f9fa">
            <h6 class="fw-bold mb-3"><i class="fas fa-info-circle me-2" style="color:var(--primary)"></i>Order Info</h6>
            <div class="small"><strong>Order ID:</strong> #<?= str_pad($order['id'],6,'0',STR_PAD_LEFT) ?></div>
            <div class="small"><strong>Date:</strong> <?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></div>
            <div class="small"><strong>Status:</strong> <span class="badge bg-<?= $sc ?>"><?= ucfirst($order['status']) ?></span></div>
            <div class="small"><strong>Payment:</strong> <?= strtoupper($order['payment_method']) ?>
                <span class="badge <?= $order['payment_status']==='paid'?'bg-success':($order['payment_status']==='failed'?'bg-danger':'bg-warning text-dark') ?> ms-1"><?= ucfirst($order['payment_status']) ?></span>
            </div>
            <?php if ($order['transaction_uuid']): ?>
            <div class="small text-muted mt-1"><strong>Transaction:</strong> <code><?= htmlspecialchars($order['transaction_uuid']) ?></code></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Shipping Address -->
<div class="mb-4 p-3 rounded-3" style="background:#fff3e0;border-left:4px solid var(--primary)">
    <h6 class="fw-bold mb-1"><i class="fas fa-map-marker-alt me-2" style="color:var(--primary)"></i>Shipping Address</h6>
    <p class="mb-0 small"><?= nl2br(htmlspecialchars($order['shipping_address, o.notes'] ?? 'Not provided')) ?></p>
</div>

<!-- Order Items -->
<h6 class="fw-bold mb-3"><i class="fas fa-box me-2" style="color:var(--primary)"></i>Ordered Items</h6>
<div class="table-responsive mb-3">
    <table class="table table-bordered" style="font-size:13px;border-radius:12px;overflow:hidden">
        <thead style="background:var(--primary);color:#fff">
            <tr>
                <th class="px-3 py-2">Product</th>
                <th class="text-center">Qty</th>
                <th class="text-end">Unit Price</th>
                <th class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
            <tr>
                <td class="px-3 py-2">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width:36px;height:36px;border-radius:8px;background:#f5f5f5;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;color:var(--primary);flex-shrink:0">
                            <?= strtoupper(substr($item['product_name'],0,1)) ?>
                        </div>
                        <span class="fw-bold"><?= htmlspecialchars($item['product_name']) ?></span>
                    </div>
                </td>
                <td class="text-center"><?= $item['quantity'] ?></td>
                <td class="text-end">Rs. <?= number_format($item['price']) ?></td>
                <td class="text-end fw-bold">Rs. <?= number_format($item['price'] * $item['quantity']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot style="background:#f8f9fa">
            <tr>
                <td colspan="3" class="text-end fw-bold px-3">Order Total</td>
                <td class="text-end fw-bold px-3" style="color:var(--primary);font-size:15px">Rs. <?= number_format($order['total_amount']) ?></td>
            </tr>
        </tfoot>
    </table>
</div>
