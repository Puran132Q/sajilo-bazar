<?php
// forgot_password.php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
require_once 'database.php';

// ============================================================
// PHPMailer - loaded from /PHPMailer folder (included in project)
// ============================================================
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Try Composer autoload first, fallback to bundled PHPMailer
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    require_once __DIR__ . '/PHPMailer/src/Exception.php';
    require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/src/SMTP.php';
}

// ============================================================
// Gmail credentials loaded from central mail_config.php
// Edit mail_config.php to update email/password
// ============================================================
require_once __DIR__ . '/mail_config.php';
// ============================================================

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id, name FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            // Don't reveal if email exists for security - show generic message
            $error = 'If that email is registered, an OTP will be sent.';
        } else {
            // Generate 6-digit OTP
            $otp        = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            $otp_expiry = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY_MINUTES . ' minutes'));

            // Save OTP and expiry to DB
            $upd = $db->prepare("UPDATE users SET otp_code = ?, otp_expiry = ? WHERE id = ?");
            $upd->bind_param('ssi', $otp, $otp_expiry, $user['id']);
            $upd->execute();

            // Send OTP via PHPMailer
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = MAIL_FROM;
                $mail->Password   = MAIL_PASSWORD;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom(MAIL_FROM, MAIL_NAME);
                $mail->addAddress($email, $user['name']);

                $mail->isHTML(true);
                $mail->Subject = 'Your Password Reset OTP - Sajilo Bazar';
                $mail->Body    = '
                <!DOCTYPE html>
                <html>
                <body style="font-family:DM Sans,Arial,sans-serif;background:#f5f5f5;margin:0;padding:20px">
                  <div style="max-width:480px;margin:0 auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08)">
                    <div style="background:linear-gradient(135deg,#F57C00,#FF9800);padding:32px;text-align:center">
                      <div style="font-size:36px">🛍️</div>
                      <h1 style="color:#fff;margin:8px 0 0;font-size:22px;font-weight:800">Sajilo Bazar</h1>
                    </div>
                    <div style="padding:32px">
                      <h2 style="color:#1a1a1a;margin:0 0 8px;font-size:18px">Password Reset OTP</h2>
                      <p style="color:#666;margin:0 0 24px;font-size:14px">Hi ' . htmlspecialchars($user['name']) . ', use the code below to reset your password.</p>
                      <div style="background:#FFF3E0;border:2px dashed #F57C00;border-radius:12px;padding:20px;text-align:center;margin:0 0 24px">
                        <div style="font-size:38px;font-weight:800;letter-spacing:10px;color:#E65100">' . $otp . '</div>
                        <div style="color:#F57C00;font-size:13px;margin-top:8px">⏰ Valid for ' . OTP_EXPIRY_MINUTES . ' minutes only</div>
                      </div>
                      <p style="color:#999;font-size:12px;margin:0">If you did not request this, please ignore this email. Your account is safe.</p>
                    </div>
                  </div>
                </body>
                </html>';
                $mail->AltBody = "Your Sajilo Bazar OTP is: $otp\nValid for " . OTP_EXPIRY_MINUTES . " minutes.";

                $mail->send();

                // Store email in session and redirect to OTP verification
                $_SESSION['otp_email'] = $email;
                header('Location: verify_otp.php');
                exit;

            } catch (Exception $e) {
                $error = 'Could not send email. Please try again. Error: ' . $mail->ErrorInfo;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Forgot Password – Sajilo Bazar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-logo">
            <i class="fas fa-lock-open fa-2x" style="color:var(--primary)"></i>
            <h2 style="font-family:'Syne',sans-serif;font-weight:800">Forgot Password</h2>
            <p class="text-muted" style="font-size:14px">Enter your email to receive a reset OTP</p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger mb-3" style="font-size:14px">
            <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success mb-3" style="font-size:14px">
            <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
        </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-floating mb-3">
                <input type="email" class="form-control" id="email" name="email"
                       placeholder="Email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                <label for="email"><i class="fas fa-envelope me-2 text-muted"></i>Email address</label>
            </div>
            <button type="submit" class="btn-auth mb-3">
                Send OTP <i class="fas fa-paper-plane ms-2"></i>
            </button>
            <p class="text-center mb-0 small text-muted">
                Remembered it? <a href="login.php" style="color:var(--primary);font-weight:600">Back to Login</a>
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
