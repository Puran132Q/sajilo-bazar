<?php
// admin/orders.php — with order detail modal
session_start();
require_once '../database.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../login.php'); exit;
}

$db = getDB();
$success = '';

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $oid    = intval($_POST['order_id']);
    $status = $db->real_escape_string($_POST['status']);
    $validStatuses = ['pending','processing','shipped','delivered','cancelled'];
    if (in_array($status, $validStatuses)) {
        $db->query("UPDATE orders SET status='$status' WHERE id=$oid");
        $success = "Order #".str_pad($oid,6,'0',STR_PAD_LEFT)." status updated to ".ucfirst($status).".";
    }
}

// Update payment status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['payment_status'])) {
    $oid    = intval($_POST['order_id']);
    $pstat  = $db->real_escape_string($_POST['payment_status']);
    $validPay = ['unpaid','paid','failed'];
    if (in_array($pstat, $validPay)) {
        $db->query("UPDATE orders SET payment_status='$pstat' WHERE id=$oid");
        $success = "Order #".str_pad($oid,6,'0',STR_PAD_LEFT)." payment marked as ".ucfirst($pstat).".";
    }
}

$filter = $_GET['status'] ?? '';
$where  = $filter ? "WHERE o.status='".$db->real_escape_string($filter)."'" : '';
$orders = [];
$r = $db->query("SELECT o.*, u.name as customer, u.email, u.phone, COUNT(oi.id) as item_count
                 FROM orders o
                 JOIN users u ON o.user_id=u.id
                 LEFT JOIN order_items oi ON o.id=oi.order_id
                 $where GROUP BY o.id ORDER BY o.created_at DESC");
while ($row = $r->fetch_assoc()) $orders[] = $row;

$statuses      = ['pending','processing','shipped','delivered','cancelled'];
$statusColors  = ['pending'=>'warning','processing'=>'info','shipped'=>'primary','delivered'=>'success','cancelled'=>'danger'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Orders – Admin | Sajilo Bazar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <?php include 'admin_style.php'; ?>
</head>
<body>
<?php include 'sidebar.php'; ?>

<div class="admin-content">
    <div class="admin-header">
        <div class="d-flex align-items-center gap-2">
            <button class="sidebar-toggle" onclick="openSidebar()" aria-label="Open menu"><i class="fas fa-bars"></i></button>
            <h5><i class="fas fa-receipt me-2" style="color:var(--primary)"></i>Orders</h5>
        </div>
        <div class="d-none d-sm-block">
            <a href="orders.php?status=pending" class="btn btn-sm btn-outline-warning" style="border-radius:8px;font-size:12px">
                <i class="fas fa-clock me-1"></i>Pending
            </a>
        </div>
    </div><!-- /.admin-header -->
    <div class="admin-page-body">

    <?php if ($success): ?>
    <div class="alert alert-success mb-3" style="border-radius:12px"><i class="fas fa-check-circle me-2"></i><?= $success ?></div>
    <?php endif; ?>

    <!-- Filter Tabs -->
    <div class="d-flex gap-2 mb-4 flex-wrap">
        <a href="orders.php" class="btn btn-sm <?= !$filter?'btn-dark':'btn-outline-secondary' ?>" style="border-radius:8px">All (<?= count($orders) ?>)</a>
        <?php foreach ($statuses as $s):
            $cnt = $db->query("SELECT COUNT(*) as c FROM orders WHERE status='$s'")->fetch_assoc()['c']; ?>
        <a href="orders.php?status=<?= $s ?>" class="btn btn-sm <?= $filter==$s?'btn-'.$statusColors[$s]:'btn-outline-'.$statusColors[$s] ?>" style="border-radius:8px">
            <?= ucfirst($s) ?> (<?= $cnt ?>)
        </a>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="table-responsive desktop-table">
            <table class="table table-hover mb-0" style="font-size:13px">
                <thead style="background:#f8f9fa">
                    <tr>
                        <th class="px-3 py-3">Order ID</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Method</th>
                        <th>Payment</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Update Status</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                    <tr style="vertical-align:middle">
                        <td class="px-3 py-2 fw-bold" style="color:var(--primary)">#<?= str_pad($o['id'],6,'0',STR_PAD_LEFT) ?></td>
                        <td class="py-2">
                            <div class="fw-bold small"><?= htmlspecialchars($o['customer']) ?></div>
                            <div class="text-muted" style="font-size:11px"><?= htmlspecialchars($o['email']) ?></div>
                            <?php if ($o['phone']): ?>
                            <div class="text-muted" style="font-size:11px"><i class="fas fa-phone me-1"></i><?= htmlspecialchars($o['phone']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-2 text-center"><?= $o['item_count'] ?></td>
                        <td class="py-2 fw-bold">Rs. <?= number_format($o['total_amount']) ?></td>
                        <td class="py-2">
                            <span class="badge bg-secondary"><?= strtoupper($o['payment_method']) ?></span>
                        </td>
                        <td class="py-2">
                            <?php
                            $ps = $o['payment_status'] ?? 'unpaid';
                            $psBadge = $ps==='paid' ? 'success' : ($ps==='failed' ? 'danger' : 'warning text-dark');
                            ?>
                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                <span class="badge bg-<?= $psBadge ?>"><?= ucfirst($ps) ?></span>
                                <?php if ($ps !== 'paid'): ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <input type="hidden" name="payment_status" value="paid">
                                    <button type="submit" class="btn btn-xs btn-success" style="font-size:10px;padding:2px 6px;border-radius:4px" title="Mark Paid">
                                        ✓ Paid
                                    </button>
                                </form>
                                <?php endif; ?>
                                <?php if ($ps !== 'unpaid'): ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <input type="hidden" name="payment_status" value="unpaid">
                                    <button type="submit" class="btn btn-xs btn-warning" style="font-size:10px;padding:2px 6px;border-radius:4px;color:#000" title="Mark Unpaid">
                                        ✗ Unpaid
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-2 text-muted"><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
                        <td class="py-2"><span class="badge bg-<?= $statusColors[$o['status']] ?>"><?= ucfirst($o['status']) ?></span></td>
                        <td class="py-2">
                            <form method="POST" class="d-flex gap-1">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                <select name="status" class="form-select form-select-sm" style="font-size:12px;width:120px">
                                    <?php foreach ($statuses as $s): ?>
                                    <option value="<?= $s ?>" <?= $o['status']==$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-sm btn-primary" style="background:var(--primary);border:none;border-radius:6px"><i class="fas fa-check"></i></button>
                            </form>
                        </td>
                        <td class="py-2">
                            <button class="btn btn-sm btn-outline-primary" style="border-radius:8px;font-size:12px"
                                    onclick="viewOrder(<?= $o['id'] ?>)">
                                <i class="fas fa-eye me-1"></i>View
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($orders)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-5">No orders found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <!-- Mobile order cards -->
        <div class="mobile-card-list p-3">
            <?php foreach ($orders as $o): ?>
            <div class="m-data-card">
                <div class="m-data-card-header">
                    <span class="fw-bold" style="color:var(--primary)">#<?= str_pad($o['id'],6,'0',STR_PAD_LEFT) ?></span>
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
                        <div class="m-data-label">Items</div>
                        <div class="m-data-value"><?= $o['item_count'] ?? '–' ?></div>
                    </div>
                    <div>
                        <div class="m-data-label">Date</div>
                        <div class="m-data-value text-muted"><?= date('M j', strtotime($o['created_at'])) ?></div>
                    </div>
                </div>
                <div class="mt-2 d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary flex-grow-1" style="border-radius:8px;font-size:12px"
                        onclick="loadOrderDetail(<?= $o['id'] ?>)" data-bs-toggle="modal" data-bs-target="#orderModal">
                        <i class="fas fa-eye me-1"></i>Details
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($orders)): ?>
            <div class="text-center text-muted py-4">No orders found</div>
            <?php endif; ?>
        </div>

    </div>
    </div>
</div>

<!-- Order Detail Modal -->
<div class="modal fade" id="orderDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:16px;border:none">
            <div class="modal-header" style="border-bottom:1px solid #f0f0f0">
                <h5 class="modal-title fw-bold" style="font-family:'Syne',sans-serif">
                    <i class="fas fa-receipt me-2" style="color:var(--primary)"></i>
                    Order Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="orderDetailBody">
                <div class="text-center py-5">
                    <div class="spinner-border" style="color:var(--primary)"></div>
                    <p class="mt-2 text-muted">Loading order details...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function viewOrder(orderId) {
    const modal = new bootstrap.Modal(document.getElementById('orderDetailModal'));
    const body  = document.getElementById('orderDetailBody');
    body.innerHTML = '<div class="text-center py-5"><div class="spinner-border" style="color:var(--primary)"></div><p class="mt-2 text-muted">Loading...</p></div>';
    modal.show();

    fetch('order_detail_ajax.php?id=' + orderId)
        .then(r => r.text())
        .then(html => { body.innerHTML = html; })
        .catch(() => { body.innerHTML = '<div class="alert alert-danger">Failed to load order details.</div>'; });
}
</script>
</body>
</html>
