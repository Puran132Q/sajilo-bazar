<?php
// orders.php
session_start();
require_once 'database.php';

// Auth check BEFORE any output
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=orders.php'); exit;
}

$pageTitle = 'My Orders';
require_once 'header.php';

$db  = getDB();
$uid = intval($_SESSION['user_id']);

// Fetch orders with item count
$orders = [];
$r = $db->query("
    SELECT o.*, COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = $uid
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
while ($row = $r->fetch_assoc()) $orders[] = $row;

$statusColors = [
    'pending'    => 'warning',
    'processing' => 'info',
    'shipped'    => 'primary',
    'delivered'  => 'success',
    'cancelled'  => 'danger',
];
$statusIcons = [
    'pending'    => 'fa-clock',
    'processing' => 'fa-cog fa-spin',
    'shipped'    => 'fa-shipping-fast',
    'delivered'  => 'fa-check-circle',
    'cancelled'  => 'fa-times-circle',
];
?>

<div class="page-hero">
    <div class="container">
        <h1 class="h3 fw-bold mb-1"><i class="fas fa-box me-2"></i>My Orders</h1>
    </div>
</div>

<div class="container py-4">
    <div class="row g-4">

        <!-- Sidebar -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm" style="border-radius:14px">
                <div class="list-group list-group-flush" style="border-radius:14px;overflow:hidden">
                    <a href="profile.php" class="list-group-item list-group-item-action"><i class="fas fa-user me-2 text-primary"></i>My Profile</a>
                    <a href="orders.php" class="list-group-item list-group-item-action active" style="background:var(--primary);border-color:transparent"><i class="fas fa-box me-2"></i>My Orders</a>
                    <a href="wishlist.php" class="list-group-item list-group-item-action"><i class="fas fa-heart me-2 text-danger"></i>Wishlist</a>
                    <a href="logout.php" class="list-group-item list-group-item-action text-danger"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                </div>
            </div>
        </div>

        <!-- Orders List -->
        <div class="col-lg-9">
            <?php if (empty($orders)): ?>
            <div class="empty-state">
                <i class="fas fa-box-open d-block"></i>
                <h4>No orders yet</h4>
                <p class="text-muted">Start shopping and your orders will appear here.</p>
                <a href="index.php" class="btn btn-primary mt-2" style="background:var(--primary);border:none;border-radius:10px"><i class="fas fa-store me-2"></i>Start Shopping</a>
            </div>
            <?php else: ?>

            <!-- Summary Cards -->
            <div class="row g-3 mb-4">
                <?php
                $statusCounts = array_count_values(array_column($orders, 'status'));
                $summaries = [
                    ['label'=>'Total Orders',  'count'=>count($orders),                         'icon'=>'fa-list-alt',       'color'=>'primary'],
                    ['label'=>'Delivered',     'count'=>$statusCounts['delivered']??0,           'icon'=>'fa-check-circle',   'color'=>'success'],
                    ['label'=>'In Transit',    'count'=>($statusCounts['shipped']??0)+($statusCounts['processing']??0), 'icon'=>'fa-shipping-fast','color'=>'info'],
                    ['label'=>'Cancelled',     'count'=>$statusCounts['cancelled']??0,           'icon'=>'fa-times-circle',   'color'=>'danger'],
                ];
                foreach ($summaries as $s):
                ?>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm text-center p-3" style="border-radius:12px">
                        <i class="fas <?= $s['icon'] ?> fa-lg mb-2 text-<?= $s['color'] ?>"></i>
                        <div class="fw-bold fs-4"><?= $s['count'] ?></div>
                        <div class="text-muted" style="font-size:12px"><?= $s['label'] ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Orders Table -->
            <div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-receipt me-2 text-primary"></i>Order History (<?= count($orders) ?>)</h6>
                </div>
                <div class="table-responsive">
                    <table class="table mb-0" style="font-size:14px">
                        <thead style="background:#f8f9fa">
                            <tr>
                                <th class="px-4 py-3">Order ID</th>
                                <th class="py-3">Date</th>
                                <th class="py-3">Items</th>
                                <th class="py-3">Total</th>
                                <th class="py-3">Payment</th>
                                <th class="py-3">Status</th>
                                <th class="py-3">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr style="vertical-align:middle;border-bottom:1px solid #f0f0f0">
                                <td class="px-4 py-3 fw-bold" style="color:var(--primary)">#<?= str_pad($order['id'],6,'0',STR_PAD_LEFT) ?></td>
                                <td class="py-3 text-muted"><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
                                <td class="py-3"><?= $order['item_count'] ?> item<?= $order['item_count']!=1?'s':'' ?></td>
                                <td class="py-3 fw-bold">Rs. <?= number_format($order['total_amount']) ?></td>
                                <td class="py-3">
                                    <span class="badge" style="background:<?= $order['payment_method']==='esewa'?'#60BB46':'#6c757d' ?>">
                                        <?= strtoupper($order['payment_method']) ?>
                                    </span>
                                    <?php if (isset($order['payment_status'])): ?>
                                    <br><span class="badge <?= $order['payment_status']==='paid'?'bg-success':($order['payment_status']==='failed'?'bg-danger':'bg-warning text-dark') ?>" style="font-size:10px;margin-top:2px">
                                        <?= ucfirst($order['payment_status']) ?>
                                    </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3">
                                    <span class="badge bg-<?= $statusColors[$order['status']] ?? 'secondary' ?> d-inline-flex align-items-center gap-1">
                                        <i class="fas <?= $statusIcons[$order['status']] ?? 'fa-circle' ?>"></i>
                                        <?= ucfirst($order['status']) ?>
                                    </span>
                                </td>
                                <td class="py-3">
                                    <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-primary" style="border-radius:6px;font-size:12px">
                                        <i class="fas fa-eye me-1"></i>View
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
