<?php
// profile.php
session_start();
require_once 'database.php';

// Auth check BEFORE any output
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=profile.php'); exit;
}

$pageTitle = 'My Profile';

$db  = getDB();
$uid = intval($_SESSION['user_id']);
$user = $db->query("SELECT * FROM users WHERE id=$uid LIMIT 1")->fetch_assoc();

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $newPass = $_POST['new_password'] ?? '';
    $curPass = $_POST['current_password'] ?? '';

    if (empty($name)) {
        $error = 'Name cannot be empty.';
    } else {
        if (!empty($newPass)) {
            if (!password_verify($curPass, $user['password'])) {
                $error = 'Current password is incorrect.';
            } elseif (strlen($newPass) < 6) {
                $error = 'New password must be at least 6 characters.';
            } else {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET name=?, phone=?, address=?, password=? WHERE id=?");
                $stmt->bind_param('ssssi', $name, $phone, $address, $hash, $uid);
                $stmt->execute();
                $success = 'Profile and password updated successfully!';
            }
        } else {
            $stmt = $db->prepare("UPDATE users SET name=?, phone=?, address=? WHERE id=?");
            $stmt->bind_param('sssi', $name, $phone, $address, $uid);
            $stmt->execute();
            $success = 'Profile updated successfully!';
        }
        if (!$error) {
            $_SESSION['user_name'] = $name;
            $user = $db->query("SELECT * FROM users WHERE id=$uid LIMIT 1")->fetch_assoc();
        }
    }
}

// Stats
$orderCount  = $db->query("SELECT COUNT(*) as c FROM orders WHERE user_id=$uid")->fetch_assoc()['c'] ?? 0;
$wishCount   = $db->query("SELECT COUNT(*) as c FROM wishlist WHERE user_id=$uid")->fetch_assoc()['c'] ?? 0;
$totalSpent  = $db->query("SELECT SUM(total_amount) as t FROM orders WHERE user_id=$uid AND status != 'cancelled'")->fetch_assoc()['t'] ?? 0;

require_once 'header.php';
?>

<div class="page-hero">
    <div class="container">
        <h1 class="h3 fw-bold mb-1"><i class="fas fa-user-circle me-2"></i>My Account</h1>
    </div>
</div>

<div class="container py-4">
    <div class="row g-4">

        <!-- Sidebar -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm mb-3" style="border-radius:14px;overflow:hidden">
                <div class="card-body text-center p-4" style="background:linear-gradient(135deg,var(--secondary),#302b63)">
                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:80px;height:80px;border-radius:50%;background:var(--primary);font-size:32px;font-weight:800;color:#fff;font-family:'Syne',sans-serif;box-shadow:0 8px 24px rgba(245,114,36,.4)">
                        <?= strtoupper(substr($user['name'],0,1)) ?>
                    </div>
                    <h6 class="text-white fw-bold mb-0"><?= htmlspecialchars($user['name']) ?></h6>
                    <small class="text-white-50"><?= htmlspecialchars($user['email']) ?></small>
                    <div class="mt-2"><span class="badge" style="background:var(--primary)"><?= ucfirst($user['role']) ?></span></div>
                </div>
            </div>

            <!-- Stats -->
            <div class="card border-0 shadow-sm mb-3" style="border-radius:14px">
                <div class="card-body p-3">
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="fw-bold fs-5" style="color:var(--primary)"><?= $orderCount ?></div>
                            <div class="text-muted" style="font-size:11px">Orders</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold fs-5 text-danger"><?= $wishCount ?></div>
                            <div class="text-muted" style="font-size:11px">Wishlist</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold fs-5 text-success" style="font-size:13px !important">Rs.<?= number_format($totalSpent/1000,1) ?>k</div>
                            <div class="text-muted" style="font-size:11px">Spent</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Nav -->
            <div class="card border-0 shadow-sm" style="border-radius:14px">
                <div class="list-group list-group-flush" style="border-radius:14px;overflow:hidden">
                    <a href="profile.php" class="list-group-item list-group-item-action active" style="background:var(--primary);border-color:transparent">
                        <i class="fas fa-user me-2"></i>My Profile
                    </a>
                    <a href="orders.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-box me-2 text-primary"></i>My Orders
                    </a>
                    <a href="wishlist.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-heart me-2 text-danger"></i>Wishlist
                    </a>
                    <a href="logout.php" class="list-group-item list-group-item-action text-danger">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>

        <!-- Profile Form -->
        <div class="col-lg-9">
            <?php if ($success): ?>
            <div class="alert alert-success auto-dismiss"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm mb-4" style="border-radius:14px">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-edit me-2 text-primary"></i>Edit Profile Information</h6>
                </div>
                <div class="card-body p-4">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Full Name *</label>
                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Email Address</label>
                                <input type="email" class="form-control bg-light" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                                <div class="form-text">Email cannot be changed.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Phone Number</label>
                                <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Member Since</label>
                                <input type="text" class="form-control bg-light" value="<?= date('M j, Y', strtotime($user['created_at'])) ?>" disabled>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold small">Delivery Address</label>
                                <textarea name="address" class="form-control" rows="3" placeholder="Your default delivery address..."><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <hr class="my-4">
                        <h6 class="fw-bold mb-3"><i class="fas fa-lock me-2 text-warning"></i>Change Password <small class="text-muted fw-normal">(leave blank to keep current)</small></h6>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-bold small">Current Password</label>
                                <input type="password" name="current_password" class="form-control" placeholder="••••••••">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold small">New Password</label>
                                <input type="password" name="new_password" class="form-control" placeholder="Min 6 characters" minlength="6">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn w-100 fw-bold" style="background:var(--primary);color:#fff;border-radius:10px;padding:11px">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Account Actions -->
            <div class="card border-0 shadow-sm" style="border-radius:14px">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-cog me-2 text-secondary"></i>Account Settings</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <a href="orders.php" class="d-flex align-items-center gap-3 p-3 rounded text-decoration-none" style="background:#f8f9fa;border-radius:12px !important;transition:all .2s" onmouseover="this.style.background='var(--primary-light)'" onmouseout="this.style.background='#f8f9fa'">
                                <div style="background:var(--primary);width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center"><i class="fas fa-box text-white"></i></div>
                                <div><div class="fw-bold small text-dark">My Orders</div><div class="text-muted" style="font-size:11px"><?= $orderCount ?> total orders</div></div>
                            </a>
                        </div>
                        <div class="col-md-4">
                            <a href="wishlist.php" class="d-flex align-items-center gap-3 p-3 rounded text-decoration-none" style="background:#f8f9fa;border-radius:12px !important;transition:all .2s" onmouseover="this.style.background='#fff5f5'" onmouseout="this.style.background='#f8f9fa'">
                                <div style="background:#dc3545;width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center"><i class="fas fa-heart text-white"></i></div>
                                <div><div class="fw-bold small text-dark">Wishlist</div><div class="text-muted" style="font-size:11px"><?= $wishCount ?> saved items</div></div>
                            </a>
                        </div>
                        <div class="col-md-4">
                            <a href="logout.php" class="d-flex align-items-center gap-3 p-3 rounded text-decoration-none" style="background:#f8f9fa;border-radius:12px !important;transition:all .2s" onmouseover="this.style.background='#fff0f0'" onmouseout="this.style.background='#f8f9fa'">
                                <div style="background:#6c757d;width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center"><i class="fas fa-sign-out-alt text-white"></i></div>
                                <div><div class="fw-bold small text-dark">Logout</div><div class="text-muted" style="font-size:11px">Sign out safely</div></div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
