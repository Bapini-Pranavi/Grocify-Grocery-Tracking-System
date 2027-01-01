<?php
session_start();
require_once '../config/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ../dashboard/index.php');
    exit();
}

$error = '';

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare('SELECT id, name, password, is_verified FROM users WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->bind_result($id, $name, $hashed_pass, $verified);

    if ($stmt->fetch()) {
        if (!$verified) {
            $error = 'Please verify your email first.';
        } elseif (password_verify($password, $hashed_pass)) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $id;
            $_SESSION['name'] = $name;

            $stmt->close();
            header('Location: ../dashboard/index.php');
            exit();
        } else {
            $error = 'Wrong password.';
        }
    } else {
        $error = 'No user found with that email.';
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Grocify</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="auth-box">
        <h2>Login to <span style="color:#4c4cff;">Grocify</span></h2>

        <?php if ($error): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" id="loginForm">
            <input type="email" name="email" id="loginEmail" placeholder="Email" required>
            <input type="password" name="password" id="loginPassword" placeholder="Password" required>
            <button name="login" type="submit">Login</button>
        </form>

        <div class="demo-section">
            <div class="demo-divider"><span>or explore instantly</span></div>
            <button type="button" class="demo-btn" id="demoLoginBtn">Try Demo Account</button>
            <p class="demo-hint"><code>demo@grocify.app</code> / <code>DemoUser@2026</code></p>
        </div>

        <div class="link">
            New user? <a href="register.php">Register here</a><br>
            <a href="forgot_password.php">Forgot password?</a>
        </div>
    </div>

    <script>
        document.getElementById('demoLoginBtn').addEventListener('click', function () {
            document.getElementById('loginEmail').value = 'demo@grocify.app';
            document.getElementById('loginPassword').value = 'DemoUser@2026';

            const form = document.getElementById('loginForm');
            const submitInput = document.createElement('input');
            submitInput.type = 'hidden';
            submitInput.name = 'login';
            submitInput.value = '1';
            form.appendChild(submitInput);
            form.submit();
        });
    </script>
</body>
</html>
