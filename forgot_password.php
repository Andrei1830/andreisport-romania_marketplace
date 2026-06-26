<?php
require __DIR__ . "/config.php";
require __DIR__ . "/config/mail.php";

$msg = "";
$msgType = ""; // success | error

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);

    $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $token   = bin2hex(random_bytes(32));
        $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

        $update = $conn->prepare(
            "UPDATE users SET reset_token=?, reset_expires=? WHERE email=?"
        );
        $update->bind_param("sss", $token, $expires, $email);
        $update->execute();

        $link = "http://localhost/marketplace/reset_password.php?token=$token";

        if (sendResetEmail($email, $link)) {
            $msg = "Reset link sent. Check your email.";
            $msgType = "success";
        } else {
            $msg = "Failed to send email.";
            $msgType = "error";
        }

    } else {
        $msg = "Email not found.";
        $msgType = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password</title>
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

    <h2>Forgot Password</h2>

    <?php if ($msg): ?>
        <p class="msg-<?= $msgType ?>">
            <?= htmlspecialchars($msg) ?>
        </p>
    <?php endif; ?>

    <form method="post">

        <input
            type="email"
            name="email"
            placeholder="Your email address"
            required
        >

        <button type="submit">Send reset link</button>

        <div class="forgot-wrapper">
            <a href="admin/login.php" class="forgot-link">
                Back to login
            </a>
        </div>

    </form>
</div>

<!-- 🧠 DARK / LIGHT SCRIPT -->
<script>
function toggleTheme() {
    const body = document.body;
    const btn = document.querySelector('.theme-toggle');

    body.classList.add('theme-transition');

    setTimeout(() => {
        body.classList.toggle('light-mode');

        if (body.classList.contains('light-mode')) {
            btn.textContent = '☀️';
            localStorage.setItem('theme', 'light');
        } else {
            btn.textContent = '🌙';
            localStorage.setItem('theme', 'dark');
        }
    }, 50);

    setTimeout(() => {
        body.classList.remove('theme-transition');
    }, 300);
}

// LOAD SAVED THEME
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
