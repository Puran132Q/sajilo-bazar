<?php
// login.php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
require_once 'database.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $db  = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role']  = $user['role'];
            if ($user['role'] === 'admin') {
                header('Location: admin/index.php');
            } else {
                // FIX: validate redirect is a relative path (no external URLs)
                $redirect = $_GET['redirect'] ?? 'index.php';
                if (strpos($redirect, '://') !== false || strpos($redirect, '//') === 0) {
                    $redirect = 'index.php';
                }
                // FIX: Merge guest cart into user account after login
                if (isset($_SESSION['session_id'])) {
                    $db2 = getDB();
                    $guestSid = $db2->real_escape_string($_SESSION['session_id']);
                    $loginUid = intval($user['id']);
                    // Move guest cart items to user account; if duplicate product, add quantities
                    $guestItems = $db2->query("SELECT * FROM cart WHERE session_id='$guestSid'");
                    while ($gi = $guestItems->fetch_assoc()) {
                        $pid = intval($gi['product_id']);
                        $qty = intval($gi['quantity']);
                        $existing = $db2->query("SELECT id, quantity FROM cart WHERE user_id=$loginUid AND product_id=$pid LIMIT 1")->fetch_assoc();
                        if ($existing) {
                            $newQty = $existing['quantity'] + $qty;
                            $db2->query("UPDATE cart SET quantity=$newQty WHERE id={$existing['id']}");
                        } else {
                            $db2->query("INSERT INTO cart (user_id, product_id, quantity) VALUES ($loginUid, $pid, $qty)");
                        }
                    }
                    $db2->query("DELETE FROM cart WHERE session_id='$guestSid'");
                }
                header('Location: ' . $redirect);
            }
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Login – Sajilo Bazar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-logo">
            <i class="fas fa-shopping-bag fa-2x" style="color:var(--primary)"></i>
            <h2 style="font-family:'Syne',sans-serif;font-weight:800">Sajilo Bazar</h2>
            <p class="text-muted" style="font-size:14px">Sign in to your account</p>
        </div>
        <?php if (!empty($_GET['msg'])): ?>
        <div class="alert alert-success mb-3" style="font-size:14px"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($_GET['msg']) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-danger mb-3" style="font-size:14px"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-floating mb-3">
                <input type="email" class="form-control" id="email" name="email" placeholder="Email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                <label for="email"><i class="fas fa-envelope me-2 text-muted"></i>Email address</label>
            </div>
            <div class="form-floating mb-3">
                <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                <label for="password"><i class="fas fa-lock me-2 text-muted"></i>Password</label>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember" name="remember">
                    <label class="form-check-label small" for="remember">Remember me</label>
                </div>
                <a href="forgot_password.php" class="text-decoration-none small" style="color:var(--primary)">Forgot password?</a>
            </div>
            <button type="submit" class="btn-auth mb-3">Sign In <i class="fas fa-arrow-right ms-2"></i></button>
            <p class="text-center mb-0 small text-muted">
                Don't have an account? <a href="register.php" style="color:var(--primary);font-weight:600">Register here</a>
            </p>
        </form>
        <div class="text-center mt-3">
            <a href="index.php" class="small text-muted"><i class="fas fa-home me-1"></i>Back to homepage</a>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
