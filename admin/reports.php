<?php
session_start();
require_once '../database.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../login.php'); exit;
}
$db = getDB();

$range  = $_GET['range'] ?? '30';
$ranges = ['7'=>'Last 7 Days','30'=>'Last 30 Days','90'=>'Last 90 Days','365'=>'This Year','all'=>'All Time'];
if (!array_key_exists($range, $ranges)) $range = '30';
$dateWhere = ($range === 'all') ? '' : "AND created_at >= DATE_SUB(NOW(), INTERVAL {$range} DAY)";
$dateWhereO = ($range === 'all') ? '' : "AND o.created_at >= DATE_SUB(NOW(), INTERVAL {$range} DAY)";

// Key metrics
$revenue     = $db->query("SELECT COALESCE(SUM(total_amount),0) as v FROM orders WHERE status!='cancelled' $dateWhere")->fetch_assoc()['v'];
$totalOrders = $db->query("SELECT COUNT(*) as v FROM orders WHERE 1 $dateWhere")->fetch_assoc()['v'];
$paidOrders  = $db->query("SELECT COUNT(*) as v FROM orders WHERE payment_status='paid' $dateWhere")->fetch_assoc()['v'];
$avgOrder    = $totalOrders > 0 ? round($revenue / $totalOrders) : 0;
$newCustomers= $db->query("SELECT COUNT(*) as v FROM users WHERE role='customer'" . ($range==='all'?'': " AND created_at >= DATE_SUB(NOW(), INTERVAL {$range} DAY)"))->fetch_assoc()['v'];

// Orders by status
$statusData = [];
$sr = $db->query("SELECT status, COUNT(*) as cnt FROM orders WHERE 1 $dateWhere GROUP BY status");
while ($row = $sr->fetch_assoc()) $statusData[$row['status']] = (int)$row['cnt'];

// Daily revenue (last 30 days for chart)
$days = [];
$dayRevenue = [];
$dayCounts  = [];
$chartDays  = min((int)($range === 'all' ? 30 : $range), 30);
for ($i = $chartDays-1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $days[] = date('M j', strtotime($d));
    $dayRevenue[$d] = 0;
    $dayCounts[$d]  = 0;
}
$dr = $db->query("SELECT DATE(created_at) as d, SUM(total_amount) as rev, COUNT(*) as cnt FROM orders WHERE status!='cancelled' AND created_at >= DATE_SUB(NOW(), INTERVAL {$chartDays} DAY) GROUP BY DATE(created_at)");
while ($row = $dr->fetch_assoc()) {
    if (isset($dayRevenue[$row['d']])) { $dayRevenue[$row['d']] = (float)$row['rev']; $dayCounts[$row['d']] = (int)$row['cnt']; }
}

// Top products
$topProducts = [];
$pr = $db->query("SELECT p.name, p.price, p.stock, SUM(oi.quantity) as units, SUM(oi.quantity*oi.price) as rev FROM order_items oi JOIN products p ON oi.product_id=p.id JOIN orders o ON oi.order_id=o.id WHERE o.status!='cancelled' $dateWhereO GROUP BY oi.product_id ORDER BY units DESC LIMIT 8");
while ($row = $pr->fetch_assoc()) $topProducts[] = $row;

// Revenue by category
$catRevenue = [];
$cr = $db->query("SELECT c.name, SUM(oi.quantity*oi.price) as rev, SUM(oi.quantity) as units FROM order_items oi JOIN products p ON oi.product_id=p.id LEFT JOIN categories c ON p.category_id=c.id JOIN orders o ON oi.order_id=o.id WHERE o.status!='cancelled' $dateWhereO GROUP BY c.id ORDER BY rev DESC");
while ($row = $cr->fetch_assoc()) $catRevenue[] = $row;

// Payment breakdown
$payData = [];
$pymr = $db->query("SELECT payment_method, COUNT(*) as cnt, SUM(total_amount) as rev FROM orders WHERE 1 $dateWhere GROUP BY payment_method");
while ($row = $pymr->fetch_assoc()) $payData[] = $row;

// Low stock alert
$lowStock = [];
$lsr = $db->query("SELECT name, stock, price FROM products ORDER BY stock ASC LIMIT 10");
while ($row = $lsr->fetch_assoc()) $lowStock[] = $row;

$statusColors = ['pending'=>'warning','processing'=>'info','shipped'=>'primary','delivered'=>'success','cancelled'=>'danger'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reports – Sajilo Bazar Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<?php include 'admin_style.php'; ?>
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="admin-content">
    <!-- Header -->
    <div class="admin-header">
        <div class="d-flex align-items-center gap-2">
            <button class="sidebar-toggle" onclick="openSidebar()" aria-label="Open menu"><i class="fas fa-bars"></i></button>
            <h5><i class="fas fa-chart-bar me-2" style="color:var(--primary)"></i>Reports</h5>
        </div>
    </div><!-- /.admin-header -->
    <div class="admin-page-body">
        <!-- Stat Cards -->
        <div class="row g-3 mb-4">
            <?php
            $stats = [
                ['Revenue',      'Rs. '.number_format($revenue),  'fa-rupee-sign','#fff3ec','#f57224'],
                ['Orders',       $totalOrders,                     'fa-receipt',   '#e8f4fd','#2196f3'],
                ['Paid Orders',  $paidOrders,                      'fa-check-circle','#e8f8e8','#28a745'],
                ['Avg. Order',   'Rs. '.number_format($avgOrder),  'fa-calculator','#f3e8ff','#9c27b0'],
                ['New Customers',$newCustomers,                    'fa-user-plus', '#fef3e2','#ff9800'],
            ];
            foreach ($stats as $s): ?>
            <div class="col-xl col-md-4 col-6">
                <div class="stat-card">
                    <div class="stat-icon mb-2" style="background:<?= $s[3] ?>;color:<?= $s[4] ?>"><i class="fas <?= $s[2] ?>"></i></div>
                    <div class="stat-value" style="font-size:20px"><?= $s[1] ?></div>
                    <div class="stat-label"><?= $s[0] ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Revenue Chart + Order Status -->
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header py-3"><i class="fas fa-chart-line me-2 text-primary"></i>Daily Revenue (Last <?= $chartDays ?> Days)</div>
                    <div class="card-body p-3"><canvas id="revenueChart" height="100"></canvas></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header py-3"><i class="fas fa-chart-pie me-2 text-warning"></i>Orders by Status</div>
                    <div class="card-body p-3">
                        <canvas id="statusChart" height="180"></canvas>
                        <div class="mt-3">
                            <?php foreach ($statusData as $s => $cnt): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-<?= $statusColors[$s] ?? 'secondary' ?>" style="font-size:11px"><?= ucfirst($s) ?></span>
                                <strong class="small"><?= $cnt ?></strong>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($statusData)): ?><p class="text-muted small text-center mt-3">No orders yet</p><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Products + Category Revenue -->
        <div class="row g-4 mb-4">
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header py-3"><i class="fas fa-trophy me-2 text-warning"></i>Top Selling Products</div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead style="background:#f8f9fa"><tr>
                                <th class="px-3 py-3">#</th><th>Product</th><th>Units</th><th>Revenue</th><th>Stock</th>
                            </tr></thead>
                            <tbody>
                            <?php if (empty($topProducts)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No sales data yet</td></tr>
                            <?php else: foreach ($topProducts as $i => $p): ?>
                            <tr>
                                <td class="px-3 py-2"><div style="width:28px;height:28px;background:var(--primary);border-radius:6px;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:12px"><?= $i+1 ?></div></td>
                                <td class="py-2 fw-bold" style="max-width:180px"><div class="text-truncate"><?= htmlspecialchars($p['name']) ?></div></td>
                                <td class="py-2"><span class="badge bg-primary"><?= $p['units'] ?></span></td>
                                <td class="py-2 fw-bold" style="color:var(--primary)">Rs. <?= number_format($p['rev']) ?></td>
                                <td class="py-2"><span class="badge <?= $p['stock']<=5?'bg-danger':'bg-success' ?>"><?= $p['stock'] ?></span></td>
                            </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card mb-4">
                    <div class="card-header py-3"><i class="fas fa-th-large me-2 text-info"></i>Revenue by Category</div>
                    <div class="card-body p-3">
                        <?php if (empty($catRevenue)): ?><p class="text-muted small text-center">No data yet</p>
                        <?php else:
                            $maxRev = max(array_column($catRevenue, 'rev'));
                            foreach ($catRevenue as $c):
                            $pct = $maxRev > 0 ? round(($c['rev']/$maxRev)*100) : 0; ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="small fw-bold"><?= htmlspecialchars($c['name'] ?? 'Uncategorized') ?></span>
                                <span class="small text-muted">Rs. <?= number_format($c['rev']) ?></span>
                            </div>
                            <div class="progress" style="height:8px;border-radius:4px">
                                <div class="progress-bar" style="width:<?= $pct ?>%;background:var(--primary);border-radius:4px"></div>
                            </div>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
                <!-- Payment Methods -->
                <div class="card">
                    <div class="card-header py-3"><i class="fas fa-credit-card me-2 text-success"></i>Payment Methods</div>
                    <div class="card-body p-3">
                        <?php if (empty($payData)): ?><p class="text-muted small text-center">No data</p>
                        <?php else: foreach ($payData as $p): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <span class="badge bg-secondary"><?= strtoupper($p['payment_method']) ?></span>
                            <div class="text-end">
                                <div class="small fw-bold">Rs. <?= number_format($p['rev']) ?></div>
                                <div class="text-muted" style="font-size:11px"><?= $p['cnt'] ?> orders</div>
                            </div>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock Alert -->
        <div class="card">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <span><i class="fas fa-exclamation-triangle me-2 text-warning"></i>Low Stock Alert</span>
                <a href="add_product.php" class="btn btn-sm btn-warning fw-bold" style="border-radius:8px;font-size:12px">Manage Products</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead style="background:#f8f9fa"><tr><th class="px-3 py-3">Product</th><th>Price</th><th>Stock</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($lowStock as $p): ?>
                    <tr>
                        <td class="px-3 py-2 fw-bold"><?= htmlspecialchars($p['name']) ?></td>
                        <td class="py-2">Rs. <?= number_format($p['price']) ?></td>
                        <td class="py-2"><strong><?= $p['stock'] ?></strong></td>
                        <td class="py-2">
                            <?php if ($p['stock'] == 0): ?>
                                <span class="badge bg-danger">Out of Stock</span>
                            <?php elseif ($p['stock'] <= 5): ?>
                                <span class="badge bg-warning text-dark">Critical</span>
                            <?php else: ?>
                                <span class="badge bg-info">Low</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Revenue Chart
const revCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode($days) ?>,
        datasets: [{
            label: 'Revenue (Rs.)',
            data: <?= json_encode(array_values($dayRevenue)) ?>,
            borderColor: '#f57224', backgroundColor: 'rgba(245,114,36,.08)',
            borderWidth: 2, pointRadius: 3, tension: 0.4, fill: true
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { callback: v => 'Rs.'+v.toLocaleString() } } } }
});

// Status Doughnut
const stCtx = document.getElementById('statusChart').getContext('2d');
const stData = <?= json_encode(array_values($statusData)) ?>;
const stLabels = <?= json_encode(array_map('ucfirst', array_keys($statusData))) ?>;
if (stData.length > 0) {
    new Chart(stCtx, {
        type: 'doughnut',
        data: {
            labels: stLabels,
            datasets: [{ data: stData, backgroundColor: ['#ffc107','#17a2b8','#007bff','#28a745','#dc3545'], borderWidth: 2 }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } } }
    });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
