<?php
require "../config.php"; // session_start() DOAR în config.php

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$adminId = $_SESSION['admin']['id'];

/* =========================
   LUĂM ADMINUL DIN DB
========================= */
$stmt = $conn->prepare("SELECT * FROM users WHERE id=? AND role='admin' LIMIT 1");
$stmt->bind_param("i", $adminId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$admin = $result->fetch_assoc();
$stmt->close();

$_SESSION['admin'] = $admin;

/* =========================
   PROFILE IMAGE
========================= */
$serverPath  = __DIR__ . "/../uploads/profiles/";
$browserPath = "../uploads/profiles/";
$defaultImg  = "default.png";

if (!empty($admin['profile_image']) &&
    file_exists($serverPath . $admin['profile_image'])) {
    $img = $browserPath . $admin['profile_image'];
} else {
    $img = $browserPath . $defaultImg;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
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
        <h2>Admin Panel</h2>
    </div>

    <div class="nav-right">
        <img src="<?= htmlspecialchars($img) ?>" 
             alt="Profile" 
             class="nav-profile-pic">
        <span class="nav-name">
            <?= htmlspecialchars($admin['first_name']) ?>
        </span>
    </div>

    <nav class="nav-links">
    <a href="../index.php">Home</a>
    <a href="add_product.php">Add Product</a>
    <a href="manage_products.php">Manage Products</a>
    <a href="orders.php">Orders</a>
    <a href="edit_profile.php">Edit Profile</a>
    <a href="logout.php" class="logout">Logout</a>
</nav>
</header>

<!-- =========================
     MAIN CONTENT
========================= -->
<div class="dashboard-container">
    <h1>
        Welcome, <?= htmlspecialchars($admin['first_name']) ?> 👋
    </h1>

    <div class="dashboard-cards">
        <div class="card">
            <div class="card-icon">
        🛒
    </div>
            <h3>Add New Product</h3>
            <p>Create and publish a new sporting product.</p>
            <a href="add_product.php" class="card-btn">
                Add Product
            </a>
        </div>
        <div class="card">
    <div class="card-icon">
        📦
    </div>

    <h3>Manage Products</h3>
    <p>Edit or manage existing products.</p>

    <a href="manage_products.php" class="card-btn">
        Manage Products
    </a>
    </div>
        <div class="card">
            <div class="card-icon">
        👤
    </div>
            <h3>Edit Profile</h3>
            <p>Update your personal information and photo.</p>
            <a href="edit_profile.php" class="card-btn">
                Edit Profile
            </a>
        </div>
        <div class="card">
            <div class="card-icon">📋</div>
            <h3>Orders</h3>
            <p>View and manage customer orders.</p>
            <a href="orders.php" class="card-btn">
                View Orders
            </a>
        </div>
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