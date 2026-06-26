<?php
require "../config.php";

// Already logged in → go to profile
if (isset($_SESSION['user'])) {
    header("Location: profile.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND role='user' LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user'] = $user;
            header("Location: profile.php");
            exit;
        } else {
            $error = "Incorrect password.";
        }
    } else {
        $error = "No account found with this email.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login — AndreiSport</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body class="login-body">

<button class="theme-toggle" onclick="toggleTheme()" title="Toggle theme">🌙</button>

<div class="login-box">

    <div class="login-logo">
        <img src="../assets/images/logo.png" alt="AndreiSport Logo">
    </div>

    <h2>Login</h2>

    <?php if ($error): ?>
        <p class="msg-error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <input type="email" name="email" placeholder="Email address" required>

        <div class="password-wrapper">
            <input type="password" name="password" id="password" placeholder="Password" required>
            <span class="toggle-password" onclick="togglePassword()" title="Show / hide password">👁️</span>
        </div>

        <button type="submit">Login</button>

    </form>

    <div class="forgot-wrapper" style="margin-top:15px;">
        <a href="register.php" class="forgot-link">Don't have an account? Register</a>
    </div>

    <div class="forgot-wrapper" style="margin-top:8px;">
        <a href="../index.php" class="forgot-link">← Back to Home</a>
    </div>

</div>

<script>
function togglePassword() {
    const input = document.getElementById("password");
    const icon  = document.querySelector(".toggle-password");
    if (input.type === "password") { input.type = "text";     icon.textContent = "🙈"; }
    else                           { input.type = "password"; icon.textContent = "👁️"; }
}

function toggleTheme() {
    document.body.classList.toggle("light-mode");
    const btn = document.querySelector(".theme-toggle");
    const isLight = document.body.classList.contains("light-mode");
    btn.textContent = isLight ? "☀️" : "🌙";
    localStorage.setItem("theme", isLight ? "light" : "dark");
}

(function() {
    if (localStorage.getItem("theme") === "light") {
        document.body.classList.add("light-mode");
        document.querySelector(".theme-toggle").textContent = "☀️";
    }
})();
</script>

</body>
</html>