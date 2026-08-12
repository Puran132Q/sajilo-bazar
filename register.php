<?php
// register.php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
require_once 'database.php';
$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $db   = getDB();
        $check = $db->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (name,email,phone,password) VALUES (?,?,?,?)");
            $stmt->bind_param('ssss', $name, $email, $phone, $hash);
            if ($stmt->execute()) {
                $success = 'Account created successfully! <a href="login.php">Sign in here</a>.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Register – Sajilo Bazar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card auth-card-wide">
        <div class="auth-logo">
            <i class="fas fa-shopping-bag fa-2x" style="color:var(--primary)"></i>
            <h2 style="font-family:'Syne',sans-serif;font-weight:800">Create Account</h2>
            <p class="text-muted" style="font-size:14px">Join thousands of shoppers on Sajilo Bazar</p>
        </div>
        <?php if ($error): ?>
        <div class="alert alert-danger mb-3 auto-dismiss" style="font-size:14px"><i class="fas fa-exclamation-circle me-2"></i><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success mb-3" style="font-size:14px"><i class="fas fa-check-circle me-2"></i><?= $success ?></div>
        <?php else: ?>
        <form method="POST">
            <div class="form-floating mb-3">
                <input type="text" class="form-control" name="name" id="name" placeholder="Full Name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                <label for="name"><i class="fas fa-user me-2 text-muted"></i>Full Name *</label>
            </div>
            <div class="form-floating mb-3">
                <input type="email" class="form-control" name="email" id="regemail" placeholder="Email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                <label for="regemail"><i class="fas fa-envelope me-2 text-muted"></i>Email address *</label>
            </div>
            <div class="form-floating mb-3">
                <input type="tel" class="form-control" name="phone" id="phone" placeholder="Phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                <label for="phone"><i class="fas fa-phone me-2 text-muted"></i>Phone (optional)</label>
            </div>
            <div class="form-floating mb-3">
                <input type="password" class="form-control" name="password" id="regpass" placeholder="Password" required minlength="6">
                <label for="regpass"><i class="fas fa-lock me-2 text-muted"></i>Password * (min 6 chars)</label>
            </div>
            <div class="form-floating mb-3">
                <input type="password" class="form-control" name="confirm" id="confirm" placeholder="Confirm Password" required>
                <label for="confirm"><i class="fas fa-lock me-2 text-muted"></i>Confirm Password *</label>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="terms" required>
                <label class="form-check-label small" for="terms">I agree to the <a href="#" style="color:var(--primary)">Terms & Conditions</a></label>
            </div>
            <button type="submit" class="btn-auth mb-3">Create Account <i class="fas fa-user-plus ms-2"></i></button>
            <p class="text-center mb-0 small text-muted">
                Already have an account? <a href="login.php" style="color:var(--primary);font-weight:600">Sign in here</a>
            </p>
        </form>
        <?php endif; ?>
        <div class="text-center mt-3">
            <a href="index.php" class="small text-muted"><i class="fas fa-home me-1"></i>Back to homepage</a>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
