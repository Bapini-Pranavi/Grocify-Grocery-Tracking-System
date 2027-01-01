<?php
session_start();
require_once '../config/db.php';
require_once '../PHPMailer/src/Exception.php';
require_once '../PHPMailer/src/PHPMailer.php';
require_once '../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$demoMode = grocify_bool('APP_DEMO_MODE', false);
$demoMessage = 'Email OTP signup and password resets are disabled in this live demo. Use the Try Demo Account button on the login page to explore the app.';

$error = '';
$success = '';

if ($demoMode) {
    unset($_SESSION['otp_email']);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $error = $demoMessage;
    }
} else {
    // STEP 1: Register
    if (isset($_POST['register'])) {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);

        $check = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $check->bind_param('s', $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = 'User already exists with this email.';
        } else {
            $otp = strval(random_int(100000, 999999));
            $expiry = date('Y-m-d H:i:s', strtotime('+5 minutes'));

            $stmt = $conn->prepare('INSERT INTO users (name, email, phone, password, otp, otp_expiry) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssss', $name, $email, $phone, $password, $otp, $expiry);
            if ($stmt->execute()) {
                $_SESSION['otp_email'] = $email;

                $smtpHost      = (string) grocify_env('SMTP_HOST', 'smtp.gmail.com');
                $smtpPort      = (int) grocify_env('SMTP_PORT', 587);
                $smtpUser      = (string) grocify_env('SMTP_USER', '');
                $smtpPass      = (string) grocify_env('SMTP_PASS', '');
                $smtpFromEmail = (string) grocify_env('SMTP_FROM_EMAIL', $smtpUser);
                $smtpFromName  = (string) grocify_env('SMTP_FROM_NAME', 'Grocify');

                if ($smtpUser === '' || $smtpPass === '') {
                    $error = 'SMTP credentials are not configured on this server.';
                } else {
                    $mail = new PHPMailer(true);
                    try {
                        $mail->isSMTP();
                        $mail->Host       = $smtpHost;
                        $mail->SMTPAuth   = true;
                        $mail->Username   = $smtpUser;
                        $mail->Password   = $smtpPass;
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port       = $smtpPort;

                        $mail->setFrom($smtpFromEmail, $smtpFromName);
                        $mail->addAddress($email);

                        $mail->isHTML(true);
                        $mail->Subject = 'OTP Verification';
                        $mail->Body    = "Your OTP is <b>{$otp}</b>. Valid for 5 minutes.";

                        $mail->send();
                        $success = 'OTP sent to your email. Please verify below.';
                    } catch (Exception $e) {
                        error_log('Register OTP Mail Error: ' . $mail->ErrorInfo);
                        $error = 'Could not send OTP email. Please try again later.';
                    }
                }
            } else {
                $error = 'Registration failed. Email or phone may already be registered.';
            }
            $stmt->close();
        }
        $check->close();
    }

    // STEP 2: Verify OTP
    if (isset($_POST['verify_otp'])) {
        $email = $_SESSION['otp_email'] ?? '';
        $user_otp = trim($_POST['otp'] ?? '');

        $stmt = $conn->prepare('SELECT otp, otp_expiry FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->bind_result($db_otp, $db_expiry);
        $stmt->fetch();
        $stmt->close();

        if ($db_otp && hash_equals((string) $db_otp, $user_otp) && strtotime($db_expiry) > time()) {
            $upd = $conn->prepare('UPDATE users SET is_verified = 1, otp = NULL, otp_expiry = NULL WHERE email = ?');
            $upd->bind_param('s', $email);
            $upd->execute();
            $upd->close();

            $success = 'Account verified! Redirecting to login...';
            unset($_SESSION['otp_email']);
            echo '<script>setTimeout(() => { window.location.href = "login.php"; }, 2000);</script>';
        } else {
            $error = 'Invalid or expired OTP!';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Grocify</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="auth-box">
        <h2>Register at <span style="color:#4c4cff;">Grocify</span></h2>

        <?php if ($demoMode): ?>
            <div class="demo-notice">
                <?= htmlspecialchars($demoMessage) ?>
                <br><a href="login.php">Go back to Login</a>
            </div>
        <?php endif; ?>

        <?php if ($error && !$demoMode): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success && !isset($_SESSION['otp_email'])): ?>
            <div class="success-message"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if (!isset($_SESSION['otp_email'])): ?>
        <form method="POST">
            <input name="name" placeholder="Full Name" required <?= $demoMode ? 'disabled' : '' ?>>
            <input name="email" placeholder="Email" type="email" required <?= $demoMode ? 'disabled' : '' ?>>
            <input name="phone" placeholder="Phone" required <?= $demoMode ? 'disabled' : '' ?>>
            <input name="password" placeholder="Password" type="password" required <?= $demoMode ? 'disabled' : '' ?>>
            <button name="register" type="submit" <?= $demoMode ? 'disabled class="btn-disabled"' : '' ?>>Register &amp; Get OTP</button>
        </form>
        <?php else: ?>
        <form method="POST">
            <input name="otp" placeholder="Enter OTP" required>
            <button name="verify_otp" type="submit">Verify OTP</button>
        </form>
        <?php endif; ?>

        <div class="link">
            Already registered? <a href="login.php">Login here</a>
        </div>
    </div>
</body>
</html>
