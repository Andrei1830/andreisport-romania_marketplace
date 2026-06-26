<?php
require "config.php";

if (!isset($_SESSION['user'])) {
    header("Location: user/login.php");
    exit;
}

$loggedUser = $_SESSION['user'];

/* Initialize cart in session */
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

$msg = ""; $msgType = "";

/* =====================
   HANDLE ACTIONS
===================== */
$action = $_POST['action'] ?? $_GET['action'] ?? '';

/* ADD TO CART */
if ($action === 'add' && isset($_POST['product_id'])) {
    $pid = (int)$_POST['product_id'];
    $qty = max(1, (int)($_POST['qty'] ?? 1));

    // Load product
    $stmt = $conn->prepare("SELECT * FROM products WHERE id=? AND quantity>0 LIMIT 1");
    $stmt->bind_param("i", $pid);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($product) {
        $currentQty = $_SESSION['cart'][$pid]['qty'] ?? 0;
        $newQty = $currentQty + $qty;

        if ($newQty > $product['quantity']) {
            $newQty = $product['quantity'];
        }

        $_SESSION['cart'][$pid] = [
            'qty'        => $newQty,
            'title'      => $product['title'],
            'price'      => $product['price'],
            'category'   => $product['category'],
            'main_image' => $product['main_image'],
            'stock'      => $product['quantity'],
        ];

        header("Location: cart.php");
        exit;
    }
}

/* UPDATE QTY */
if ($action === 'update' && isset($_POST['product_id'], $_POST['qty'])) {
    $pid = (int)$_POST['product_id'];
    $qty = max(1, (int)$_POST['qty']);

    if (isset($_SESSION['cart'][$pid])) {
        $stock = $_SESSION['cart'][$pid]['stock'];
        $_SESSION['cart'][$pid]['qty'] = min($qty, $stock);
    }
    header("Location: cart.php");
    exit;
}

/* REMOVE ITEM */
if ($action === 'remove' && isset($_GET['pid'])) {
    $pid = (int)$_GET['pid'];
    unset($_SESSION['cart'][$pid]);
    header("Location: cart.php");
    exit;
}

/* CLEAR CART */
if ($action === 'clear') {
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit;
}

/* CHECKOUT */
if ($action === 'checkout' && !empty($_SESSION['cart'])) {
    $allOk = true;
    $errors = [];

    $paymentMethod = $_POST['payment_method'] ?? 'cash_on_delivery';
    if (!in_array($paymentMethod, ['card', 'cash_on_delivery'])) {
        $paymentMethod = 'cash_on_delivery';
    }

    /* Age validation server-side */
    $birthDate = $_POST['birth_date'] ?? '';
    if ($birthDate) {
        $birth = new DateTime($birthDate);
        $today = new DateTime();
        $age   = $today->diff($birth)->y;
        if ($age < 18) {
            $msg     = "You must be at least 18 years old to place an order.";
            $msgType = "error";
            $allOk   = false;
        }
    } else {
        $msg     = "Please enter your date of birth.";
        $msgType = "error";
        $allOk   = false;
    }

    /* Build delivery address string */
    $deliveryName    = trim($_POST['delivery_name']    ?? '');
    $deliveryCountry = trim($_POST['delivery_country'] ?? '');
    $deliveryCounty  = trim($_POST['delivery_county']  ?? '');
    $deliveryCity    = trim($_POST['delivery_city']    ?? '');
    $deliveryCommune = trim($_POST['delivery_commune'] ?? '');
    $deliveryStreet  = trim($_POST['delivery_street']  ?? '');
    $deliveryNumber  = trim($_POST['delivery_number']  ?? '');
    $deliveryBlock   = trim($_POST['delivery_block']   ?? '');
    $deliveryStair   = trim($_POST['delivery_staircase'] ?? '');
    $deliveryApt     = trim($_POST['delivery_apartment'] ?? '');
    $deliveryPostal  = trim($_POST['delivery_postal']  ?? '');
    $deliveryPhone   = trim($_POST['delivery_phone']   ?? '');

    $addressParts = array_filter([
        $deliveryStreet . ($deliveryNumber ? ' nr.' . $deliveryNumber : ''),
        $deliveryBlock  ? 'Bloc ' . $deliveryBlock . ($deliveryStair ? ', Sc.' . $deliveryStair : '') . ($deliveryApt ? ', Ap.' . $deliveryApt : '') : '',
        $deliveryCommune,
        $deliveryCity,
        $deliveryCounty,
        $deliveryPostal,
        $deliveryCountry,
    ]);
    $deliveryAddress = implode(', ', $addressParts);

    if ($allOk) {
        foreach ($_SESSION['cart'] as $pid => $item) {
            $stmt = $conn->prepare("SELECT quantity FROM products WHERE id=? LIMIT 1");
            $stmt->bind_param("i", $pid);
            $stmt->execute();
            $product = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$product || $product['quantity'] < $item['qty']) {
                $errors[] = '"' . $item['title'] . '" — not enough stock.';
                $allOk = false;
            }
        }
    }

    if ($allOk) {
        $groupId  = uniqid('ord_', true);
        $userName = $loggedUser['first_name'] . ' ' . $loggedUser['last_name'];

        foreach ($_SESSION['cart'] as $pid => $item) {
            $total     = $item['qty'] * $item['price'];
            $mainImage = $item['main_image'];

            $ins = $conn->prepare("INSERT INTO orders (order_group_id, user_id, product_id, product_name, user_name, quantity, total_price, main_image, payment_method, delivery_name, delivery_address, delivery_phone, birth_date) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $ins->bind_param("siissidssssss", $groupId, $loggedUser['id'], $pid, $item['title'], $userName, $item['qty'], $total, $mainImage, $paymentMethod, $deliveryName, $deliveryAddress, $deliveryPhone, $birthDate);
            $ins->execute();
            $ins->close();

            $upd = $conn->prepare("UPDATE products SET quantity = quantity - ? WHERE id=?");
            $upd->bind_param("ii", $item['qty'], $pid);
            $upd->execute();
            $upd->close();
        }

        $_SESSION['cart'] = [];
        header("Location: user/orders.php?ordered=1&method=" . urlencode($paymentMethod));
        exit;
    } else {
        if (!empty($errors)) $msg = implode(' ', $errors);
        if (!$msgType) $msgType = "error";
    }
}

/* Calculate totals */
$cartItems  = $_SESSION['cart'];
$totalPrice = array_sum(array_map(fn($i) => $i['price'] * $i['qty'], $cartItems));
$totalItems = array_sum(array_column($cartItems, 'qty'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart — AndreiSport</title>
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
            --red:     #ef4444;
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
        .cart-badge {
            display:inline-flex; align-items:center; gap:6px;
            color: var(--gold) !important;
            font-weight: 700 !important;
        }

        /* LAYOUT */
        .cart-wrapper {
            max-width: 1100px;
            margin: 0 auto;
            padding: 100px 40px 80px;
            display: flex;
            gap: 40px;
            align-items: flex-start;
        }

        /* CART ITEMS */
        .cart-items { flex: 1; min-width: 0; }

        .cart-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 48px; letter-spacing: 2px;
            margin-bottom: 8px;
        }
        .cart-title span { color: var(--gold); }

        .cart-subtitle {
            font-size: 14px; color: rgba(245,245,240,0.4);
            margin-bottom: 32px;
        }

        .msg-error {
            padding: 12px 16px; border-radius: 8px; margin-bottom: 20px;
            background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3);
            color: #f87171; font-size: 14px;
        }

        /* CART CARD */
        .cart-card {
            display: flex; align-items: center; gap: 20px;
            padding: 20px;
            background: var(--dark3);
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 10px;
            margin-bottom: 12px;
            transition: border-color 0.2s;
        }
        .cart-card:hover { border-color: rgba(201,168,76,0.2); }

        .cart-card-img {
            width: 90px; height: 90px;
            object-fit: cover; border-radius: 8px;
            flex-shrink: 0;
        }

        .cart-card-info { flex: 1; min-width: 0; }
        .cart-card-cat {
            font-size: 10px; font-weight: 700;
            letter-spacing: 2px; text-transform: uppercase;
            color: var(--gold); margin-bottom: 4px;
        }
        .cart-card-name {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 20px; letter-spacing: 1px;
            margin-bottom: 6px;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .cart-card-price { font-size: 14px; color: rgba(245,245,240,0.5); }
        .cart-card-price strong { color: var(--gold-lt); font-size: 16px; }

        .cart-card-actions {
            display: flex; align-items: center; gap: 12px;
            flex-shrink: 0;
        }

        /* QTY CONTROL */
        .qty-control {
            display: flex; align-items: center;
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 8px; overflow: hidden;
        }
        .qty-btn {
            width: 36px; height: 36px;
            background: rgba(255,255,255,0.07);
            border: none; color: var(--white);
            font-size: 18px; cursor: pointer;
            transition: background 0.2s;
            display: flex; align-items: center; justify-content: center;
        }
        .qty-btn:hover { background: rgba(201,168,76,0.2); color: var(--gold); }
        .qty-display {
            width: 44px; text-align: center;
            font-size: 15px; font-weight: 700;
            background: transparent; border: none;
            color: var(--white);
        }

        .cart-item-total {
            font-size: 18px; font-weight: 700;
            color: var(--gold-lt);
            min-width: 80px; text-align: right;
        }

        .btn-remove {
            background: none; border: none;
            color: rgba(239,68,68,0.6);
            font-size: 20px; cursor: pointer;
            transition: color 0.2s; line-height: 1;
            padding: 4px;
        }
        .btn-remove:hover { color: var(--red); }

        /* EMPTY CART */
        .empty-cart {
            text-align: center; padding: 80px 20px;
            color: rgba(245,245,240,0.3);
        }
        .empty-cart .icon { font-size: 72px; display: block; margin-bottom: 20px; }
        .empty-cart p { font-size: 16px; margin-bottom: 24px; }
        .btn-shop {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 14px 32px;
            background: var(--gold); color: var(--dark);
            font-weight: 700; font-size: 13px;
            letter-spacing: 1.5px; text-transform: uppercase;
            border-radius: 4px; text-decoration: none;
            transition: background 0.2s;
        }
        .btn-shop:hover { background: var(--gold-lt); }

        /* CART ACTIONS */
        .cart-actions {
            display: flex; justify-content: space-between;
            align-items: center; margin-top: 20px;
        }
        .btn-clear {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 20px;
            background: transparent;
            border: 1px solid rgba(239,68,68,0.3);
            color: rgba(239,68,68,0.7);
            font-size: 13px; font-weight: 600;
            letter-spacing: 1px; text-transform: uppercase;
            border-radius: 6px; text-decoration: none;
            cursor: pointer; transition: all 0.2s;
        }
        .btn-clear:hover { background: rgba(239,68,68,0.1); border-color: var(--red); color: var(--red); }
        .btn-continue {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 20px;
            background: transparent;
            border: 1px solid rgba(255,255,255,0.15);
            color: rgba(245,245,240,0.6);
            font-size: 13px; font-weight: 600;
            letter-spacing: 1px; text-transform: uppercase;
            border-radius: 6px; text-decoration: none;
            transition: all 0.2s;
        }
        .btn-continue:hover { border-color: var(--gold); color: var(--gold); }

        /* ORDER SUMMARY */
        .order-summary {
            width: 320px; flex-shrink: 0;
            background: var(--dark3);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 12px;
            padding: 28px;
            position: sticky; top: 90px;
        }
        .summary-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 26px; letter-spacing: 2px;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .summary-row {
            display: flex; justify-content: space-between;
            font-size: 14px; margin-bottom: 12px;
            color: rgba(245,245,240,0.6);
        }
        .summary-row strong { color: var(--white); }
        .summary-divider {
            border: none; border-top: 1px solid rgba(255,255,255,0.08);
            margin: 16px 0;
        }
        .summary-total {
            display: flex; justify-content: space-between;
            align-items: center; margin-bottom: 24px;
        }
        .summary-total-label {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 20px; letter-spacing: 1px;
        }
        .summary-total-price {
            font-size: 28px; font-weight: 700;
            color: var(--gold-lt);
        }
        .btn-checkout {
            width: 100%; padding: 16px;
            background: var(--gold); color: var(--dark);
            font-family: 'Bebas Neue', sans-serif;
            font-size: 20px; letter-spacing: 2px;
            border: none; border-radius: 6px;
            cursor: pointer; transition: background 0.2s, transform 0.2s;
            margin-bottom: 12px;
        }
        .btn-checkout:hover { background: var(--gold-lt); transform: translateY(-2px); }

        .secure-note {
            text-align: center; font-size: 12px;
            color: rgba(245,245,240,0.3);
            display: flex; align-items: center; justify-content: center; gap: 6px;
        }

        /* FORM SECTION */
        .form-section {
            margin-bottom: 20px;
        }
        .form-section-title {
            font-size: 12px; font-weight: 700;
            letter-spacing: 1.5px; text-transform: uppercase;
            color: rgba(245,245,240,0.45);
            margin-bottom: 10px;
        }
        .form-section .card-input {
            margin-bottom: 8px;
        }

        /* PAYMENT METHOD */
        .payment-section { margin-bottom: 20px; }
        .payment-title {
            font-size: 12px; font-weight: 700;
            letter-spacing: 1.5px; text-transform: uppercase;
            color: rgba(245,245,240,0.45);
            margin-bottom: 10px;
        }
        .payment-option {
            display: flex; align-items: center; justify-content: space-between;
            padding: 12px 14px;
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 8px; margin-bottom: 8px;
            cursor: pointer; transition: all 0.2s;
            position: relative;
        }
        .payment-option input[type="radio"] { display: none; }
        .payment-option.selected {
            border-color: var(--gold);
            background: rgba(201,168,76,0.08);
        }
        .payment-option-content {
            display: flex; align-items: center; gap: 12px; flex: 1;
        }
        .payment-icon { font-size: 22px; }
        .payment-name { font-size: 14px; font-weight: 600; }
        .payment-desc { font-size: 11px; color: rgba(245,245,240,0.4); margin-top: 2px; }
        .payment-check {
            width: 22px; height: 22px; border-radius: 50%;
            border: 2px solid rgba(255,255,255,0.2);
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 700;
            color: transparent; transition: all 0.2s;
        }
        .payment-option.selected .payment-check {
            background: var(--gold); border-color: var(--gold);
            color: var(--dark);
        }

        /* CARD INPUTS */
        .card-input {
            width: 100%; padding: 10px 12px;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 6px; color: var(--white);
            font-size: 14px; font-family: 'Barlow', sans-serif;
            outline: none; transition: border-color 0.2s;
        }
        .card-input:focus { border-color: var(--gold); }
        .card-input::placeholder { color: rgba(245,245,240,0.3); }
        .card-secure-note {
            font-size: 11px; color: rgba(245,245,240,0.3);
            margin-top: 8px; text-align: center;
        }

        @media (max-width: 900px) {
            nav { padding: 0 20px; }
            .cart-wrapper { flex-direction: column; padding: 90px 20px 60px; gap: 24px; }
            .order-summary { width: 100%; position: static; }
            .cart-card { flex-wrap: wrap; }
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
        <li><a href="cart.php" class="cart-badge">🛒 Cart <?php if ($totalItems > 0): ?><span style="background:var(--gold);color:var(--dark);border-radius:50%;width:20px;height:20px;display:inline-flex;align-items:center;justify-content:center;font-size:11px;"><?= $totalItems ?></span><?php endif; ?></a></li>
        <li><a href="user/profile.php">👤 <?= htmlspecialchars($loggedUser['first_name']) ?></a></li>
        <li><a href="user/orders.php">My Orders</a></li>
        <li><a href="user/logout.php">Logout</a></li>
        <li><a href="admin/gate.php" class="nav-cta">Admin</a></li>
    </ul>
</nav>

<div class="cart-wrapper">

    <!-- CART ITEMS -->
    <div class="cart-items">

        <h1 class="cart-title">Your <span>Cart</span></h1>
        <p class="cart-subtitle"><?= $totalItems ?> item<?= $totalItems !== 1 ? 's' : '' ?> in your cart</p>

        <?php if ($msg): ?>
            <div class="msg-error"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <?php if (empty($cartItems)): ?>
            <div class="empty-cart">
                <span class="icon">🛒</span>
                <p>Your cart is empty.</p>
                <a href="shop.php" class="btn-shop">Start Shopping →</a>
            </div>
        <?php else: ?>

            <?php foreach ($cartItems as $pid => $item): ?>
            <div class="cart-card">
                <img src="uploads/products/<?= htmlspecialchars($item['main_image']) ?>"
                     alt="<?= htmlspecialchars($item['title']) ?>"
                     class="cart-card-img">

                <div class="cart-card-info">
                    <div class="cart-card-cat"><?= htmlspecialchars($item['category']) ?></div>
                    <div class="cart-card-name"><?= htmlspecialchars($item['title']) ?></div>
                    <div class="cart-card-price">
                        <strong>€<?= number_format($item['price'], 2) ?></strong> / piece
                    </div>
                </div>

                <div class="cart-card-actions">
                    <!-- Qty control -->
                    <form method="POST" style="display:contents;">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="product_id" value="<?= $pid ?>">
                        <div class="qty-control">
                            <button type="submit" name="qty" value="<?= max(1, $item['qty'] - 1) ?>" class="qty-btn">−</button>
                            <span class="qty-display"><?= $item['qty'] ?></span>
                            <button type="submit" name="qty" value="<?= min($item['stock'], $item['qty'] + 1) ?>" class="qty-btn">+</button>
                        </div>
                    </form>

                    <div class="cart-item-total">€<?= number_format($item['price'] * $item['qty'], 2) ?></div>

                    <a href="cart.php?action=remove&pid=<?= $pid ?>" class="btn-remove" title="Remove">✕</a>
                </div>
            </div>
            <?php endforeach; ?>

            <div class="cart-actions">
                <a href="shop.php" class="btn-continue">← Continue Shopping</a>
                <a href="cart.php?action=clear" class="btn-clear">🗑 Clear Cart</a>
            </div>

        <?php endif; ?>
    </div>

    <!-- ORDER SUMMARY -->
    <?php if (!empty($cartItems)): ?>
    <aside class="order-summary">
        <div class="summary-title">Order Summary</div>

        <?php foreach ($cartItems as $pid => $item): ?>
        <div class="summary-row">
            <span><?= htmlspecialchars($item['title']) ?> ×<?= $item['qty'] ?></span>
            <strong>€<?= number_format($item['price'] * $item['qty'], 2) ?></strong>
        </div>
        <?php endforeach; ?>

        <hr class="summary-divider">

        <div class="summary-total">
            <span class="summary-total-label">Total</span>
            <span class="summary-total-price">€<?= number_format($totalPrice, 2) ?></span>
        </div>

        <!-- CHECKOUT FORM -->
        <form method="POST" id="checkoutForm" onsubmit="return validateForm()">
            <input type="hidden" name="action" value="checkout">

            <!-- DELIVERY INFO -->
            <div class="form-section">
                <div class="form-section-title">📦 Delivery Information</div>

                <input type="text" class="card-input" name="delivery_name"
                       placeholder="Full Name *" required
                       value="<?= htmlspecialchars($loggedUser['first_name'].' '.$loggedUser['last_name']) ?>">

                <input type="date" class="card-input" name="birth_date"
                       id="birthDate" required>
                <div id="ageError" style="display:none; color:#f87171; font-size:12px; margin-top:4px;">
                    ⚠ You must be at least 18 years old to place an order.
                </div>

                <input type="text" class="card-input" name="delivery_country"
                       placeholder="Country *" required value="Romania">

                <div style="display:flex; gap:8px;">
                    <input type="text" class="card-input" name="delivery_county"
                           placeholder="County *" required style="flex:1;">
                    <input type="text" class="card-input" name="delivery_city"
                           placeholder="City *" required style="flex:1;">
                </div>

                <input type="text" class="card-input" name="delivery_commune"
                       placeholder="Village / Commune (optional)">

                <div style="display:flex; gap:8px;">
                    <input type="text" class="card-input" name="delivery_street"
                           placeholder="Street *" required style="flex:1;">
                    <input type="text" class="card-input" name="delivery_number"
                           placeholder="No." style="flex:1; max-width:80px;">
                </div>

                <div style="display:flex; gap:8px;">
                    <input type="text" class="card-input" name="delivery_block"
                           placeholder="Block" style="flex:1;">
                    <input type="text" class="card-input" name="delivery_staircase"
                           placeholder="Staircase" style="flex:1;">
                    <input type="text" class="card-input" name="delivery_apartment"
                           placeholder="Apartment" style="flex:1;">
                </div>

                <input type="text" class="card-input" name="delivery_postal"
                       placeholder="Postal Code">

                <input type="text" class="card-input" name="delivery_phone"
                       placeholder="Phone *" required
                       value="<?= htmlspecialchars($loggedUser['phone'] ?? '') ?>">
            </div>

            <!-- PAYMENT METHOD -->
            <div class="payment-section">
                <div class="payment-title">💰 Payment Method</div>

                <label class="payment-option" id="opt-cash">
                    <input type="radio" name="payment_method" value="cash_on_delivery" checked
                           onchange="selectPayment('cash')">
                    <div class="payment-option-content">
                        <span class="payment-icon">🚚</span>
                        <div>
                            <div class="payment-name">Cash on Delivery</div>
                            <div class="payment-desc">Pay when you receive your order</div>
                        </div>
                    </div>
                    <div class="payment-check">✓</div>
                </label>

                <label class="payment-option" id="opt-card">
                    <input type="radio" name="payment_method" value="card"
                           onchange="selectPayment('card')">
                    <div class="payment-option-content">
                        <span class="payment-icon">💳</span>
                        <div>
                            <div class="payment-name">Pay by Card</div>
                            <div class="payment-desc">Visa, Mastercard, etc.</div>
                        </div>
                    </div>
                    <div class="payment-check">✓</div>
                </label>

                <!-- CARD FIELDS -->
                <div id="cardFields" style="display:none; margin-top:12px;">
                    <input type="text" class="card-input" name="card_number"
                           placeholder="Card Number (16 digits)"
                           maxlength="19" oninput="formatCard(this)">
                    <div style="display:flex; gap:8px; margin-top:8px;">
                        <input type="text" class="card-input" name="card_expiry"
                               placeholder="MM/YY" maxlength="5"
                               oninput="formatExpiry(this)" style="flex:1;">
                        <input type="text" class="card-input" name="card_cvv"
                               placeholder="CVV" maxlength="3" style="flex:1;">
                    </div>
                    <input type="text" class="card-input" name="card_name"
                           placeholder="Cardholder Name" style="margin-top:8px;">
                    <div class="card-secure-note">🔒 Demo only — no real payment processed</div>
                </div>
            </div>

            <button type="submit" class="btn-checkout" id="placeBtn">✓ Place Order</button>
        </form>

        <div class="secure-note">🔒 Secure checkout</div>
    </aside>
    <?php endif; ?>

</div>

<script>
/* Payment toggle */
function selectPayment(type) {
    document.getElementById('opt-cash').classList.toggle('selected', type === 'cash');
    document.getElementById('opt-card').classList.toggle('selected', type === 'card');
    document.getElementById('cardFields').style.display = type === 'card' ? 'block' : 'none';
    document.getElementById('placeBtn').textContent = type === 'card' ? '💳 Pay & Place Order' : '✓ Place Order';
}
document.getElementById('opt-cash').classList.add('selected');

/* Card formatters */
function formatCard(input) {
    let val = input.value.replace(/\D/g, '').substring(0, 16);
    input.value = val.replace(/(.{4})/g, '$1 ').trim();
}
function formatExpiry(input) {
    let val = input.value.replace(/\D/g, '').substring(0, 4);
    if (val.length >= 2) val = val.substring(0,2) + '/' + val.substring(2);
    input.value = val;
}

/* Age validation — must be 18+ */
function validateAge() {
    const dob = document.getElementById('birthDate').value;
    if (!dob) return false;
    const birth  = new Date(dob);
    const today  = new Date();
    let age = today.getFullYear() - birth.getFullYear();
    const m = today.getMonth() - birth.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--;
    return age >= 18;
}

document.getElementById('birthDate').addEventListener('change', function() {
    const valid = validateAge();
    document.getElementById('ageError').style.display = valid ? 'none' : 'block';
    this.style.borderColor = valid ? '' : '#f87171';
});

/* Full form validation */
function validateForm() {
    if (!validateAge()) {
        document.getElementById('ageError').style.display = 'block';
        document.getElementById('birthDate').focus();
        return false;
    }

    /* Card fields validation */
    const isCard = document.querySelector('input[name="payment_method"]:checked').value === 'card';
    if (isCard) {
        const num  = document.querySelector('[name="card_number"]').value.replace(/\s/g,'');
        const exp  = document.querySelector('[name="card_expiry"]').value;
        const cvv  = document.querySelector('[name="card_cvv"]').value;
        const name = document.querySelector('[name="card_name"]').value.trim();

        if (num.length !== 16) { alert('Please enter a valid 16-digit card number.'); return false; }
        if (!/^\d{2}\/\d{2}$/.test(exp)) { alert('Please enter a valid expiry date (MM/YY).'); return false; }
        if (cvv.length < 3) { alert('Please enter a valid CVV (3 digits).'); return false; }
        if (!name) { alert('Please enter the cardholder name.'); return false; }
    }

    return true;
}
</script>

</body>
</html>