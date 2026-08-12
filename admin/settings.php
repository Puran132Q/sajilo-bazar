<?php
session_start();
require_once '../database.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../login.php'); exit;
}
$db = getDB();

// Ensure settings table exists
$db->query("CREATE TABLE IF NOT EXISTS site_settings (
    `key` VARCHAR(100) PRIMARY KEY,
    `value` TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// Insert defaults if missing
$db->query("INSERT IGNORE INTO site_settings (`key`,`value`) VALUES
    ('otp_expiry_minutes','5'),
    ('esewa_success_url',''),
    ('esewa_failure_url','')
");

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $uid     = intval($_SESSION['user_id']);
        $user = $db->query("SELECT * FROM users WHERE id=$uid LIMIT 1")->fetch_assoc();
        if (!password_verify($current, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password=? WHERE id=?");
            $stmt->bind_param('si', $hash, $uid);
            $stmt->execute();
            $success = 'Password changed successfully.';
        }
    }

    if ($action === 'update_profile') {
        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $uid   = intval($_SESSION['user_id']);
        if (empty($name) || empty($email)) {
            $error = 'Name and email are required.';
        } else {
            $emailSafe = $db->real_escape_string($email);
            $exists = $db->query("SELECT id FROM users WHERE email='$emailSafe' AND id != $uid LIMIT 1")->fetch_assoc();
            if ($exists) {
                $error = 'That email is already used by another account.';
            } else {
                $stmt = $db->prepare("UPDATE users SET name=?, email=?, phone=? WHERE id=?");
                $stmt->bind_param('sssi', $name, $email, $phone, $uid);
                $stmt->execute();
                $_SESSION['user_name']  = $name;
                $_SESSION['user_email'] = $email;
                $success = 'Profile updated successfully.';
            }
        }
    }

    if ($action === 'update_payment_settings') {
        $otpMin = max(1, min(60, intval($_POST['otp_expiry_minutes'] ?? 5)));

        $stmt = $db->prepare("INSERT INTO site_settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)");
        $stmt->bind_param('ss', $k, $v);
        $k = 'otp_expiry_minutes'; $v = (string)$otpMin;
        $stmt->execute();
        $success = 'Payment & OTP settings saved successfully.';
    }

    if ($action === 'purge_cancelled') {
        $days = intval($_POST['purge_days'] ?? 30);
        $db->query("DELETE oi FROM order_items oi JOIN orders o ON oi.order_id=o.id WHERE o.status='cancelled' AND o.created_at < DATE_SUB(NOW(), INTERVAL $days DAY)");
        $db->query("DELETE FROM orders WHERE status='cancelled' AND created_at < DATE_SUB(NOW(), INTERVAL $days DAY)");
        $success = 'Cancelled orders older than ' . $days . ' days have been deleted.';
    }
}

// Load settings
$settings = [];
$sr = $db->query("SELECT `key`,`value` FROM site_settings");
while ($row = $sr->fetch_assoc()) $settings[$row['key']] = $row['value'];

$admin = $db->query("SELECT * FROM users WHERE id=".intval($_SESSION['user_id'])." LIMIT 1")->fetch_assoc();

require_once '../esewa_config.php';

$totalProducts = $db->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
$totalOrders   = $db->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];
$totalUsers    = $db->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$cancelledOld  = $db->query("SELECT COUNT(*) as c FROM orders WHERE status='cancelled' AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Settings – Sajilo Bazar Admin</title>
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
            <h5><i class="fas fa-cog me-2" style="color:var(--primary)"></i>Settings</h5>
        </div>
    </div><!-- /.admin-header -->
    <div class="admin-page-body">

        <?php if ($success): ?>
        <div class="alert alert-success mb-4" style="border-radius:12px"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-danger mb-4" style="border-radius:12px"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left column -->
            <div class="col-lg-7">

                <!-- Admin Profile -->
                <div class="card mb-4">
                    <div class="card-header py-3"><i class="fas fa-user-circle me-2 text-primary"></i>Admin Profile</div>
                    <div class="card-body p-4">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_profile">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Full Name *</label>
                                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($admin['name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Email *</label>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($admin['email']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Phone</label>
                                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($admin['phone'] ?? '') ?>" placeholder="98XXXXXXXX">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Role</label>
                                    <input type="text" class="form-control" value="Administrator" disabled>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary-custom"><i class="fas fa-save me-2"></i>Save Profile</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Change Password -->
                <div class="card mb-4">
                    <div class="card-header py-3"><i class="fas fa-lock me-2 text-warning"></i>Change Password</div>
                    <div class="card-body p-4">
                        <form method="POST">
                            <input type="hidden" name="action" value="change_password">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label fw-bold small">Current Password</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">New Password</label>
                                    <input type="password" name="new_password" class="form-control" minlength="6" required>
                                    <div class="form-text">Minimum 6 characters</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="form-control" required>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-warning fw-bold" style="border-radius:10px">
                                        <i class="fas fa-key me-2"></i>Change Password
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Payment & OTP Settings -->
                <div class="card">
                    <div class="card-header py-3"><i class="fas fa-wallet me-2 text-success"></i>Payment & OTP Settings</div>
                    <div class="card-body p-4">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_payment_settings">
                            <div class="row g-3">
                                <!-- OTP expiry -->
                                <div class="col-12">
                                    <label class="form-label fw-bold small">
                                        <i class="fas fa-clock me-1 text-warning"></i>OTP Expiry Time (minutes)
                                    </label>
                                    <div class="input-group" style="max-width:220px">
                                        <input type="number" name="otp_expiry_minutes" class="form-control" min="1" max="60"
                                               value="<?= intval($settings['otp_expiry_minutes'] ?? 5) ?>" required>
                                        <span class="input-group-text">minutes</span>
                                    </div>
                                    <div class="form-text">How long OTP codes remain valid (1–60 minutes)</div>
                                </div>
                                <hr class="my-1">
                                <!-- eSewa URLs — auto-detected, informational only -->
                                <div class="col-12">
                                    <label class="form-label fw-bold small">
                                        <i class="fas fa-link me-1 text-primary"></i>eSewa Callback URLs
                                        <span class="badge bg-secondary ms-1" style="font-size:10px">auto-detected</span>
                                    </label>
                                    <div class="p-3 rounded-3" style="background:#f8f9fa;border:1px solid #dee2e6;font-size:13px">
                                        <div class="mb-1"><span class="text-muted">Success:</span> <code><?= htmlspecialchars(ESEWA_SUCCESS_URL) ?></code></div>
                                        <div><span class="text-muted">Failure:</span> <code><?= htmlspecialchars(ESEWA_FAILURE_URL) ?></code></div>
                                    </div>
                                    <div class="form-text">URLs are auto-detected from your server host. No manual configuration needed.</div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-success fw-bold" style="border-radius:10px">
                                        <i class="fas fa-save me-2"></i>Save Settings
                                    </button>
                                </div>
                            </div>
                        </form>
                        <hr>
                        <div style="font-size:12px;color:#888">
                            <strong>Test credentials:</strong> eSewa ID: 9806800001 &nbsp;|&nbsp; Password: Nepal@123 &nbsp;|&nbsp; Token: 123456
                        </div>
                    </div>
                </div>

            </div>

            <!-- Right column -->
            <div class="col-lg-5">

                <!-- System Stats -->
                <div class="card mb-4">
                    <div class="card-header py-3"><i class="fas fa-server me-2 text-info"></i>System Overview</div>
                    <div class="card-body p-3">
                        <?php
                        $sysStats = [
                            ['Total Products', $totalProducts, 'fa-box',     'var(--primary)'],
                            ['Total Orders',   $totalOrders,   'fa-receipt', '#2196f3'],
                            ['Total Users',    $totalUsers,    'fa-users',   '#9c27b0'],
                            ['PHP Version',    phpversion(),   'fa-code',    '#28a745'],
                        ];
                        foreach ($sysStats as $s): ?>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div style="width:36px;height:36px;border-radius:8px;background:#f8f9fa;display:flex;align-items:center;justify-content:center;color:<?= $s[3] ?>">
                                <i class="fas <?= $s[2] ?>"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="small text-muted"><?= $s[0] ?></div>
                                <div class="fw-bold small"><?= $s[1] ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Maintenance -->
                <div class="card mb-4">
                    <div class="card-header py-3"><i class="fas fa-tools me-2 text-danger"></i>Maintenance</div>
                    <div class="card-body p-4">
                        <p class="small text-muted mb-3">
                            There are <strong><?= $cancelledOld ?></strong> cancelled orders older than 30 days that can be cleaned up.
                        </p>
                        <form method="POST" onsubmit="return confirm('This will permanently delete old cancelled orders. Continue?')">
                            <input type="hidden" name="action" value="purge_cancelled">
                            <div class="d-flex gap-2 align-items-center mb-3">
                                <label class="small fw-bold text-nowrap">Older than</label>
                                <select name="purge_days" class="form-select form-select-sm" style="width:auto">
                                    <option value="7">7 days</option>
                                    <option value="30" selected>30 days</option>
                                    <option value="90">90 days</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-outline-danger fw-bold btn-sm" style="border-radius:8px">
                                <i class="fas fa-trash me-2"></i>Purge Cancelled Orders
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="card">
                    <div class="card-header py-3"><i class="fas fa-bolt me-2 text-warning"></i>Quick Actions</div>
                    <div class="card-body p-3 d-flex flex-wrap gap-2">
                        <a href="add_product.php" class="btn btn-primary-custom btn-sm"><i class="fas fa-plus me-1"></i>Add Product</a>
                        <a href="admin_categories.php" class="btn btn-outline-primary btn-sm fw-bold" style="border-radius:8px"><i class="fas fa-th-large me-1"></i>Categories</a>
                        <a href="orders.php" class="btn btn-outline-warning btn-sm fw-bold" style="border-radius:8px"><i class="fas fa-receipt me-1"></i>Orders</a>
                        <a href="reports.php" class="btn btn-outline-info btn-sm fw-bold" style="border-radius:8px"><i class="fas fa-chart-bar me-1"></i>Reports</a>
                        <a href="../index.php" target="_blank" class="btn btn-outline-secondary btn-sm fw-bold" style="border-radius:8px"><i class="fas fa-store me-1"></i>Storefront</a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
