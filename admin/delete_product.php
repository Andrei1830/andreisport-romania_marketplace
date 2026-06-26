<?php
require "../config.php";

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: manage_products.php");
    exit;
}

$productId = (int)$_GET['id'];

/* Luăm produsul pentru a șterge imaginile */
$stmt = $conn->prepare("SELECT * FROM products WHERE id=? LIMIT 1");
$stmt->bind_param("i", $productId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    header("Location: manage_products.php");
    exit;
}

$product = $result->fetch_assoc();
$stmt->close();

$uploadDir = "../uploads/products/";

/* Ștergem imaginile */
$images = [
    $product['main_image'],
    $product['image_1'],
    $product['image_2'],
    $product['image_3']
];

foreach ($images as $img) {
    if (!empty($img) && file_exists($uploadDir . $img)) {
        unlink($uploadDir . $img);
    }
}

/* Ștergem produsul */
$stmt = $conn->prepare("DELETE FROM products WHERE id=?");
$stmt->bind_param("i", $productId);
$stmt->execute();
$stmt->close();

header("Location: manage_products.php");
exit;
?>