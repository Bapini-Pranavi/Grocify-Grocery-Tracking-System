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
$step = 1;

if ($demoMode) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $error = $demoMessage;
    }
} else {
    if (isset($_POST['send_otp'])) {
        $email = trim($_POST['email'] ?? '');
        $_SESSION['reset_email'] = $email;

        $otp = strval(random_int(100000, 999999));
        $expiry = date('Y-m-d H:i:s', strtotime('+5 minutes'));

        $stmt = $conn->prepare('UPDATE users SET otp = ?, otp_expiry = ? WHERE email = ?');
        $stmt->bind_param('sss', $otp, $expiry, $email);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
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
                    $mail->Subject = 'Password Reset OTP';
                    $mail->Body    = "Your OTP is <b>{$otp}</b>. It expires in 5 minutes.";

                    $mail->send();
                    $success = 'OTP sent to your email.';
                    $step = 2;
                } catch (Exception $e) {
                    error_log('Forgot Password Mail Error: ' . $mail->ErrorInfo);
                    $error = 'Could not send OTP email. Please try again later.';
                }
            }
        } else {
            $error = 'User not found.';
        }
        $stmt->close();
    }

    if (isset($_POST['verify_otp'])) {
        $email = $_SESSION['reset_email'] ?? '';
        $enteredOtp = trim($_POST['otp'] ?? '');

        $stmt = $conn->prepare('SELECT otp, otp_expiry FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->bind_result($otpFromDb, $otpExpiry);
        $stmt->fetch();
        $stmt->close();

        if ($otpFromDb && hash_equals((string) $otpFromDb, $enteredOtp)) {
            if (strtotime($otpExpiry) > time()) {
                $success = 'OTP verified! Enter new password.';
                $_SESSION['otp_verified'] = true;
                $step = 3;
            } else {
                $error = 'OTP expired. Try again.';
                $step = 1;
            }
        } else {
            $error = 'Invalid OTP.';
            $step = 2;
        }
    }

    if (isset($_POST['reset_password'])) {
        $email = $_SESSION['reset_email'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($_SESSION['otp_verified'])) {
            $error = 'Please verify your OTP first.';
            $step = 1;
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Passwords do not match.';
            $step = 3;
        } else {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE users SET password = ?, otp = NULL, otp_expiry = NULL WHERE email = ?');
            $stmt->bind_param('ss', $hashedPassword, $email);
            if ($stmt->execute()) {
                $stmt->close();
                session_destroy();
                header('Location: login.php');
                exit();
            } else {
                $error = 'Failed to update password.';
                $step = 3;
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Grocify</title>
    <link rel="stylesheet" href="forgot_password.css">
</head>
<body>
<div class="reset-container">
    <h2>Forgot Password</h2>

    <?php if ($demoMode): ?>
        <div class="message demo-notice">
            <?= htmlspecialchars($demoMessage) ?>
            <br><a href="login.php">Go back to Login</a>
        </div>
    <?php endif; ?>

    <?php if ($error && !$demoMode): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="message success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST">
        <?php if ($step === 1): ?>
            <input type="email" name="email" placeholder="Enter your email" required <?= $demoMode ? 'disabled' : '' ?>>
            <button type="submit" name="send_otp" <?= $demoMode ? 'disabled class="btn-disabled"' : '' ?>>Send OTP</button>

        <?php elseif ($step === 2): ?>
            <input type="text" name="otp" placeholder="Enter OTP" required>
            <button type="submit" name="verify_otp">Verify OTP</button>

        <?php elseif ($step === 3): ?>
            <input type="password" name="new_password" placeholder="New Password" required>
            <input type="password" name="confirm_password" placeholder="Confirm Password" required>
            <button type="submit" name="reset_password">Reset Password</button>
        <?php endif; ?>
    </form>

    <p class="back-link"><a href="login.php">Back to Login</a></p>
</div>
</body>
</html>
