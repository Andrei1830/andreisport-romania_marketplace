<?php
require "../config.php";

if (isset($_SESSION['user'])) {
    header("Location: profile.php");
    exit;
}

$error   = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $email      = trim($_POST['email']);
    $phone      = trim($_POST['phone']);
    $country    = trim($_POST['country']);
    $city       = trim($_POST['city']);
    $password   = $_POST['password'];
    $confirm    = $_POST['confirm_password'];

    if ($password !== $confirm) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Check duplicate email
        $check = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "An account with this email already exists.";
        } else {

            // Handle optional profile photo
            $profileImageName = null;
            if (!empty($_FILES['profile_image']['name'])) {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                if (in_array($_FILES['profile_image']['type'], $allowedTypes)) {
                    $ext      = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                    $newName  = "user_reg_" . time() . "." . $ext;
                    $uploadDir = "../uploads/profiles/";
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                    move_uploaded_file($_FILES['profile_image']['tmp_name'], $uploadDir . $newName);
                    $profileImageName = $newName;
                } else {
                    $error = "Invalid image type. Only JPG, PNG or WEBP allowed.";
                }
            }

            if (!$error) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $role = "user";

                $stmt = $conn->prepare("
                    INSERT INTO users (first_name, last_name, email, phone, country, city, password, role, profile_image)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param("sssssssss",
                    $first_name, $last_name, $email,
                    $phone, $country, $city,
                    $hash, $role, $profileImageName
                );

                if ($stmt->execute()) {
                    $success = "Account created successfully! You can now log in.";
                } else {
                    $error = "Registration failed. Please try again.";
                }
                $stmt->close();
            }
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — AndreiSport</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .avatar-preview {
            width: 90px; height: 90px;
            border-radius: 50%; object-fit: cover;
            margin: 0 auto 14px;
            display: block;
            border: 3px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.08);
        }
        .file-label {
            display: block;
            font-size: 12px;
            text-align: left;
            margin-bottom: 4px;
            opacity: 0.6;
            letter-spacing: 0.5px;
        }
    </style>
</head>
<body class="login-body">

<button class="theme-toggle" onclick="toggleTheme()" title="Toggle theme">🌙</button>

<div class="login-box" style="width:420px; max-width:95vw;">

    <div class="login-logo">
        <img src="../assets/images/logo.png" alt="AndreiSport Logo">
    </div>

    <h2>Create Account</h2>

    <?php if ($error): ?>
        <p class="msg-error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p class="msg-success"><?= htmlspecialchars($success) ?></p>
        <div class="forgot-wrapper" style="margin-top:12px;">
            <a href="login.php" class="forgot-link">→ Go to Login</a>
        </div>
    <?php else: ?>

    <form method="POST" enctype="multipart/form-data">

        <!-- Profile photo preview -->
        <img id="avatarPreview"
             src="../uploads/profiles/default_1.png"
             alt="Preview"
             class="avatar-preview">

        <span class="file-label">Profile Photo (optional)</span>
        <input type="file" name="profile_image" id="profileImageInput"
               accept="image/jpeg,image/png,image/webp"
               onchange="previewAvatar(this)">

        <input type="text"  name="first_name" placeholder="First Name" required>
        <input type="text"  name="last_name"  placeholder="Last Name"  required>
        <input type="email" name="email"      placeholder="Email address" required>
        <input type="text"  name="phone"      placeholder="Phone (optional)">
        <input type="text"  name="country"    placeholder="Country (optional)">
        <input type="text"  name="city"       placeholder="City (optional)">

        <div class="password-wrapper">
            <input type="password" name="password" id="password"
                   placeholder="Password (min 6 chars)" required>
            <span class="toggle-password" onclick="togglePassword('password','tp1')" id="tp1">👁️</span>
        </div>

        <div class="password-wrapper">
            <input type="password" name="confirm_password" id="confirm"
                   placeholder="Confirm Password" required>
            <span class="toggle-password" onclick="togglePassword('confirm','tp2')" id="tp2">👁️</span>
        </div>

        <button type="submit">Register</button>

    </form>

    <?php endif; ?>

    <div class="forgot-wrapper" style="margin-top:15px;">
        <a href="login.php" class="forgot-link">Already have an account? Login</a>
    </div>
    <div class="forgot-wrapper" style="margin-top:8px;">
        <a href="../index.php" class="forgot-link">← Back to Home</a>
    </div>

</div>

<script>
function previewAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => document.getElementById('avatarPreview').src = e.target.result;
        reader.readAsDataURL(input.files[0]);
    }
}

function togglePassword(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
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