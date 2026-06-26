<?php
require "../config.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// Reload from DB
$stmt = $conn->prepare("SELECT * FROM users WHERE id=? AND role='user' LIMIT 1");
$stmt->bind_param("i", $_SESSION['user']['id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();
$_SESSION['user'] = $user;

$msg     = "";
$msgType = "";

/* =============================
   UPDATE PROFILE
============================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $phone      = trim($_POST['phone']);
    $country    = trim($_POST['country']);
    $city       = trim($_POST['city']);
    $new_pass   = $_POST['new_password'];
    $confirm    = $_POST['confirm_password'];

    $profileImageName = $user['profile_image'];

    /* ---- PROFILE PHOTO ---- */
    if (!empty($_FILES['profile_image']['name'])) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

        if (in_array($_FILES['profile_image']['type'], $allowedTypes)) {
            $ext      = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
            $newName  = "user_" . $user['id'] . "_" . time() . "." . $ext;
            $uploadDir = "../uploads/profiles/";
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            move_uploaded_file($_FILES['profile_image']['tmp_name'], $uploadDir . $newName);
            $profileImageName = $newName;
        } else {
            $msg     = "Invalid image type. Only JPG, PNG or WEBP allowed.";
            $msgType = "error";
        }
    }

    /* ---- PASSWORD CHANGE (optional) ---- */
    $passwordError = "";
    if (!empty($new_pass)) {
        if (strlen($new_pass) < 6) {
            $passwordError = "New password must be at least 6 characters.";
        } elseif ($new_pass !== $confirm) {
            $passwordError = "Passwords do not match.";
        }
    }

    if ($passwordError) {
        $msg     = $passwordError;
        $msgType = "error";
    }

    if (!$msg) {
        /* Update info fields */
        $update = $conn->prepare("
            UPDATE users
            SET first_name=?, last_name=?, phone=?, country=?, city=?, profile_image=?
            WHERE id=?
        ");
        $update->bind_param("ssssssi",
            $first_name, $last_name, $phone,
            $country, $city, $profileImageName,
            $user['id']
        );
        $update->execute();
        $update->close();

        /* Update password if provided */
        if (!empty($new_pass)) {
            $hash   = password_hash($new_pass, PASSWORD_DEFAULT);
            $updPw  = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $updPw->bind_param("si", $hash, $user['id']);
            $updPw->execute();
            $updPw->close();
        }

        // Reload session
        $stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $_SESSION['user'] = $user;
        $stmt->close();

        $msg     = "Profile updated successfully.";
        $msgType = "success";
    }
}

/* PROFILE IMAGE PATH */
$uploadPath = "../uploads/profiles/";
$defaultImg = "default_1.png";
$imageFile  = (!empty($user['profile_image']) && file_exists($uploadPath . $user['profile_image']))
              ? $user['profile_image']
              : $defaultImg;
$img = $uploadPath . $imageFile;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — AndreiSport</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .profile-photo-wrapper {
            position: relative;
            width: 100px; height: 100px;
            margin: 0 auto 20px;
            cursor: pointer;
        }
        .profile-photo-wrapper img {
            width: 100px; height: 100px;
            border-radius: 50%; object-fit: cover;
            border: 3px solid rgba(255,255,255,0.2);
            display: block;
            transition: filter 0.2s;
        }
        .profile-photo-wrapper:hover img { filter: brightness(0.6); }
        .photo-overlay {
            position: absolute; inset: 0;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px;
            opacity: 0; transition: opacity 0.2s;
            pointer-events: none;
        }
        .profile-photo-wrapper:hover .photo-overlay { opacity: 1; }
        #profileImageInput { display: none; }

        .section-divider {
            border: none;
            border-top: 1px solid rgba(255,255,255,0.1);
            margin: 18px 0 14px;
        }
        body.light-mode .section-divider { border-top-color: rgba(0,0,0,0.1); }

        .section-label-sm {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            opacity: 0.5;
            text-align: left;
            display: block;
            margin-bottom: 8px;
        }
    </style>
</head>
<body class="dashboard-body">

<button class="theme-toggle" onclick="toggleTheme()" title="Toggle theme">🌙</button>

<!-- NAVBAR -->
<header class="admin-navbar">
    <div class="nav-left">
        <h2>My Profile</h2>
    </div>
    <nav class="nav-links">
        <a href="../index.php">Home</a>
        <a href="logout.php" class="logout">Logout</a>
    </nav>
</header>

<!-- MAIN -->
<div class="dashboard-container">
    <div class="edit-profile-box">

        <?php if ($msg): ?>
            <p class="msg-<?= htmlspecialchars($msgType) ?>" style="margin-bottom:14px;">
                <?= htmlspecialchars($msg) ?>
            </p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <!-- Clickable profile photo -->
            <div class="profile-photo-wrapper" onclick="document.getElementById('profileImageInput').click()">
                <img id="avatarPreview" src="<?= htmlspecialchars($img) ?>" alt="Profile Picture">
                <div class="photo-overlay">📷</div>
            </div>
            <input type="file" name="profile_image" id="profileImageInput"
                   accept="image/jpeg,image/png,image/webp"
                   onchange="previewAvatar(this)">

            <!-- Personal info -->
            <span class="section-label-sm">Personal Info</span>

            <input type="text" name="first_name"
                   value="<?= htmlspecialchars($user['first_name']) ?>"
                   placeholder="First Name" required>

            <input type="text" name="last_name"
                   value="<?= htmlspecialchars($user['last_name']) ?>"
                   placeholder="Last Name" required>

            <input type="text" name="phone"
                   value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                   placeholder="Phone">

            <input type="text" name="country"
                   value="<?= htmlspecialchars($user['country'] ?? '') ?>"
                   placeholder="Country">

            <input type="text" name="city"
                   value="<?= htmlspecialchars($user['city'] ?? '') ?>"
                   placeholder="City">

            <!-- Change password -->
            <hr class="section-divider">
            <span class="section-label-sm">Change Password (optional)</span>

            <div class="password-wrapper">
                <input type="password" name="new_password" id="newPass"
                       placeholder="New Password (min 6 chars)">
                <span class="toggle-password" onclick="togglePassword('newPass','tp1')" id="tp1">👁️</span>
            </div>

            <div class="password-wrapper">
                <input type="password" name="confirm_password" id="confirmPass"
                       placeholder="Confirm New Password">
                <span class="toggle-password" onclick="togglePassword('confirmPass','tp2')" id="tp2">👁️</span>
            </div>

            <button type="submit">Save Changes</button>

        </form>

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