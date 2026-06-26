<?php
require "config.php";

/* Category filter */
$category = isset($_GET['category']) ? trim($_GET['category']) : '';

/* Categories list for sidebar */
$categories = $conn->query("SELECT DISTINCT category FROM products WHERE quantity > 0 ORDER BY category");
$catList = [];
while ($c = $categories->fetch_assoc()) $catList[] = $c['category'];

/* Products query */
if ($category !== '') {
    $stmt = $conn->prepare("SELECT * FROM products WHERE quantity > 0 AND category = ? ORDER BY created_at DESC");
    $stmt->bind_param("s", $category);
    $stmt->execute();
    $products = $stmt->get_result();
    $stmt->close();
} else {
    $products = $conn->query("SELECT * FROM products WHERE quantity > 0 ORDER BY created_at DESC");
}

$total = $conn->query("SELECT COUNT(*) as c FROM products WHERE quantity > 0")->fetch_assoc()['c'];

/* User session */
$loggedUser = $_SESSION['user'] ?? null;

$icons = [
    'Football'=>'⚽','Basketball'=>'🏀','Tennis'=>'🎾','Running'=>'👟',
    'Fitness'=>'🏋️','Swimming'=>'🏊','Cycling'=>'🚴','Martial Arts'=>'🥋',
    'Volleyball'=>'🏐','Rugby'=>'🏉','Golf'=>'⛳','Boxing'=>'🥊',
    'Fotbal'=>'⚽','Baschet'=>'🏀','Tenis'=>'🎾','Alergare'=>'👟',
    'Înot'=>'🏊','Ciclism'=>'🚴','Arte Marțiale'=>'🥋','Volei'=>'🏐','Box'=>'🥊'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $category ? htmlspecialchars($category) . ' — ' : '' ?>Shop — AndreiSport</title>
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

        /* LAYOUT */
        .shop-wrapper {
            display: flex;
            max-width: 1400px;
            margin: 0 auto;
            padding: 100px 40px 60px;
            gap: 40px;
        }

        /* SIDEBAR */
        .sidebar {
            width: 220px;
            flex-shrink: 0;
        }
        .sidebar-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 22px; letter-spacing: 2px;
            color: var(--white);
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid rgba(201,168,76,0.2);
        }
        .cat-filter-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 14px;
            border-radius: 6px;
            text-decoration: none;
            color: rgba(245,245,240,0.6);
            font-size: 13px; font-weight: 600;
            letter-spacing: 1px; text-transform: uppercase;
            transition: all 0.2s;
            margin-bottom: 4px;
        }
        .cat-filter-item:hover { background:rgba(201,168,76,0.08); color:var(--white); }
        .cat-filter-item.active { background:rgba(201,168,76,0.15); color:var(--gold); border-left:3px solid var(--gold); }
        .cat-filter-item span { font-size:18px; }
        .cat-filter-count { margin-left:auto; font-size:11px; color:var(--gold); opacity:0.7; }

        /* MAIN */
        .shop-main { flex: 1; min-width: 0; }

        .shop-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 32px;
        }
        .shop-header h1 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(32px, 5vw, 56px);
            letter-spacing: 2px; line-height: 1;
        }
        .shop-header h1 span { color: var(--gold); }
        .shop-count { font-size: 13px; color: rgba(245,245,240,0.4); font-weight: 300; margin-top: 4px; }

        /* PRODUCTS GRID */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 20px;
        }

        .product-card {
            position: relative;
            background: var(--dark3);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 8px;
            overflow: hidden;
            text-decoration: none;
            color: var(--white);
            transition: transform 0.3s, border-color 0.3s, box-shadow 0.3s;
            display: flex; flex-direction: column;
        }
        .product-card:hover {
            transform: translateY(-6px);
            border-color: rgba(201,168,76,0.35);
            box-shadow: 0 16px 40px rgba(0,0,0,0.5);
        }
        .product-card-img {
            width: 100%; aspect-ratio: 4/3;
            object-fit: cover;
            transition: transform 0.4s;
            filter: brightness(0.9);
        }
        .product-card:hover .product-card-img { transform: scale(1.04); filter: brightness(1); }

        .product-card-body { padding: 16px; flex: 1; display: flex; flex-direction: column; }
        .product-card-cat {
            font-size: 10px; font-weight: 700;
            letter-spacing: 2.5px; text-transform: uppercase;
            color: var(--gold); margin-bottom: 6px;
        }
        .product-card-name {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 20px; letter-spacing: 1px;
            line-height: 1.1; margin-bottom: 10px; flex: 1;
        }
        .product-card-footer {
            display: flex; align-items: center; justify-content: space-between;
            margin-top: auto;
        }
        .product-card-price { font-size: 18px; font-weight: 700; color: var(--gold-lt); }
        .product-card-btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 7px 14px;
            background: var(--gold); color: var(--dark);
            font-size: 11px; font-weight: 700;
            letter-spacing: 1px; text-transform: uppercase;
            border-radius: 3px;
            transition: background 0.2s;
        }
        .product-card-btn:hover { background: var(--gold-lt); }

        .product-badge {
            position: absolute; top: 12px; left: 12px;
            padding: 4px 10px;
            background: var(--red); color: #fff;
            font-size: 10px; font-weight: 700;
            letter-spacing: 2px; text-transform: uppercase;
            border-radius: 2px;
        }
        .product-badge.new { background: var(--gold); color: var(--dark); }

        /* EMPTY STATE */
        .empty-state {
            text-align: center; padding: 80px 20px;
            color: rgba(245,245,240,0.3);
        }
        .empty-state-icon { font-size: 64px; margin-bottom: 16px; display: block; }
        .empty-state p { font-size: 15px; }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            nav { padding: 0 20px; }
            .shop-wrapper { flex-direction: column; padding: 90px 20px 40px; gap: 24px; }
            .sidebar { width: 100%; }
            .sidebar-title { margin-bottom: 12px; }
            .cat-filters { display: flex; flex-wrap: wrap; gap: 8px; }
            .cat-filter-item { margin-bottom: 0; padding: 7px 12px; font-size: 11px; }
            .products-grid { grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 12px; }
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

<!-- SHOP WRAPPER -->
<div class="shop-wrapper">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-title">Categories</div>
        <div class="cat-filters">
            <a href="shop.php" class="cat-filter-item <?= $category === '' ? 'active' : '' ?>">
                <span>🏅</span> All
                <small class="cat-filter-count"><?= $total ?></small>
            </a>
            <?php foreach ($catList as $cat):
                $icon  = $icons[$cat] ?? '🏅';
                $count = $conn->query("SELECT COUNT(*) as c FROM products WHERE category='" . addslashes($cat) . "' AND quantity>0")->fetch_assoc()['c'];
            ?>
            <a href="shop.php?category=<?= urlencode($cat) ?>"
               class="cat-filter-item <?= $category === $cat ? 'active' : '' ?>">
                <span><?= $icon ?></span>
                <?= htmlspecialchars($cat) ?>
                <small class="cat-filter-count"><?= $count ?></small>
            </a>
            <?php endforeach; ?>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="shop-main">

        <div class="shop-header">
            <div>
                <h1><?= $category ? htmlspecialchars($category) : 'All <span>Products</span>' ?></h1>
                <div class="shop-count"><?= $products->num_rows ?> products found</div>
            </div>
        </div>

        <?php if ($products->num_rows === 0): ?>
            <div class="empty-state">
                <span class="empty-state-icon">🔍</span>
                <p>No products found in this category.</p>
            </div>
        <?php else: ?>
        <div class="products-grid">
            <?php while ($p = $products->fetch_assoc()):
                $isNew = (strtotime($p['created_at']) > strtotime('-30 days'));
            ?>
            <a href="product.php?id=<?= $p['id'] ?>" class="product-card">
                <img src="uploads/products/<?= htmlspecialchars($p['main_image']) ?>"
                     alt="<?= htmlspecialchars($p['title']) ?>"
                     class="product-card-img">

                <?php if ($isNew): ?>
                    <div class="product-badge new">New</div>
                <?php elseif ($p['quantity'] <= 2): ?>
                    <div class="product-badge">Limited</div>
                <?php endif; ?>

                <div class="product-card-body">
                    <div class="product-card-cat"><?= htmlspecialchars($p['category']) ?></div>
                    <div class="product-card-name"><?= htmlspecialchars($p['title']) ?></div>
                    <div class="product-card-footer">
                        <div class="product-card-price">€<?= number_format($p['price'], 2) ?></div>
                        <div class="product-card-btn">View →</div>
                    </div>
                </div>
            </a>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>

    </main>
</div>

</body>
</html>