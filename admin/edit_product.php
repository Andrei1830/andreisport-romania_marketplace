<?php
require "../config.php";

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$productId = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT * FROM products WHERE id=? LIMIT 1");
$stmt->bind_param("i", $productId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    header("Location: dashboard.php");
    exit;
}

$product = $result->fetch_assoc();
$stmt->close();

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category = trim($_POST['category']);
    $title = trim($_POST['title']);
    $quantity = (int)$_POST['quantity'];
    $price = (float)$_POST['price'];

    $uploadDir = "../uploads/products/";
    $allowed = ['jpg','jpeg','png','webp'];

    function uploadOptional($file, $uploadDir, $allowed, $oldImage) {

        if ($file['error'] !== 0) {
            return $oldImage; // păstrăm vechea imagine
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            return $oldImage;
        }

        $newName = uniqid() . "." . $ext;

        if (move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {

            // Ștergem imaginea veche dacă există
            if (!empty($oldImage) && file_exists($uploadDir . $oldImage)) {
                unlink($uploadDir . $oldImage);
            }

            return $newName;
        }

        return $oldImage;
    }

    $mainImage = uploadOptional($_FILES['main_image'], $uploadDir, $allowed, $product['main_image']);
    $img1 = uploadOptional($_FILES['image_1'], $uploadDir, $allowed, $product['image_1']);
    $img2 = uploadOptional($_FILES['image_2'], $uploadDir, $allowed, $product['image_2']);
    $img3 = uploadOptional($_FILES['image_3'], $uploadDir, $allowed, $product['image_3']);

    $stmt = $conn->prepare("
        UPDATE products SET
            category=?,
            title=?,
            main_image=?,
            image_1=?,
            image_2=?,
            image_3=?,
            quantity=?,
            price=?
        WHERE id=?
    ");

    $stmt->bind_param(
        "ssssssidi",
        $category,
        $title,
        $mainImage,
        $img1,
        $img2,
        $img3,
        $quantity,
        $price,
        $productId
    );

    if ($stmt->execute()) {
        $message = "Product updated successfully!";
        $messageType = "success";
    } else {
        $message = "Database error.";
        $messageType = "error";
    }

    $stmt->close();

    // Reîncărcăm datele actualizate
    $stmt = $conn->prepare("SELECT * FROM products WHERE id=? LIMIT 1");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Edit Product</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body class="dashboard-body">

<button class="theme-toggle" onclick="toggleTheme()">🌙</button>

<div class="dashboard-container">

<div class="edit-profile-box">

    <h2>Edit Product</h2>

    <?php if ($message): ?>
        <p class="<?= $messageType === 'success' ? 'msg-success' : 'msg-error' ?>">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <input type="text" name="category"
               value="<?= htmlspecialchars($product['category']) ?>" required>

        <input type="text" name="title"
               value="<?= htmlspecialchars($product['title']) ?>" required>

        <p>Current Images:</p>

        <img src="../uploads/products/<?= htmlspecialchars($product['main_image']) ?>" width="80">
        <img src="../uploads/products/<?= htmlspecialchars($product['image_1']) ?>" width="80">
        <img src="../uploads/products/<?= htmlspecialchars($product['image_2']) ?>" width="80">
        <img src="../uploads/products/<?= htmlspecialchars($product['image_3']) ?>" width="80">

        <br><br>

        <label>Replace Main Image (optional)</label>
        <input type="file" name="main_image" accept="image/*">

        <label>Replace Image 1 (optional)</label>
        <input type="file" name="image_1" accept="image/*">

        <label>Replace Image 2 (optional)</label>
        <input type="file" name="image_2" accept="image/*">

        <label>Replace Image 3 (optional)</label>
        <input type="file" name="image_3" accept="image/*">

        <input type="number" name="quantity"
               value="<?= $product['quantity'] ?>" required>

        <input type="number" step="0.01" name="price"
               value="<?= $product['price'] ?>" required>

        <button type="submit">Update Product</button>

    </form>

    <br>
    <a href="manage_products.php" class="card-btn">← Back</a>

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