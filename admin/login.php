<?php
require __DIR__ . "/../config.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare(
        "SELECT * FROM users WHERE email = ? AND role = 'admin' LIMIT 1"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $admin = $result->fetch_assoc();

        if (password_verify($password, $admin['password'])) {
            $_SESSION['admin'] = $admin;
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Incorrect password";
        }
    } else {
        $error = "Admin account not found";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body class="login-body">

<!-- THEME TOGGLE -->
<button class="theme-toggle" onclick="toggleTheme()" title="Toggle theme">
    🌙
</button>

<div class="login-box">

    <!-- LOGO -->
    <div class="login-logo">
        <img src="../assets/images/logo.png" alt="Marketplace Logo">
    </div>

    <h2>Admin Login</h2>

    <?php if ($error): ?>
        <p class="error"><?= $error ?></p>
    <?php endif; ?>

    <form method="post">

        <input
            type="email"
            name="email"
            placeholder="Admin email"
            required
        >

        <div class="password-wrapper">
            <input
                type="password"
                name="password"
                id="password"
                placeholder="Password"
                required
            >
            <span
                class="toggle-password"
                id="togglePassword"
                onclick="togglePassword()"
                title="Show / hide password"
            >
                👁️
            </span>
        </div>

        <button type="submit">Login</button>
        <div class="forgot-wrapper">
    <a href="../forgot_password.php" class="forgot-link">
        Forgot password?
    </a>
</div>
    </form>
</div>

<script>
/* SHOW / HIDE PASSWORD */
function togglePassword() {
    const input = document.getElementById("password");
    const icon = document.getElementById("togglePassword");

    if (input.type === "password") {
        input.type = "text";
        icon.textContent = "🙈";
    } else {
        input.type = "password";
        icon.textContent = "👁️";
    }
}

/* THEME TOGGLE WITH SMOOTH FADE */
function toggleTheme() {
    const body = document.body;
    const btn = document.querySelector(".theme-toggle");

    body.classList.add("theme-transition");

    setTimeout(() => {
        body.classList.toggle("light-mode");

        if (body.classList.contains("light-mode")) {
            btn.textContent = "☀️";
            localStorage.setItem("theme", "light");
        } else {
            btn.textContent = "🌙";
            localStorage.setItem("theme", "dark");
        }
    }, 50);

    setTimeout(() => {
        body.classList.remove("theme-transition");
    }, 300);
}

/* LOAD SAVED THEME */
(function () {
    const savedTheme = localStorage.getItem("theme");
    const btn = document.querySelector(".theme-toggle");

    if (savedTheme === "light") {
        document.body.classList.add("light-mode");
        btn.textContent = "☀️";
    }
})();
</script>

</body>
</html>
