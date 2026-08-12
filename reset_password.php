<?php
// reset_password.php
session_start();
// Must have gone through OTP verification
if (empty($_SESSION['otp_verified']) || empty($_SESSION['otp_user_id'])) {
    header('Location: forgot_password.php');
    exit;
}
require_once 'database.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password']        ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $db       = getDB();
        $hashed   = password_hash($password, PASSWORD_DEFAULT);
        $userId   = intval($_SESSION['otp_user_id']);

        $stmt = $db->prepare("UPDATE users SET password = ?, otp_code = NULL, otp_expiry = NULL WHERE id = ?");
        $stmt->bind_param('si', $hashed, $userId);
        $stmt->execute();

        // Clear session OTP data
        unset($_SESSION['otp_email'], $_SESSION['otp_verified'], $_SESSION['otp_user_id']);

        header('Location: login.php?msg=Password+reset+successful!+Please+log+in.');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Reset Password – Sajilo Bazar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-logo">
            <i class="fas fa-key fa-2x" style="color:var(--primary)"></i>
            <h2 style="font-family:'Syne',sans-serif;font-weight:800">New Password</h2>
            <p class="text-muted" style="font-size:14px">Create a strong new password for your account</p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger mb-3" style="font-size:14px">
            <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-floating mb-3">
                <input type="password" class="form-control" id="password" name="password"
                       placeholder="New Password" minlength="6" required>
                <label for="password"><i class="fas fa-lock me-2 text-muted"></i>New Password</label>
            </div>

            <!-- Password strength bar -->
            <div class="mb-3">
                <div style="height:4px;background:#e9ecef;border-radius:4px;overflow:hidden">
                    <div id="strengthBar" style="height:100%;width:0;transition:width .3s,background .3s;border-radius:4px"></div>
                </div>
                <div id="strengthText" class="small text-muted mt-1"></div>
            </div>

            <div class="form-floating mb-3">
                <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                       placeholder="Confirm Password" minlength="6" required>
                <label for="confirm_password"><i class="fas fa-lock me-2 text-muted"></i>Confirm Password</label>
            </div>
            <div id="matchMsg" class="small mb-3"></div>

            <button type="submit" class="btn-auth mb-3" id="submitBtn">
                Reset Password <i class="fas fa-check ms-2"></i>
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const pwInput   = document.getElementById('password');
const cfInput   = document.getElementById('confirm_password');
const bar       = document.getElementById('strengthBar');
const strText   = document.getElementById('strengthText');
const matchMsg  = document.getElementById('matchMsg');
const submitBtn = document.getElementById('submitBtn');

pwInput.addEventListener('input', () => {
    const v = pwInput.value;
    let score = 0;
    if (v.length >= 6)  score++;
    if (v.length >= 10) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;

    const labels = ['', 'Weak', 'Fair', 'Good', 'Strong', 'Very Strong'];
    const colors = ['', '#e53935', '#fb8c00', '#fdd835', '#43a047', '#1e88e5'];
    bar.style.width  = (score * 20) + '%';
    bar.style.background = colors[score] || '#e9ecef';
    strText.textContent  = score ? 'Strength: ' + labels[score] : '';
    strText.style.color  = colors[score];
});

cfInput.addEventListener('input', checkMatch);
function checkMatch() {
    if (!cfInput.value) { matchMsg.textContent = ''; return; }
    if (pwInput.value === cfInput.value) {
        matchMsg.innerHTML = '<i class="fas fa-check-circle text-success me-1"></i><span class="text-success">Passwords match</span>';
        submitBtn.disabled = false;
    } else {
        matchMsg.innerHTML = '<i class="fas fa-times-circle text-danger me-1"></i><span class="text-danger">Passwords do not match</span>';
        submitBtn.disabled = true;
    }
}
</script>
</body>
</html>
