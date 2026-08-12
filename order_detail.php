<?php
// order_detail.php
$pageTitle = 'Order Details';
require_once 'header.php';

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$db  = getDB();
$uid = intval($_SESSION['user_id']);
$oid = intval($_GET['id'] ?? 0);

if (!$oid) { header('Location: orders.php'); exit; }

$order = $db->query("SELECT * FROM orders WHERE id=$oid AND user_id=$uid LIMIT 1")->fetch_assoc();
if (!$order) { header('Location: orders.php'); exit; }

$items = [];
$r = $db->query("SELECT oi.*, p.name, p.image FROM order_items oi JOIN products p ON oi.product_id=p.id WHERE oi.order_id=$oid");
while ($row = $r->fetch_assoc()) $items[] = $row;

$statusColors = ['pending'=>'warning','processing'=>'info','shipped'=>'primary','delivered'=>'success','cancelled'=>'danger'];
$statusSteps  = ['pending'=>1,'processing'=>2,'shipped'=>3,'delivered'=>4,'cancelled'=>0];
$currentStep  = $statusSteps[$order['status']] ?? 0;
?>

<div class="page-hero">
    <div class="container">
        <h1 class="h3 fw-bold mb-1"><i class="fas fa-receipt me-2"></i>Order #<?= str_pad($order['id'],6,'0',STR_PAD_LEFT) ?></h1>
    </div>
</div>

<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-8">

            <!-- Order Status Tracker -->
            <?php if ($order['status'] !== 'cancelled'): ?>
            <div class="card border-0 shadow-sm mb-4" style="border-radius:14px">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-shipping-fast me-2 text-primary"></i>Order Status</h6>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between position-relative order-steps">
                        <?php
                        $steps = [['label'=>'Order Placed','icon'=>'fa-check'],['label'=>'Processing','icon'=>'fa-cog'],['label'=>'Shipped','icon'=>'fa-truck'],['label'=>'Delivered','icon'=>'fa-home']];
                        foreach ($steps as $i => $step):
                        $done   = ($currentStep > $i + 1);
                        $active = ($currentStep == $i + 1);
                        ?>
                        <div class="order-step <?= $done?'done':'' ?> <?= $active?'active':'' ?>">
                            <div class="step-circle"><i class="fas <?= $step['icon'] ?>"></i></div>
                            <div class="step-label"><?= $step['label'] ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="alert alert-danger mb-4"><i class="fas fa-times-circle me-2"></i>This order has been cancelled.</div>
            <?php endif; ?>

            <!-- Order Items -->
            <div class="card border-0 shadow-sm" style="border-radius:14px">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-box me-2 text-primary"></i>Items Ordered (<?= count($items) ?>)</h6>
                </div>
                <div class="card-body p-0">
                    <?php foreach ($items as $item): ?>
                    <div class="d-flex align-items-center gap-3 p-3" style="border-bottom:1px solid #f5f5f5">
                        <?php if (!empty($item['image']) && file_exists(__DIR__ . '/' . $item['image'])): ?>
                            <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>"
                                 style="width:56px;height:56px;border-radius:8px;object-fit:cover;border:1px solid #eee;flex-shrink:0">
                        <?php else: ?>
                            <div class="cart-product-img" style="flex-shrink:0"><?= strtoupper(substr($item['name'],0,1)) ?></div>
                        <?php endif; ?>
                        <div class="flex-grow-1">
                            <a href="product.php?id=<?= $item['product_id'] ?>" class="fw-bold text-dark" style="font-size:14px"><?= htmlspecialchars($item['name']) ?></a>
                            <div class="text-muted small">Qty: <?= $item['quantity'] ?> × Rs. <?= number_format($item['price']) ?></div>
                        </div>
                        <div class="fw-bold" style="color:var(--primary)">Rs. <?= number_format($item['price'] * $item['quantity']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Summary -->
        <div class="col-lg-4">
            <div class="cart-summary mb-3">
                <h6 class="fw-bold mb-3" style="font-family:'Syne',sans-serif"><i class="fas fa-info-circle me-2 text-primary"></i>Order Summary</h6>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Order Date</span><span><?= date('M j, Y', strtotime($order['created_at'])) ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Payment Method</span><span class="badge bg-secondary"><?= $order['payment_method']==='cod'?'Cash on Delivery':'eSewa' ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Payment Status</span><span class="badge <?= $order['payment_status']==='paid'?'bg-success':($order['payment_status']==='failed'?'bg-danger':'bg-warning text-dark') ?>"><?= ucfirst($order['payment_status']) ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Order Status</span><span class="badge bg-<?= $statusColors[$order['status']] ?? 'secondary' ?>"><?= ucfirst($order['status']) ?></span></div>
                <hr>
                <div class="d-flex justify-content-between fw-bold"><span>Total Paid</span><span style="color:var(--primary)">Rs. <?= number_format($order['total_amount']) ?></span></div>
            </div>

            <div class="card border-0 shadow-sm p-3 mb-3" style="border-radius:14px">
                <h6 class="fw-bold mb-2" style="font-size:14px"><i class="fas fa-map-marker-alt me-2 text-primary"></i>Delivery Address</h6>
                <p class="text-muted small mb-0"><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>
            </div>
            <?php if (!empty($order['notes'])): ?>
            <div class="card border-0 shadow-sm p-3" style="border-radius:14px">
                <h6 class="fw-bold mb-2" style="font-size:14px"><i class="fas fa-sticky-note me-2 text-warning"></i>Delivery Notes</h6>
                <p class="text-muted small mb-0"><?= nl2br(htmlspecialchars($order['notes'])) ?></p>
            </div>
            <?php endif; ?>

            <a href="orders.php" class="btn btn-outline-secondary w-100 mt-3 fw-bold" style="border-radius:10px"><i class="fas fa-arrow-left me-2"></i>Back to Orders</a>
        </div>
    </div>
</div>

<style>
.order-steps{padding:10px 0}
.order-steps::before{content:'';position:absolute;top:24px;left:12%;right:12%;height:3px;background:#e0e0e0;z-index:0}
.order-step{text-align:center;flex:1;position:relative;z-index:1}
.step-circle{width:48px;height:48px;border-radius:50%;background:#e0e0e0;color:#999;display:flex;align-items:center;justify-content:center;font-size:16px;margin:0 auto 8px;border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.1);transition:all .3s}
.order-step.done .step-circle{background:var(--success);color:#fff}
.order-step.active .step-circle{background:var(--primary);color:#fff;box-shadow:0 4px 16px rgba(245,114,36,.4)}
.step-label{font-size:12px;font-weight:600;color:#999}
.order-step.done .step-label,.order-step.active .step-label{color:var(--secondary)}
</style>

<?php require_once 'footer.php'; ?>
