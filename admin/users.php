<?php
// admin/users.php
session_start();
require_once '../database.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../login.php'); exit;
}
$db    = getDB();
$users = [];
$r     = $db->query("SELECT u.*, COUNT(o.id) as order_count, COALESCE(SUM(o.total_amount),0) as total_spent FROM users u LEFT JOIN orders o ON u.id=o.user_id GROUP BY u.id ORDER BY u.created_at DESC");
while ($row = $r->fetch_assoc()) $users[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Customers – Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root{--primary:#f57224;--secondary:#1a1a2e}
        body{font-family:'DM Sans',sans-serif;background:#f4f6fa}
        .admin-sidebar{width:240px;background:var(--secondary);min-height:100vh;position:fixed;top:0;left:0;display:flex;flex-direction:column}
        .admin-logo{padding:20px;border-bottom:1px solid rgba(255,255,255,.1);color:#fff;font-family:'Syne',sans-serif;font-size:18px;font-weight:800;display:flex;align-items:center;gap:10px}
        .admin-logo i{color:var(--primary)}
        .admin-nav{padding:16px 0;flex:1;overflow-y:auto}
        .admin-nav a{display:flex;align-items:center;gap:10px;padding:11px 20px;color:rgba(255,255,255,.7);font-size:14px;text-decoration:none;transition:all .2s;border-left:3px solid transparent}
        .admin-nav a:hover,.admin-nav a.active{color:#fff;background:rgba(255,255,255,.07);border-left-color:var(--primary)}
        .admin-content{margin-left:240px;padding:28px}
        .card{border:none;border-radius:14px;box-shadow:0 2px 16px rgba(0,0,0,.06)}
        .card-header{background:#fff;border-bottom:1px solid #f0f0f0;font-weight:700;font-family:'Syne',sans-serif}
    </style>
</head>
<body>
<div class="admin-sidebar">
    <div class="admin-logo"><i class="fas fa-shopping-bag"></i>Sajilo Bazar</div>
    <nav class="admin-nav">
        <a href="index.php"><i class="fas fa-tachometer-alt"></i>Dashboard</a>
        <a href="add_product.php"><i class="fas fa-box"></i>Products</a>
        <a href="orders.php"><i class="fas fa-receipt"></i>Orders</a>
        <a href="users.php" class="active"><i class="fas fa-users"></i>Customers</a>
        <a href="admin_categories.php"><i class="fas fa-th-large"></i>Categories</a>
        <a href="reports.php"><i class="fas fa-chart-bar"></i>Reports</a>
        <a href="settings.php"><i class="fas fa-cog"></i>Settings</a>
    </nav>
        <div style="padding:14px 16px;border-top:1px solid rgba(255,255,255,.1)">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
            <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;color:#fff;flex-shrink:0">
                <?= strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)) ?>
            </div>
            <div style="overflow:hidden">
                <div style="color:#fff;font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:140px">
                    <?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?>
                </div>
                <div style="color:rgba(255,255,255,.4);font-size:11px">Administrator</div>
            </div>
        </div>
        <a href="../logout.php"
           style="display:flex;align-items:center;gap:8px;padding:9px 14px;border-radius:8px;background:rgba(220,53,69,.15);color:#ff6b6b;text-decoration:none;font-size:13px;font-weight:600;transition:all .2s"
           onmouseover="this.style.background='rgba(220,53,69,.3)'"
           onmouseout="this.style.background='rgba(220,53,69,.15)'">
            <i class="fas fa-sign-out-alt"></i>Logout
        </a>
    </div>
</div>
<div class="admin-content">
    <div class="admin-header">
        <div class="d-flex align-items-center gap-2">
            <button class="sidebar-toggle" onclick="openSidebar()" aria-label="Open menu"><i class="fas fa-bars"></i></button>
            <h5><i class="fas fa-users me-2" style="color:var(--primary)"></i>Customers <span class="badge bg-secondary ms-1 fw-normal" style="font-size:12px"><?= count($users) ?></span></h5>
        </div>
    </div><!-- /.admin-header -->
    <div class="admin-page-body">
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size:13px">
                <thead style="background:#f8f9fa">
                    <tr><th class="px-3 py-3">Customer</th><th>Email</th><th>Phone</th><th>Orders</th><th>Total Spent</th><th>Role</th><th>Joined</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="px-3 py-2">
                            <div class="d-flex align-items-center gap-2">
                                <div style="width:34px;height:34px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;flex-shrink:0"><?= strtoupper(substr($u['name'],0,1)) ?></div>
                                <span class="fw-bold"><?= htmlspecialchars($u['name']) ?></span>
                            </div>
                        </td>
                        <td class="py-2"><?= htmlspecialchars($u['email']) ?></td>
                        <td class="py-2 text-muted"><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
                        <td class="py-2 text-center fw-bold"><?= $u['order_count'] ?></td>
                        <td class="py-2 fw-bold" style="color:var(--primary)">Rs. <?= number_format($u['total_spent']) ?></td>
                        <td class="py-2"><span class="badge <?= $u['role']==='admin'?'bg-danger':'bg-primary' ?>"><?= ucfirst($u['role']) ?></span></td>
                        <td class="py-2 text-muted"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>