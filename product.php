<?php
require "config.php";

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: shop.php"); exit; }

$stmt = $conn->prepare("SELECT * FROM products WHERE id=? AND quantity > 0 LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) { header("Location: shop.php"); exit; }
$p = $result->fetch_assoc();
$stmt->close();

$loggedUser = $_SESSION['user'] ?? null;

$orderMsg = ""; $orderMsgType = "";
$reviewMsg = ""; $reviewMsgType = "";

/* =====================
   HANDLE BUY
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'buy') {
    if (!$loggedUser) {
        header("Location: user/login.php");
        exit;
    }
    $qty = max(1, (int)($_POST['qty'] ?? 1));
    if ($qty > $p['quantity']) {
        $orderMsg = "Not enough stock. Only " . $p['quantity'] . " available.";
        $orderMsgType = "error";
    } else {
        $total       = $qty * $p['price'];
        $productName = $p['title'];
        $userName    = $loggedUser['first_name'] . ' ' . $loggedUser['last_name'];

        $ins = $conn->prepare("INSERT INTO orders (user_id, product_id, product_name, user_name, quantity, total_price) VALUES (?,?,?,?,?,?)");
        $ins->bind_param("iissid", $loggedUser['id'], $p['id'], $productName, $userName, $qty, $total);
        if ($ins->execute()) {
            // Decrease stock
            $upd = $conn->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
            $upd->bind_param("ii", $qty, $p['id']);
            $upd->execute();
            $upd->close();
            $orderMsg = "Order placed successfully! We'll contact you soon.";
            $orderMsgType = "success";
            // Reload product to get updated qty
            $stmt2 = $conn->prepare("SELECT * FROM products WHERE id=? LIMIT 1");
            $stmt2->bind_param("i", $p['id']);
            $stmt2->execute();
            $p = $stmt2->get_result()->fetch_assoc();
            $stmt2->close();
        } else {
            $orderMsg = "Order failed. Please try again.";
            $orderMsgType = "error";
        }
        $ins->close();
    }
}

/* =====================
   HANDLE REVIEW
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'review') {
    if (!$loggedUser) {
        header("Location: user/login.php");
        exit;
    }
    $rating   = max(1, min(5, (int)$_POST['rating']));
    $comment  = trim($_POST['comment']);
    $userName = $loggedUser['first_name'] . ' ' . $loggedUser['last_name'];

    // Check if already reviewed
    $chk = $conn->prepare("SELECT id FROM reviews WHERE user_id=? AND product_id=? LIMIT 1");
    $chk->bind_param("ii", $loggedUser['id'], $p['id']);
    $chk->execute();
    $chk->store_result();

    if ($chk->num_rows > 0) {
        // Update existing review
        $upd = $conn->prepare("UPDATE reviews SET rating=?, comment=?, user_name=? WHERE user_id=? AND product_id=?");
        $upd->bind_param("issii", $rating, $comment, $userName, $loggedUser['id'], $p['id']);
        $upd->execute(); $upd->close();
        $reviewMsg = "Your review has been updated.";
    } else {
        $ins = $conn->prepare("INSERT INTO reviews (user_id, user_name, product_id, rating, comment) VALUES (?,?,?,?,?)");
        $ins->bind_param("isiiis", $loggedUser['id'], $userName, $p['id'], $rating, $comment);
        $ins->execute(); $ins->close();
        $reviewMsg = "Review submitted. Thank you!";
    }
    $chk->close();
    $reviewMsgType = "success";
}

/* =====================
   LOAD REVIEWS
===================== */
$reviewsStmt = $conn->prepare("
    SELECT r.*
    FROM reviews r
    WHERE r.product_id = ?
    ORDER BY r.created_at DESC
");
$reviewsStmt->bind_param("i", $p['id']);
$reviewsStmt->execute();
$reviews = $reviewsStmt->get_result();
$reviewsStmt->close();

/* Average rating */
$avgStmt = $conn->prepare("SELECT AVG(rating) as avg, COUNT(*) as cnt FROM reviews WHERE product_id=?");
$avgStmt->bind_param("i", $p['id']);
$avgStmt->execute();
$avgData = $avgStmt->get_result()->fetch_assoc();
$avgStmt->close();
$avgRating = round($avgData['avg'] ?? 0, 1);
$reviewCount = $avgData['cnt'] ?? 0;

/* User's existing review */
$myReview = null;
if ($loggedUser) {
    $myStmt = $conn->prepare("SELECT * FROM reviews WHERE user_id=? AND product_id=? LIMIT 1");
    $myStmt->bind_param("ii", $loggedUser['id'], $p['id']);
    $myStmt->execute();
    $myReview = $myStmt->get_result()->fetch_assoc();
    $myStmt->close();
}

/* Related products */
$related = $conn->prepare("SELECT * FROM products WHERE category=? AND id!=? AND quantity>0 ORDER BY created_at DESC LIMIT 4");
$related->bind_param("si", $p['category'], $p['id']);
$related->execute();
$relatedProducts = $related->get_result();
$related->close();

$images = array_filter([
    $p['main_image'],
    $p['image_1'] ?? null,
    $p['image_2'] ?? null,
    $p['image_3'] ?? null,
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($p['title']) ?> — AndreiSport</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Barlow:ital,wght@0,300;0,400;0,600;0,700;1,300&display=swap" rel="stylesheet">
    <style>
        :root {
            --gold:    #c9a84c;
            --gold-lt: #e8c97a;
            --dark:    #0a0a0a;
            --dark2:   #111111;
            --dark3:   #181818;
            --dark4:   #242424;
            --white:   #f5f5f0;
            --red:     #c0392b;
        }

        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        html { scroll-behavior: smooth; }
        body { background: var(--dark); color: var(--white); font-family: 'Barlow', sans-serif; overflow-x: hidden; }

        /* NAVBAR */
        nav {
            position: fixed; top:0; left:0; right:0; z-index:1000;
            display:flex; align-items:center; justify-content:space-between;
            padding:0 60px; height:72px;
            background:rgba(10,10,10,0.95);
            border-bottom:1px solid rgba(201,168,76,0.2);
            backdrop-filter: blur(20px);
        }
        .nav-logo { font-family:'Bebas Neue',sans-serif; font-size:26px; letter-spacing:3px; color:var(--white); text-decoration:none; }
        .nav-logo span { color:var(--gold); }
        .nav-links { display:flex; align-items:center; gap:28px; list-style:none; }
        .nav-links a { color:rgba(245,245,240,0.7); text-decoration:none; font-size:13px; font-weight:600; letter-spacing:1.5px; text-transform:uppercase; transition:color 0.2s; }
        .nav-links a:hover { color:var(--white); }
        .nav-cta { padding:9px 22px; background:var(--gold); color:var(--dark)!important; border-radius:2px; font-weight:700!important; }
        .nav-cta:hover { background:var(--gold-lt)!important; }

        /* BREADCRUMB */
        .breadcrumb {
            padding: 90px 60px 0;
            display: flex; align-items: center; gap: 8px;
            font-size: 12px; color: rgba(245,245,240,0.4);
        }
        .breadcrumb a { color: rgba(245,245,240,0.4); text-decoration: none; transition: color 0.2s; }
        .breadcrumb a:hover { color: var(--gold); }
        .breadcrumb span { color: var(--gold); }

        /* PRODUCT SECTION */
        .product-section {
            display: flex;
            gap: 60px;
            padding: 32px 60px 80px;
            max-width: 1300px;
            margin: 0 auto;
        }

        /* GALLERY */
        .gallery { flex: 1; min-width: 0; }

        .gallery-main-wrapper {
            position: relative;
            margin-bottom: 12px;
        }

        .gallery-main {
            width: 100%; aspect-ratio: 1/1;
            object-fit: cover;
            border-radius: 8px;
            transition: opacity 0.3s;
            display: block;
        }

        .gallery-arrow {
            position: absolute; top: 50%; transform: translateY(-50%);
            width: 44px; height: 44px;
            background: rgba(10,10,10,0.75);
            border: 1px solid rgba(201,168,76,0.4);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer;
            color: var(--white);
            font-size: 18px;
            transition: background 0.2s, border-color 0.2s, transform 0.2s;
            user-select: none;
            z-index: 2;
        }
        .gallery-arrow:hover {
            background: var(--gold);
            border-color: var(--gold);
            color: var(--dark);
            transform: translateY(-50%) scale(1.1);
        }
        .gallery-arrow.prev { left: 12px; }
        .gallery-arrow.next { right: 12px; }

        .gallery-thumbs {
            display: flex; gap: 10px; flex-wrap: wrap;
        }

        .gallery-thumb {
            width: 80px; height: 80px;
            object-fit: cover; border-radius: 6px;
            cursor: pointer; opacity: 0.6;
            border: 2px solid transparent;
            transition: opacity 0.2s, border-color 0.2s;
        }
        .gallery-thumb:hover,
        .gallery-thumb.active { opacity: 1; border-color: var(--gold); }

        /* PRODUCT INFO */
        .product-info { flex: 1; min-width: 0; padding-top: 8px; }

        .product-cat-label {
            font-size: 11px; font-weight: 700;
            letter-spacing: 3px; text-transform: uppercase;
            color: var(--gold); margin-bottom: 12px;
            display: flex; align-items: center; gap: 10px;
        }
        .product-cat-label::before {
            content: ''; display: block;
            width: 28px; height: 1px; background: var(--gold);
        }

        .product-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(36px, 5vw, 60px);
            line-height: 0.95; letter-spacing: 1px;
            margin-bottom: 24px;
        }

        .product-price {
            font-size: 36px; font-weight: 700;
            color: var(--gold-lt); margin-bottom: 28px;
        }

        .product-meta {
            display: flex; flex-direction: column; gap: 10px;
            margin-bottom: 32px;
            padding: 20px;
            background: var(--dark3);
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.06);
        }
        .product-meta-row {
            display: flex; align-items: center; justify-content: space-between;
            font-size: 14px;
        }
        .product-meta-label { color: rgba(245,245,240,0.45); font-weight: 600; letter-spacing: 1px; text-transform: uppercase; font-size: 12px; }
        .product-meta-value { font-weight: 600; }
        .qty-ok  { color: #4ade80; }
        .qty-low { color: var(--gold); }

        .btn-back {
            display: inline-flex; align-items: center; gap: 10px;
            padding: 14px 32px;
            background: var(--dark3);
            color: var(--white);
            font-weight: 700; font-size: 13px;
            letter-spacing: 1.5px; text-transform: uppercase;
            text-decoration: none; border-radius: 4px;
            border: 1px solid rgba(255,255,255,0.1);
            transition: border-color 0.2s, background 0.2s;
        }
        .btn-back:hover { border-color: var(--gold); background: var(--dark4); }

        /* RELATED */
        .related-section {
            padding: 0 60px 80px;
            max-width: 1300px;
            margin: 0 auto;
        }
        .related-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 36px; letter-spacing: 2px;
            margin-bottom: 24px;
            display: flex; align-items: center; gap: 16px;
        }
        .related-title::after {
            content: ''; flex: 1; height: 1px;
            background: rgba(201,168,76,0.2);
        }
        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 16px;
        }
        .related-card {
            background: var(--dark3);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 8px; overflow: hidden;
            text-decoration: none; color: var(--white);
            transition: transform 0.3s, border-color 0.3s;
        }
        .related-card:hover { transform: translateY(-4px); border-color: rgba(201,168,76,0.3); }
        .related-card img { width:100%; aspect-ratio:4/3; object-fit:cover; }
        .related-card-body { padding: 12px; }
        .related-card-cat { font-size: 10px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: var(--gold); margin-bottom: 4px; }
        .related-card-name { font-family: 'Bebas Neue', sans-serif; font-size: 16px; margin-bottom: 8px; }
        .related-card-price { font-size: 15px; font-weight: 700; color: var(--gold-lt); }

        /* RESPONSIVE */
        @media (max-width: 900px) {
            nav { padding: 0 20px; }
            .breadcrumb { padding: 86px 20px 0; }
            .product-section { flex-direction: column; padding: 24px 20px 60px; gap: 32px; }
            .related-section { padding: 0 20px 60px; }
            .gallery-thumb { width: 60px; height: 60px; }
        }

        /* BUY SECTION */
        .buy-section {
            display: flex; align-items: center; gap: 12px;
            margin-bottom: 20px;
        }
        .qty-input {
            width: 70px; padding: 12px 10px;
            background: var(--dark3);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 4px; color: var(--white);
            font-size: 16px; font-weight: 600;
            text-align: center;
        }
        .qty-input:focus { outline: none; border-color: var(--gold); }
        .btn-buy {
            flex: 1; padding: 14px 28px;
            background: var(--gold); color: var(--dark);
            font-family: 'Bebas Neue', sans-serif;
            font-size: 18px; letter-spacing: 2px;
            border: none; border-radius: 4px;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }
        .btn-buy:hover { background: var(--gold-lt); transform: translateY(-2px); }
        .btn-buy:disabled { background: rgba(201,168,76,0.3); cursor: not-allowed; transform: none; }
        .login-to-buy {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 14px 24px;
            background: var(--dark3);
            border: 1px solid rgba(201,168,76,0.3);
            border-radius: 4px; color: var(--gold);
            text-decoration: none; font-weight: 700;
            font-size: 13px; letter-spacing: 1px; text-transform: uppercase;
            transition: background 0.2s;
        }
        .login-to-buy:hover { background: rgba(201,168,76,0.1); }
        .msg-success { color: #4ade80; font-size: 14px; margin-bottom: 12px; }
        .msg-error   { color: #f87171; font-size: 14px; margin-bottom: 12px; }

        /* REVIEWS */
        .reviews-section {
            max-width: 1300px; margin: 0 auto;
            padding: 0 60px 80px;
        }
        .reviews-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 36px; letter-spacing: 2px;
            margin-bottom: 8px;
            display: flex; align-items: center; gap: 16px;
        }
        .reviews-title::after { content:''; flex:1; height:1px; background:rgba(201,168,76,0.2); }
        .rating-summary {
            display: flex; align-items: center; gap: 12px;
            margin-bottom: 32px;
        }
        .rating-stars { color: var(--gold); font-size: 22px; letter-spacing: 2px; }
        .rating-avg { font-family:'Bebas Neue',sans-serif; font-size: 28px; color: var(--gold); }
        .rating-count { font-size: 13px; color: rgba(245,245,240,0.4); }

        /* Review form */
        .review-form {
            background: var(--dark3);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 8px; padding: 24px;
            margin-bottom: 32px;
        }
        .review-form h3 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 22px; letter-spacing: 1px;
            margin-bottom: 16px; color: var(--white);
        }
        .star-picker {
            display: flex; gap: 8px; margin-bottom: 14px;
        }
        .star-picker input[type="radio"] { display: none; }
        .star-picker label {
            font-size: 28px; cursor: pointer;
            color: rgba(255,255,255,0.2);
            transition: color 0.15s;
        }
        .star-picker label:hover,
        .star-picker label:hover ~ label,
        .star-picker input:checked ~ label { color: rgba(255,255,255,0.2); }
        .star-picker label:hover,
        .star-picker input:checked + label { color: var(--gold); }

        /* Reverse trick for star hover */
        .star-picker { flex-direction: row-reverse; justify-content: flex-end; }
        .star-picker label:hover,
        .star-picker label:hover ~ label { color: var(--gold); }
        .star-picker input:checked ~ label { color: var(--gold); }

        .review-textarea {
            width: 100%; min-height: 90px;
            background: var(--dark4);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 6px; color: var(--white);
            font-family: 'Barlow', sans-serif;
            font-size: 14px; padding: 12px;
            resize: vertical; margin-bottom: 12px;
        }
        .review-textarea:focus { outline: none; border-color: var(--gold); }
        .btn-review {
            padding: 11px 28px;
            background: var(--gold); color: var(--dark);
            font-weight: 700; font-size: 13px;
            letter-spacing: 1px; text-transform: uppercase;
            border: none; border-radius: 4px;
            cursor: pointer; transition: background 0.2s;
        }
        .btn-review:hover { background: var(--gold-lt); }

        /* Review cards */
        .review-list { display: flex; flex-direction: column; gap: 16px; }
        .review-card {
            background: var(--dark3);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 8px; padding: 20px;
        }
        .review-header {
            display: flex; align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .review-author { font-weight: 700; font-size: 14px; }
        .review-date { font-size: 12px; color: rgba(245,245,240,0.35); }
        .review-stars { color: var(--gold); font-size: 16px; margin-bottom: 8px; }
        .review-comment { font-size: 14px; font-weight: 300; line-height: 1.6; color: rgba(245,245,240,0.7); }
        .no-reviews { color: rgba(245,245,240,0.3); font-size: 14px; padding: 20px 0; }

        @media (max-width: 900px) {
            .reviews-section { padding: 0 20px 60px; }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav>
    <a href="index.php" class="nav-logo">Andrei<span>Sport</span></a>
    <ul class="nav-links">
        <li><a href="index.php">Home</a></li>
        <li><a href="shop.php">Shop</a></li>
        <?php if ($loggedUser): ?>
            <li><a href="user/profile.php">👤 <?= htmlspecialchars($loggedUser['first_name']) ?></a></li>
            <li><a href="user/logout.php">Logout</a></li>
        <?php else: ?>
            <li><a href="user/login.php">Login</a></li>
            <li><a href="user/register.php">Register</a></li>
        <?php endif; ?>
        <li><a href="admin/gate.php" class="nav-cta">Admin</a></li>
    </ul>
</nav>

<!-- BREADCRUMB -->
<div class="breadcrumb">
    <a href="index.php">Home</a> /
    <a href="shop.php">Shop</a> /
    <a href="shop.php?category=<?= urlencode($p['category']) ?>"><?= htmlspecialchars($p['category']) ?></a> /
    <span><?= htmlspecialchars($p['title']) ?></span>
</div>

<!-- PRODUCT -->
<div class="product-section">

    <!-- GALLERY -->
    <div class="gallery">
        <div class="gallery-main-wrapper">
            <div class="gallery-arrow prev" onclick="galleryPrev()">&#8592;</div>
            <img id="mainImg"
                 src="uploads/products/<?= htmlspecialchars($p['main_image']) ?>"
                 alt="<?= htmlspecialchars($p['title']) ?>"
                 class="gallery-main">
            <div class="gallery-arrow next" onclick="galleryNext()">&#8594;</div>
        </div>

        <div class="gallery-thumbs">
            <?php foreach ($images as $i => $img): ?>
            <img src="uploads/products/<?= htmlspecialchars($img) ?>"
                 alt="Photo <?= $i+1 ?>"
                 class="gallery-thumb <?= $i === 0 ? 'active' : '' ?>"
                 onclick="switchImage(this, 'uploads/products/<?= htmlspecialchars($img) ?>')">
            <?php endforeach; ?>
        </div>
    </div>

    <!-- INFO -->
    <div class="product-info">

        <div class="product-cat-label"><?= htmlspecialchars($p['category']) ?></div>

        <h1 class="product-title"><?= htmlspecialchars($p['title']) ?></h1>

        <div class="product-price">€<?= number_format($p['price'], 2) ?></div>

        <div class="product-meta">
            <div class="product-meta-row">
                <span class="product-meta-label">Availability</span>
                <?php if ($p['quantity'] > 2): ?>
                    <span class="product-meta-value qty-ok">✓ In Stock</span>
                <?php elseif ($p['quantity'] > 0): ?>
                    <span class="product-meta-value qty-low">⚠ Only <?= $p['quantity'] ?> left</span>
                <?php endif; ?>
            </div>
            <div class="product-meta-row">
                <span class="product-meta-label">Category</span>
                <span class="product-meta-value"><?= htmlspecialchars($p['category']) ?></span>
            </div>
            <div class="product-meta-row">
                <span class="product-meta-label">Quantity in stock</span>
                <span class="product-meta-value"><?= $p['quantity'] ?></span>
            </div>
        </div>

        <a href="shop.php?category=<?= urlencode($p['category']) ?>" class="btn-back">
            ← Back to <?= htmlspecialchars($p['category']) ?>
        </a>

        <!-- ADD TO CART -->
        <div style="margin-top: 20px;">
            <?php if ($orderMsg): ?>
                <p class="msg-<?= $orderMsgType ?>" style="margin-bottom:12px;"><?= htmlspecialchars($orderMsg) ?></p>
            <?php endif; ?>

            <?php if ($p['quantity'] > 0): ?>
                <?php if ($loggedUser): ?>
                    <form method="POST" action="cart.php">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                        <div class="buy-section">
                            <input type="number" name="qty" class="qty-input"
                                   value="1" min="1" max="<?= $p['quantity'] ?>">
                            <button type="submit" class="btn-buy">🛒 Add to Cart</button>
                        </div>
                    </form>
                    <a href="cart.php" style="display:block; text-align:center; margin-top:10px;
                       color:rgba(245,245,240,0.4); font-size:13px; text-decoration:none;">
                        View Cart →
                    </a>
                <?php else: ?>
                    <a href="user/login.php" class="login-to-buy">🔒 Login to Purchase</a>
                <?php endif; ?>
            <?php else: ?>
                <button class="btn-buy" disabled>Out of Stock</button>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- REVIEWS SECTION -->
<div class="reviews-section">

    <div class="reviews-title">Reviews</div>

    <!-- Rating summary -->
    <div class="rating-summary">
        <span class="rating-avg"><?= $avgRating ?: '—' ?></span>
        <span class="rating-stars">
            <?php for ($s = 1; $s <= 5; $s++): ?>
                <?= $s <= round($avgRating) ? '★' : '☆' ?>
            <?php endfor; ?>
        </span>
        <span class="rating-count"><?= $reviewCount ?> review<?= $reviewCount !== 1 ? 's' : '' ?></span>
    </div>

    <!-- Review form (only if logged in) -->
    <?php if ($loggedUser): ?>
    <div class="review-form">
        <h3><?= $myReview ? 'Edit Your Review' : 'Leave a Review' ?></h3>

        <?php if ($reviewMsg): ?>
            <p class="msg-<?= $reviewMsgType ?>" style="margin-bottom:12px;"><?= htmlspecialchars($reviewMsg) ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="action" value="review">

            <!-- Star picker -->
            <div class="star-picker">
                <?php for ($s = 5; $s >= 1; $s--): ?>
                    <input type="radio" name="rating" id="star<?= $s ?>" value="<?= $s ?>"
                           <?= ($myReview && $myReview['rating'] == $s) ? 'checked' : '' ?>
                           <?= (!$myReview && $s == 5) ? 'checked' : '' ?>>
                    <label for="star<?= $s ?>">★</label>
                <?php endfor; ?>
            </div>

            <textarea name="comment" class="review-textarea"
                      placeholder="Write your review here..."><?= htmlspecialchars($myReview['comment'] ?? '') ?></textarea>

            <button type="submit" class="btn-review">
                <?= $myReview ? 'Update Review' : 'Submit Review' ?>
            </button>
        </form>
    </div>
    <?php else: ?>
        <p style="margin-bottom:24px; color:rgba(245,245,240,0.4); font-size:14px;">
            <a href="user/login.php" style="color:var(--gold);">Login</a> to leave a review.
        </p>
    <?php endif; ?>

    <!-- Reviews list -->
    <div class="review-list">
        <?php if ($reviews->num_rows === 0): ?>
            <p class="no-reviews">No reviews yet. Be the first!</p>
        <?php else: ?>
            <?php while ($rev = $reviews->fetch_assoc()): ?>
            <div class="review-card">
                <div class="review-header">
                    <span class="review-author">
                        <?= htmlspecialchars($rev['user_name']) ?>
                    </span>
                    <span class="review-date">
                        <?= date('d M Y', strtotime($rev['created_at'])) ?>
                    </span>
                </div>
                <div class="review-stars">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                        <?= $s <= $rev['rating'] ? '★' : '☆' ?>
                    <?php endfor; ?>
                </div>
                <?php if ($rev['comment']): ?>
                    <div class="review-comment"><?= htmlspecialchars($rev['comment']) ?></div>
                <?php endif; ?>
            </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

</div>

<!-- RELATED PRODUCTS -->
<?php if ($relatedProducts->num_rows > 0): ?>
<div class="related-section">
    <div class="related-title">Related Products</div>
    <div class="related-grid">
        <?php while ($r = $relatedProducts->fetch_assoc()): ?>
        <a href="product.php?id=<?= $r['id'] ?>" class="related-card">
            <img src="uploads/products/<?= htmlspecialchars($r['main_image']) ?>" alt="<?= htmlspecialchars($r['title']) ?>">
            <div class="related-card-body">
                <div class="related-card-cat"><?= htmlspecialchars($r['category']) ?></div>
                <div class="related-card-name"><?= htmlspecialchars($r['title']) ?></div>
                <div class="related-card-price">€<?= number_format($r['price'], 2) ?></div>
            </div>
        </a>
        <?php endwhile; ?>
    </div>
</div>
<?php endif; ?>

<script>
const thumbs   = document.querySelectorAll('.gallery-thumb');
const mainImg  = document.getElementById('mainImg');
let current    = 0;

function goTo(index) {
    thumbs[current].classList.remove('active');
    current = (index + thumbs.length) % thumbs.length;
    thumbs[current].classList.add('active');
    mainImg.style.opacity = '0';
    setTimeout(() => {
        mainImg.src = thumbs[current].src;
        mainImg.style.opacity = '1';
    }, 150);
    thumbs[current].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
}

function switchImage(thumb, src) {
    const idx = Array.from(thumbs).indexOf(thumb);
    goTo(idx);
}

function galleryPrev() { goTo(current - 1); }
function galleryNext() { goTo(current + 1); }

/* Keyboard support */
document.addEventListener('keydown', function(e) {
    if (e.key === 'ArrowLeft')  galleryPrev();
    if (e.key === 'ArrowRight') galleryNext();
});
</script>

</body>
</html>