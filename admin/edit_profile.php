<?php
require "../config.php";

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

/* Reîncarcă datele */
$stmt = $conn->prepare("SELECT * FROM users WHERE id=? AND role='admin' LIMIT 1");
$stmt->bind_param("i", $_SESSION['admin']['id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$admin = $result->fetch_assoc();
$stmt->close();

$msg = "";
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

    $profileImageName = $admin['profile_image'];

    /* IMAGE UPLOAD */
    if (!empty($_FILES['profile_image']['name'])) {

        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

        if (in_array($_FILES['profile_image']['type'], $allowedTypes)) {

            $ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
            $newName = "admin_" . $admin['id'] . "_" . time() . "." . $ext;

            $uploadDir = "../uploads/profiles/";

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            move_uploaded_file(
                $_FILES['profile_image']['tmp_name'],
                $uploadDir . $newName
            );

            $profileImageName = $newName;
        } else {
            $msg = "Invalid image type. Only JPG, PNG or WEBP allowed.";
            $msgType = "error";
        }
    }

    if (!$msg) {

        $update = $conn->prepare("
            UPDATE users 
            SET first_name=?, last_name=?, phone=?, country=?, city=?, profile_image=?
            WHERE id=?
        ");

        $update->bind_param(
            "ssssssi",
            $first_name,
            $last_name,
            $phone,
            $country,
            $city,
            $profileImageName,
            $admin['id']
        );

        $update->execute();

        /* Reîncarcă datele */
        $stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
        $stmt->bind_param("i", $admin['id']);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $_SESSION['admin'] = $admin;

        $msg = "Profile updated successfully.";
        $msgType = "success";
    }
}

/* PROFILE IMAGE PATH */
$uploadPath = "../uploads/profiles/";
$defaultImg = "default_1.png";

$imageFile = !empty($admin['profile_image']) && 
             file_exists($uploadPath . $admin['profile_image'])
             ? $admin['profile_image']
             : $defaultImg;

$img = $uploadPath . $imageFile;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body class="dashboard-body">

<!-- =========================
     THEME TOGGLE
========================= -->
<button class="theme-toggle" onclick="toggleTheme()" title="Toggle theme">
    🌙
</button>

<!-- =========================
     NAVBAR
========================= -->
<header class="admin-navbar">
    <div class="nav-left">
        <h2>Edit Profile</h2>
    </div>

    <nav class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php" class="logout">Logout</a>
    </nav>
</header>

<!-- =========================
     MAIN CONTENT
========================= -->
<div class="dashboard-container">

    <div class="edit-profile-box">

        <img src="<?= htmlspecialchars($img) ?>" 
             alt="Profile Picture" 
             class="edit-profile-pic">

        <?php if ($msg): ?>
            <p class="msg-<?= htmlspecialchars($msgType) ?>">
                <?= htmlspecialchars($msg) ?>
            </p>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">

            <input type="text" name="first_name"
                   value="<?= htmlspecialchars($admin['first_name']) ?>"
                   placeholder="First Name" required>

            <input type="text" name="last_name"
                   value="<?= htmlspecialchars($admin['last_name']) ?>"
                   placeholder="Last Name" required>

            <input type="text" name="phone"
                   value="<?= htmlspecialchars($admin['phone']) ?>"
                   placeholder="Phone">

            <input type="text" name="country"
                   value="<?= htmlspecialchars($admin['country']) ?>"
                   placeholder="Country">

            <input type="text" name="city"
                   value="<?= htmlspecialchars($admin['city']) ?>"
                   placeholder="City">

            <input type="file" name="profile_image" accept="image/jpeg,image/png,image/webp">

            <button type="submit">Save Changes</button>

        </form>

    </div>

</div>

<!-- =========================
     THEME SCRIPT
========================= -->
<script>
function toggleTheme() {
    const body = document.body;
    const btn = document.querySelector(".theme-toggle");

    body.classList.toggle("light-mode");

    if (body.classList.contains("light-mode")) {
        btn.textContent = "☀️";
        localStorage.setItem("theme", "light");
    } else {
        btn.textContent = "🌙";
        localStorage.setItem("theme", "dark");
    }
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