<?php
require "../config.php";

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category = trim($_POST['category']);
    $title = trim($_POST['title']);
    $quantity = (int)$_POST['quantity'];
    $price = (float)$_POST['price'];

    $uploadDir = "../uploads/products/";

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $allowed = ['jpg','jpeg','png','webp'];

    function uploadImageRequired($file, $uploadDir, $allowed) {

        if ($file['error'] !== 0) {
            return false;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            return false;
        }

        $newName = uniqid() . "." . $ext;

        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
            return false;
        }

        return $newName;
    }

    $mainImage = uploadImageRequired($_FILES['main_image'], $uploadDir, $allowed);
    $img1 = uploadImageRequired($_FILES['image_1'], $uploadDir, $allowed);
    $img2 = uploadImageRequired($_FILES['image_2'], $uploadDir, $allowed);
    $img3 = uploadImageRequired($_FILES['image_3'], $uploadDir, $allowed);

    if (!$mainImage || !$img1 || !$img2 || !$img3) {

        $message = "All 4 images are required and must be JPG, PNG or WEBP.";
        $messageType = "error";

    } else {

        $stmt = $conn->prepare("
            INSERT INTO products
            (category, title, main_image, image_1, image_2, image_3, quantity, price)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "ssssssid",
            $category,
            $title,
            $mainImage,
            $img1,
            $img2,
            $img3,
            $quantity,
            $price
        );

        if ($stmt->execute()) {
            $message = "Product added successfully!";
            $messageType = "success";
        } else {
            $message = "Database error.";
            $messageType = "error";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body class="dashboard-body">

<button class="theme-toggle" onclick="toggleTheme()" title="Toggle theme">
    🌙
</button>

<div class="dashboard-container">

    <div class="edit-profile-box">

        <h2>Add New Product</h2>

        <?php if ($message): ?>
            <p class="<?= $messageType === 'success' ? 'msg-success' : 'msg-error' ?>">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <input type="text" name="category" placeholder="Category" required>

            <input type="text" name="title" placeholder="Product Title" required>

            <label>Main Image</label>
            <input type="file" name="main_image" accept="image/*" required>

            <label>Additional Image 1</label>
            <input type="file" name="image_1" accept="image/*" required>

            <label>Additional Image 2</label>
            <input type="file" name="image_2" accept="image/*" required>

            <label>Additional Image 3</label>
            <input type="file" name="image_3" accept="image/*" required>

            <input type="number" name="quantity" placeholder="Quantity" min="1" required>

            <input type="number" step="0.01" name="price" placeholder="Price (€)" min="0" required>

            <button type="submit">Add Product</button>

        </form>

        <br>
        <a href="dashboard.php" class="card-btn">← Back to Dashboard</a>

    </div>

</div>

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