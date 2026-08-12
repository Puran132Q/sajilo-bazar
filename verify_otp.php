<?php
// verify_otp.php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
if (empty($_SESSION['otp_email'])) { header('Location: forgot_password.php'); exit; }
require_once 'database.php';

$error   = '';
$email   = $_SESSION['otp_email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entered = trim(implode('', $_POST['otp_digit'] ?? []));  // from digit inputs
    // Fallback: single input
    if (empty($entered)) {
        $entered = trim($_POST['otp'] ?? '');
    }

    if (strlen($entered) !== 6 || !ctype_digit($entered)) {
        $error = 'Please enter the full 6-digit OTP.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id, otp_code, otp_expiry FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            $error = 'Invalid request. Please try again.';
        } elseif ($entered !== $user['otp_code']) {
            $error = 'Incorrect OTP. Please check and try again.';
        } elseif (strtotime($user['otp_expiry']) < time()) {
            // OTP expired — clear it from DB
            $db->query("UPDATE users SET otp_code=NULL, otp_expiry=NULL WHERE id={$user['id']}");
            $error = 'OTP has expired. <a href="forgot_password.php" style="color:var(--primary)">Request a new one</a>.';
        } else {
            // ✅ OTP is valid
            $_SESSION['otp_verified'] = true;
            $_SESSION['otp_user_id']  = $user['id'];
            // Clear OTP so it can't be reused
            $db->query("UPDATE users SET otp_code=NULL, otp_expiry=NULL WHERE id={$user['id']}");
            header('Location: reset_password.php');
            exit;
        }
    }
}

// Calculate time remaining for display
$db          = getDB();
$stmt        = $db->prepare("SELECT otp_expiry FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param('s', $email);
$stmt->execute();
$row         = $stmt->get_result()->fetch_assoc();
$secondsLeft = $row ? max(0, strtotime($row['otp_expiry']) - time()) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Verify OTP – Sajilo Bazar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <style>
        .otp-input-group { display:flex; gap:10px; justify-content:center; margin:20px 0; }
        .otp-digit {
            width:50px; height:58px;
            text-align:center; font-size:24px; font-weight:700;
            border:2px solid #dee2e6; border-radius:12px;
            outline:none; transition:border-color .2s;
        }
        .otp-digit:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(245,124,0,.15); }
        .otp-digit.filled { border-color:var(--primary); background:#FFF8F0; }
        .timer-badge {
            display:inline-block; padding:6px 16px;
            background:#FFF3E0; color:#E65100;
            border-radius:20px; font-size:13px; font-weight:600;
        }
        .timer-badge.expired { background:#fde8e8; color:#c62828; }
    </style>
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card" style="max-width:420px">
        <div class="auth-logo">
            <i class="fas fa-shield-alt fa-2x" style="color:var(--primary)"></i>
            <h2 style="font-family:'Syne',sans-serif;font-weight:800">Enter OTP</h2>
            <p class="text-muted" style="font-size:14px">
                We sent a 6-digit code to<br>
                <strong><?= htmlspecialchars(substr_replace($email, str_repeat('*', max(0, strpos($email, '@') - 2)), 2, max(0, strpos($email, '@') - 2))) ?></strong>
            </p>
        </div>

        <!-- Countdown Timer -->
        <div class="text-center mb-3">
            <span class="timer-badge" id="timerBadge">
                <i class="fas fa-clock me-1"></i>
                Expires in <span id="timerDisplay"><?= gmdate('i:s', $secondsLeft) ?></span>
            </span>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger mb-3" style="font-size:14px">
            <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
        </div>
        <?php endif; ?>

        <form method="POST" id="otpForm">
            <!-- 6 individual digit boxes -->
            <div class="otp-input-group">
                <?php for ($i = 1; $i <= 6; $i++): ?>
                <input type="text" class="otp-digit" name="otp_digit[]"
                       maxlength="1" inputmode="numeric" pattern="[0-9]"
                       autocomplete="<?= $i === 1 ? 'one-time-code' : 'off' ?>"
                       id="digit<?= $i ?>">
                <?php endfor; ?>
            </div>
            <!-- Hidden combined field -->
            <input type="hidden" name="otp" id="otpHidden">

            <button type="submit" class="btn-auth mb-3" id="submitBtn">
                Verify OTP <i class="fas fa-check ms-2"></i>
            </button>
        </form>

        <p class="text-center small text-muted mb-2">
            Didn't receive it?
            <?php if ($secondsLeft <= 0): ?>
                <a href="forgot_password.php" style="color:var(--primary);font-weight:600">Resend OTP</a>
            <?php else: ?>
                <span class="text-muted">Resend available after timer expires</span>
            <?php endif; ?>
        </p>
        <p class="text-center mb-0 small text-muted">
            <a href="login.php" style="color:var(--primary);font-weight:600">
                <i class="fas fa-arrow-left me-1"></i>Back to Login
            </a>
        </p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── OTP digit box auto-advance ──
const digits = document.querySelectorAll('.otp-digit');
const hidden  = document.getElementById('otpHidden');
const form    = document.getElementById('otpForm');

digits.forEach((inp, idx) => {
    inp.addEventListener('input', e => {
        const val = e.target.value.replace(/\D/g, '');
        e.target.value = val.slice(-1);
        if (val && idx < digits.length - 1) digits[idx + 1].focus();
        updateHidden();
        e.target.classList.toggle('filled', !!e.target.value);
    });
    inp.addEventListener('keydown', e => {
        if (e.key === 'Backspace' && !e.target.value && idx > 0) {
            digits[idx - 1].focus();
            digits[idx - 1].value = '';
            digits[idx - 1].classList.remove('filled');
            updateHidden();
        }
    });
    // Handle paste on first digit
    inp.addEventListener('paste', e => {
        e.preventDefault();
        const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
        pasted.split('').forEach((ch, i) => {
            if (digits[i]) { digits[i].value = ch; digits[i].classList.add('filled'); }
        });
        if (digits[Math.min(pasted.length, 5)]) digits[Math.min(pasted.length, 5)].focus();
        updateHidden();
    });
});

function updateHidden() {
    hidden.value = Array.from(digits).map(d => d.value).join('');
}

// ── Countdown timer ──
let seconds = <?= $secondsLeft ?>;
const timerEl  = document.getElementById('timerDisplay');
const timerBadge = document.getElementById('timerBadge');
const submitBtn  = document.getElementById('submitBtn');

function pad(n) { return String(n).padStart(2, '0'); }

const interval = setInterval(() => {
    if (seconds <= 0) {
        clearInterval(interval);
        timerEl.textContent = '00:00';
        timerBadge.classList.add('expired');
        timerBadge.innerHTML = '<i class="fas fa-times-circle me-1"></i> OTP Expired';
        submitBtn.disabled = true;
        submitBtn.textContent = 'OTP Expired';
        return;
    }
    seconds--;
    const m = Math.floor(seconds / 60);
    const s = seconds % 60;
    timerEl.textContent = pad(m) + ':' + pad(s);
    if (seconds <= 60) timerBadge.style.background = '#fde8e8', timerBadge.style.color = '#c62828';
}, 1000);

// Auto-submit when all 6 digits filled
form.addEventListener('input', () => {
    if (Array.from(digits).every(d => d.value)) form.submit();
});
</script>
</body>
</html>
