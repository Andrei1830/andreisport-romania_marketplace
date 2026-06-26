<?php
require __DIR__ . "/config.php";

$token = $_GET['token'] ?? '';

$stmt = $conn->prepare(
    "SELECT id FROM users WHERE reset_token=? AND reset_expires > NOW()"
);
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Invalid or expired token.");
}

$user = $result->fetch_assoc();

$msg = "";
$msgType = ""; // success | error

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($password !== $confirm) {
        $msg = "Passwords do not match.";
        $msgType = "error";
    } elseif (strlen($password) < 8) {
        $msg = "Password must be at least 8 characters.";
        $msgType = "error";
    } else {

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $update = $conn->prepare(
            "UPDATE users
             SET password=?, reset_token=NULL, reset_expires=NULL
             WHERE id=?"
        );
        $update->bind_param("si", $hash, $user['id']);
        $update->execute();

        $msg = "Password updated successfully.";
        $msgType = "success";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="login-body">

<!-- 🌙 THEME TOGGLE -->
<button class="theme-toggle" onclick="toggleTheme()" title="Toggle theme">
    🌙
</button>

<div class="login-box">

    <div class="login-logo">
        <img src="assets/images/logo.png" alt="Logo">
    </div>

    <h2>Reset Password</h2>

    <?php if ($msg): ?>
        <p class="msg-<?= $msgType ?>">
            <?= htmlspecialchars($msg) ?>
        </p>
    <?php endif; ?>

    <?php if ($msgType !== "success"): ?>
        <form method="post">

            <!-- NEW PASSWORD -->
            <div class="password-wrapper">
                <input
                    type="password"
                    name="password"
                    id="password"
                    placeholder="New password"
                    required
                >
                <span
                    class="toggle-password"
                    onclick="togglePassword('password', this)"
                    title="Show / hide password"
                >
                    👁️
                </span>
            </div>

            <!-- CONFIRM PASSWORD -->
            <div class="password-wrapper">
                <input
                    type="password"
                    name="confirm_password"
                    id="confirm_password"
                    placeholder="Confirm new password"
                    required
                >
                <span
                    class="toggle-password"
                    onclick="togglePassword('confirm_password', this)"
                    title="Show / hide password"
                >
                    👁️
                </span>
            </div>

            <button type="submit">Reset password</button>

        </form>
    <?php else: ?>

        <div class="forgot-wrapper">
            <a href="admin/login.php" class="forgot-link">
                Go to login
            </a>
        </div>

    <?php endif; ?>

</div>

<!-- 🧠 SCRIPTS -->
<script>
/* SHOW / HIDE PASSWORD */
function togglePassword(inputId, icon) {
    const input = document.getElementById(inputId);

    if (input.type === "password") {
        input.type = "text";
        icon.textContent = "🙈";
    } else {
        input.type = "password";
        icon.textContent = "👁️";
    }
}

/* THEME TOGGLE */
function toggleTheme() {
    const body = document.body;
    const btn = document.querySelector('.theme-toggle');

    body.classList.add('theme-transition');

    setTimeout(() => {
        body.classList.toggle('light-mode');
        btn.textContent = body.classList.contains('light-mode') ? '☀️' : '🌙';
        localStorage.setItem(
            'theme',
            body.classList.contains('light-mode') ? 'light' : 'dark'
        );
    }, 50);

    setTimeout(() => {
        body.classList.remove('theme-transition');
    }, 300);
}

/* LOAD SAVED THEME */
(function () {
    const savedTheme = localStorage.getItem('theme');
    const btn = document.querySelector('.theme-toggle');

    if (savedTheme === 'light') {
        document.body.classList.add('light-mode');
        btn.textContent = '☀️';
    }
})();
</script>

</body>
</html>
