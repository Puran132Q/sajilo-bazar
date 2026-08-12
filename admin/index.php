<?php
// admin/index.php — Responsive Admin Dashboard
session_start();
require_once '../database.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../login.php'); exit;
}
$db = getDB();

$totalUsers    = $db->query("SELECT COUNT(*) as c FROM users WHERE role='customer'")->fetch_assoc()['c'];
$totalProducts = $db->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
$totalOrders   = $db->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];
$totalRevenue  = $db->query("SELECT SUM(total_amount) as t FROM orders WHERE status != 'cancelled'")->fetch_assoc()['t'] ?? 0;
$pendingOrders = $db->query("SELECT COUNT(*) as c FROM orders WHERE status='pending'")->fetch_assoc()['c'];
$lowStock      = $db->query("SELECT COUNT(*) as c FROM products WHERE stock <= 5")->fetch_assoc()['c'];

$recentOrders = [];
$r = $db->query("SELECT o.*, u.name as customer FROM orders o JOIN users u ON o.user_id=u.id ORDER BY o.created_at DESC LIMIT 8");
while ($row = $r->fetch_assoc()) $recentOrders[] = $row;

$topProducts = [];
$r2 = $db->query("SELECT p.name, p.price, p.stock, SUM(oi.quantity) as sold FROM order_items oi JOIN products p ON oi.product_id=p.id GROUP BY oi.product_id ORDER BY sold DESC LIMIT 5");
while ($row = $r2->fetch_assoc()) $topProducts[] = $row;

$statusColors = ['pending'=>'warning','processing'=>'info','shipped'=>'primary','delivered'=>'success','cancelled'=>'danger'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Dashboard – Sajilo Bazar Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <?php require_once 'admin_style.php'; ?>
</head>
<body>

<?php require_once 'sidebar.php'; ?>

<!-- MAIN CONTENT -->
<div class="admin-content">

    <!-- TOP HEADER -->
    <div class="admin-header">
        <div class="d-flex align-items-center gap-2">
            <button class="sidebar-toggle" onclick="openSidebar()" aria-label="Open menu">
                <i class="fas fa-bars"></i>
            </button>
            <h5><i class="fas fa-tachometer-alt me-2" style="color:var(--primary)"></i>Dashboard</h5>
        </div>
        <div class="d-flex align-items-center gap-2 gap-sm-3">
            <span class="text-muted small d-none d-sm-inline">
                <i class="fas fa-calendar me-1"></i><?= date('M j, Y') ?>
            </span>
            <a href="../index.php" target="_blank" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;font-size:12px;white-space:nowrap">
                <i class="fas fa-external-link-alt me-1"></i><span class="d-none d-sm-inline">View </span>Store
            </a>
        </div>
    </div>

    <!-- PAGE BODY -->
    <div class="admin-page-body">

        <!-- Pending orders alert -->
        <?php if ($pendingOrders > 0): ?>
        <div class="alert alert-warning d-flex align-items-start align-items-sm-center gap-2 mb-4 flex-wrap" style="border-radius:12px;border:none">
            <i class="fas fa-exclamation-circle fa-lg flex-shrink-0 mt-1 mt-sm-0"></i>
            <span class="flex-grow-1">You have <strong><?= $pendingOrders ?> pending order<?= $pendingOrders!=1?'s':'' ?></strong> awaiting processing.</span>
            <a href="orders.php?status=pending" class="btn btn-warning btn-sm fw-bold ms-sm-auto" style="border-radius:8px;white-space:nowrap">View Orders</a>
        </div>
        <?php endif; ?>

        <!-- ── STAT CARDS ── -->
        <div class="row g-3 mb-4">
            <?php
            $stats = [
                ['label'=>'Total Revenue', 'value'=>'Rs. '.number_format($totalRevenue), 'icon'=>'fa-rupee-sign', 'bg'=>'#fff3ec', 'color'=>'#f57224', 'sub'=>'All time'],
                ['label'=>'Total Orders',  'value'=>$totalOrders,  'icon'=>'fa-receipt',  'bg'=>'#e8f4fd', 'color'=>'#2196f3', 'sub'=>"$pendingOrders pending"],
                ['label'=>'Products',      'value'=>$totalProducts,'icon'=>'fa-box',       'bg'=>'#e8f8e8', 'color'=>'#28a745', 'sub'=>"$lowStock low stock"],
                ['label'=>'Customers',     'value'=>$totalUsers,   'icon'=>'fa-users',     'bg'=>'#f3e8ff', 'color'=>'#9c27b0', 'sub'=>'Registered'],
            ];
            foreach ($stats as $s):
            ?>
            <div class="col-6 col-xl-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="stat-icon" style="background:<?= $s['bg'] ?>;color:<?= $s['color'] ?>">
                            <i class="fas <?= $s['icon'] ?>"></i>
                        </div>
                        <span class="badge" style="background:<?= $s['bg'] ?>;color:<?= $s['color'] ?>;font-size:10px">
                            <?= $s['sub'] ?>
                        </span>
                    </div>
                    <div class="stat-value"><?= $s['value'] ?></div>
                    <div class="stat-label"><?= $s['label'] ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- ── ORDERS + TOP PRODUCTS ── -->
        <div class="row g-4 mb-4">

            <!-- Recent Orders -->
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-receipt me-2 text-primary"></i>Recent Orders</span>
                        <a href="orders.php" class="btn btn-sm btn-outline-primary" style="border-radius:8px;font-size:12px">View All</a>
                    </div>

                    <!-- Desktop table -->
                    <div class="table-responsive desktop-table">
                        <table class="table table-hover mb-0">
                            <thead style="background:#f8f9fa">
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $o): ?>
                                <tr>
                                    <td class="fw-bold" style="color:var(--primary)">#<?= str_pad($o['id'],6,'0',STR_PAD_LEFT) ?></td>
                                    <td><?= htmlspecialchars($o['customer']) ?></td>
                                    <td class="fw-bold">Rs. <?= number_format($o['total_amount']) ?></td>
                                    <td><span class="badge bg-<?= $statusColors[$o['status']] ?? 'secondary' ?>"><?= ucfirst($o['status']) ?></span></td>
                                    <td class="text-muted"><?= date('M j', strtotime($o['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($recentOrders)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">No orders yet</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile cards (shown on xs/sm) -->
                    <div class="mobile-card-list p-3">
                        <?php foreach ($recentOrders as $o): ?>
                        <div class="m-data-card">
                            <div class="m-data-card-header">
                                <span class="fw-bold" style="color:var(--primary);font-size:14px">#<?= str_pad($o['id'],6,'0',STR_PAD_LEFT) ?></span>
                                <span class="badge bg-<?= $statusColors[$o['status']] ?? 'secondary' ?>"><?= ucfirst($o['status']) ?></span>
                            </div>
                            <div class="m-data-card-body">
                                <div>
                                    <div class="m-data-label">Customer</div>
                                    <div class="m-data-value"><?= htmlspecialchars($o['customer']) ?></div>
                                </div>
                                <div>
                                    <div class="m-data-label">Amount</div>
                                    <div class="m-data-value" style="color:var(--primary)">Rs. <?= number_format($o['total_amount']) ?></div>
                                </div>
                                <div>
                                    <div class="m-data-label">Date</div>
                                    <div class="m-data-value text-muted"><?= date('M j, Y', strtotime($o['created_at'])) ?></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($recentOrders)): ?>
                        <div class="text-center text-muted py-4">No orders yet</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Top Products -->
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header">
                        <i class="fas fa-trophy me-2 text-warning"></i>Best Selling Products
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($topProducts)): ?>
                        <div class="text-center text-muted p-4">No sales data yet</div>
                        <?php else: ?>
                        <?php foreach ($topProducts as $i => $p): ?>
                        <div class="d-flex align-items-center gap-3 p-3" style="border-bottom:1px solid #f5f5f5">
                            <div style="width:32px;height:32px;border-radius:8px;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-family:var(--font-head);font-size:14px;flex-shrink:0">
                                <?= $i+1 ?>
                            </div>
                            <div class="flex-grow-1 overflow-hidden">
                                <div class="fw-bold text-truncate" style="font-size:13px"><?= htmlspecialchars($p['name']) ?></div>
                                <div class="text-muted" style="font-size:11px">Stock: <?= $p['stock'] ?> left</div>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <div class="fw-bold" style="color:var(--primary);font-size:13px"><?= $p['sold'] ?> sold</div>
                                <div class="text-muted" style="font-size:11px">Rs. <?= number_format($p['price']) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── QUICK ACTIONS ── -->
        <div class="card">
            <div class="card-header"><i class="fas fa-bolt me-2 text-warning"></i>Quick Actions</div>
            <div class="card-body">
                <div class="row g-2 quick-actions-row">
                    <div class="col-6 col-sm-auto">
                        <a href="add_product.php" class="btn fw-bold w-100" style="background:var(--primary);color:#fff;border:none;border-radius:10px">
                            <i class="fas fa-plus me-2"></i>Add Product
                        </a>
                    </div>
                    <div class="col-6 col-sm-auto">
                        <a href="orders.php?status=pending" class="btn btn-outline-warning fw-bold w-100" style="border-radius:10px">
                            <i class="fas fa-clock me-2"></i>Pending Orders
                        </a>
                    </div>
                    <div class="col-6 col-sm-auto">
                        <a href="users.php" class="btn btn-outline-info fw-bold w-100" style="border-radius:10px">
                            <i class="fas fa-users me-2"></i>Customers
                        </a>
                    </div>
                    <div class="col-6 col-sm-auto">
                        <a href="../index.php" target="_blank" class="btn btn-outline-secondary fw-bold w-100" style="border-radius:10px">
                            <i class="fas fa-store me-2"></i>View Store
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /.admin-page-body -->
</div><!-- /.admin-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
