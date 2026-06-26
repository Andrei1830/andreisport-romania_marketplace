<?php
require "../config.php";

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

/* =====================
   UPDATE STATUS
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['group_id'], $_POST['status'])) {
    $allowed   = ['pending','confirmed','shipped','delivered','cancelled'];
    $newStatus = $_POST['status'];
    $groupId   = $_POST['group_id'];

    if (in_array($newStatus, $allowed)) {
        // Get all orders in this group
        $chk = $conn->prepare("SELECT id, status, product_id, quantity FROM orders WHERE order_group_id=?");
        $chk->bind_param("s", $groupId);
        $chk->execute();
        $items = $chk->get_result()->fetch_all(MYSQLI_ASSOC);
        $chk->close();

        foreach ($items as $item) {
            // Update each order status
            $upd = $conn->prepare("UPDATE orders SET status=? WHERE id=?");
            $upd->bind_param("si", $newStatus, $item['id']);
            $upd->execute();
            $upd->close();

            // Restore stock if cancelling a non-cancelled order
            if ($newStatus === 'cancelled' && $item['status'] !== 'cancelled') {
                $restore = $conn->prepare("UPDATE products SET quantity = quantity + ? WHERE id=?");
                $restore->bind_param("ii", $item['quantity'], $item['product_id']);
                $restore->execute();
                $restore->close();
            }
        }
    }

    header("Location: orders.php");
    exit;
}

/* =====================
   FILTERS
===================== */
$filterStatus = $_GET['status'] ?? '';
$filterSearch = trim($_GET['search'] ?? '');

$where = "WHERE 1=1";
$params = [];
$types  = "";

if ($filterStatus !== '') {
    $where   .= " AND status = ?";
    $params[] = $filterStatus;
    $types   .= "s";
}
if ($filterSearch !== '') {
    $where   .= " AND (user_name LIKE ? OR product_name LIKE ?)";
    $like     = "%" . $filterSearch . "%";
    $params[] = $like;
    $params[] = $like;
    $types   .= "ss";
}

/* Get distinct order groups */
$groupSql = "SELECT order_group_id,
                    MIN(id)           as first_id,
                    MIN(created_at)   as order_date,
                    MIN(user_name)    as user_name,
                    MAX(status)       as status,
                    SUM(total_price)  as group_total,
                    COUNT(*)          as item_count
             FROM orders
             $where
             GROUP BY order_group_id
             ORDER BY MIN(created_at) DESC";

$stmt = $conn->prepare($groupSql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$orderGroups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* Load items per group */
$groupItems = [];
foreach ($orderGroups as $group) {
    $gid  = $group['order_group_id'];
    $s    = $conn->prepare("SELECT o.*, p.main_image as p_img FROM orders o LEFT JOIN products p ON p.id=o.product_id WHERE o.order_group_id=?");
    $s->bind_param("s", $gid);
    $s->execute();
    $groupItems[$gid] = $s->get_result()->fetch_all(MYSQLI_ASSOC);
    $s->close();
}

/* Stats */
$stats = $conn->query("SELECT status, COUNT(*) as cnt FROM orders GROUP BY status")->fetch_all(MYSQLI_ASSOC);
$statMap = array_column($stats, 'cnt', 'status');
$totalOrders  = count($orderGroups);
$totalRevenue = $conn->query("SELECT SUM(total_price) as t FROM orders WHERE status != 'cancelled'")->fetch_assoc()['t'] ?? 0;

$statusColors = [
    'pending'   => '#f59e0b',
    'confirmed' => '#3b82f6',
    'shipped'   => '#8b5cf6',
    'delivered' => '#22c55e',
    'cancelled' => '#ef4444',
];
$statusIcons = [
    'pending'   => '⏳',
    'confirmed' => '✅',
    'shipped'   => '🚚',
    'delivered' => '📦',
    'cancelled' => '❌',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders — Admin</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .orders-container {
            margin-top: 90px;
            max-width: 1100px;
            margin-left: auto; margin-right: auto;
            padding: 30px 40px 60px;
        }
        .page-title {
            font-size: 28px; font-weight: 700;
            margin-bottom: 28px; letter-spacing: 0.5px;
        }
        .order-stats {
            display: flex; gap: 16px; flex-wrap: wrap;
            margin-bottom: 28px;
        }
        .order-stat {
            flex: 1; min-width: 130px;
            padding: 18px 20px; border-radius: 14px;
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        .order-stat strong { font-size: 26px; font-weight: 700; display: block; }
        .order-stat span   { font-size: 12px; opacity: 0.55; text-transform: uppercase; letter-spacing: 1px; }
        body.light-mode .order-stat { background: #fff; border-color: rgba(0,0,0,0.08); box-shadow: 0 4px 15px rgba(0,0,0,0.06); color: #000; }

        .order-filters {
            display: flex; gap: 12px; flex-wrap: wrap;
            margin-bottom: 24px;
        }
        .order-filters input {
            padding: 10px 14px; border-radius: 8px;
            font-size: 14px; min-width: 220px; outline: none;
        }
        body:not(.light-mode) .order-filters input {
            background: rgba(255,255,255,0.1); color: #fff;
            border: 1px solid rgba(255,255,255,0.15);
        }
        body.light-mode .order-filters input {
            background: #fff; color: #000; border: 1px solid #ddd;
        }
        .filter-btn {
            padding: 10px 20px; border-radius: 8px;
            font-size: 13px; font-weight: 600;
            cursor: pointer; border: none;
            text-decoration: none; display: inline-flex; align-items: center;
        }
        .filter-btn-active   { background: #c9a84c; color: #000; }
        .filter-btn-inactive {
            background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.7);
            border: 1px solid rgba(255,255,255,0.12);
        }
        body.light-mode .filter-btn-inactive { background: #f0f0f0; color: #333; border-color: #ddd; }

        .orders-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .orders-table th {
            text-align: left; padding: 12px 14px;
            font-size: 11px; font-weight: 700;
            letter-spacing: 1.5px; text-transform: uppercase;
            opacity: 0.45;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        body.light-mode .orders-table th { border-bottom-color: rgba(0,0,0,0.08); }
        .orders-table td {
            padding: 14px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            vertical-align: middle;
        }
        body.light-mode .orders-table td { border-bottom-color: rgba(0,0,0,0.06); }
        .orders-table tr:hover td { background: rgba(255,255,255,0.03); }
        body.light-mode .orders-table tr:hover td { background: rgba(0,0,0,0.02); }

        .product-cell { display: flex; align-items: center; gap: 12px; }
        .product-thumb { width: 48px; height: 48px; object-fit: cover; border-radius: 8px; flex-shrink: 0; }
        .product-name  { font-weight: 600; font-size: 14px; }

        .status-select {
            padding: 6px 10px; border-radius: 8px;
            font-size: 12px; font-weight: 600;
            cursor: pointer; border: 1px solid rgba(255,255,255,0.15);
            outline: none;
        }
        body:not(.light-mode) .status-select { background: rgba(255,255,255,0.08); color: #fff; }
        body.light-mode .status-select { background: #fff; color: #000; border-color: #ddd; }

        .price-cell { font-weight: 700; color: #e8c97a; }
        .date-cell  { font-size: 12px; opacity: 0.5; }

        .empty-orders { text-align: center; padding: 60px 20px; opacity: 0.35; font-size: 15px; }
        .empty-orders span { font-size: 48px; display: block; margin-bottom: 12px; }

        @media (max-width: 768px) {
            .orders-container { padding: 20px; }
            .orders-table { font-size: 12px; }
            .orders-table th, .orders-table td { padding: 10px 8px; }
            .product-thumb { width: 36px; height: 36px; }
        }
    </style>
</head>
<body class="dashboard-body">

<button class="theme-toggle" onclick="toggleTheme()" title="Toggle theme">🌙</button>

<header class="admin-navbar">
    <div class="nav-left"><h2>Orders</h2></div>
    <nav class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_products.php">Products</a>
        <a href="orders.php">Orders</a>
        <a href="logout.php" class="logout">Logout</a>
    </nav>
</header>

<div class="orders-container">

    <div class="page-title">📦 Orders Management</div>

    <!-- STATS -->
    <div class="order-stats">
        <div class="order-stat">
            <strong><?= $totalOrders ?></strong>
            <span>Total Orders</span>
        </div>
        <div class="order-stat" style="border-color:rgba(245,158,11,0.3)">
            <strong style="color:#f59e0b"><?= $statMap['pending'] ?? 0 ?></strong>
            <span>Pending</span>
        </div>
        <div class="order-stat" style="border-color:rgba(59,130,246,0.3)">
            <strong style="color:#3b82f6"><?= $statMap['confirmed'] ?? 0 ?></strong>
            <span>Confirmed</span>
        </div>
        <div class="order-stat" style="border-color:rgba(34,197,94,0.3)">
            <strong style="color:#22c55e"><?= $statMap['delivered'] ?? 0 ?></strong>
            <span>Delivered</span>
        </div>
        <div class="order-stat" style="border-color:rgba(201,168,76,0.3)">
            <strong style="color:#e8c97a">€<?= number_format($totalRevenue, 2) ?></strong>
            <span>Revenue</span>
        </div>
    </div>

    <!-- FILTERS -->
    <form method="GET" class="order-filters">
        <input type="text" name="search"
               value="<?= htmlspecialchars($filterSearch) ?>"
               placeholder="Search by name or product...">
        <a href="orders.php" class="filter-btn <?= $filterStatus === '' ? 'filter-btn-active' : 'filter-btn-inactive' ?>">All</a>
        <?php foreach ($statusColors as $s => $color): ?>
        <a href="orders.php?status=<?= $s ?><?= $filterSearch ? '&search='.urlencode($filterSearch) : '' ?>"
           class="filter-btn <?= $filterStatus === $s ? 'filter-btn-active' : 'filter-btn-inactive' ?>"
           style="<?= $filterStatus === $s ? "background:{$color};color:#fff;" : '' ?>">
            <?= $statusIcons[$s] ?> <?= ucfirst($s) ?>
            <?php if (isset($statMap[$s])): ?>
                <span style="margin-left:4px;opacity:0.7">(<?= $statMap[$s] ?>)</span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
        <?php if ($filterSearch): ?>
            <button type="submit" class="filter-btn filter-btn-active">🔍 Search</button>
        <?php endif; ?>
    </form>

    <!-- TABLE -->
    <?php if (empty($orderGroups)): ?>
        <div class="empty-orders">
            <span>📭</span>
            No orders found.
        </div>
    <?php else: ?>
    <table class="orders-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Products</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Payment</th>
                <th>Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orderGroups as $group):
                $gid    = $group['order_group_id'];
                $items  = $groupItems[$gid] ?? [];
                $status = $items[0]['status'] ?? 'pending';
            ?>
            <tr>
                <td style="opacity:0.4; font-size:12px; vertical-align:top; padding-top:18px;">#<?= $group['first_id'] ?></td>

                <!-- PRODUCTS COLUMN -->
                <td>
                    <?php foreach ($items as $item):
                        $img = $item['p_img'] ?? $item['main_image'] ?? null;
                    ?>
                    <div class="product-cell" style="margin-bottom:<?= count($items) > 1 ? '8px' : '0' ?>;">
                        <?php if ($img): ?>
                            <img src="../uploads/products/<?= htmlspecialchars($img) ?>"
                                 class="product-thumb" alt="">
                        <?php endif; ?>
                        <div>
                            <span class="product-name"><?= htmlspecialchars($item['product_name']) ?></span>
                            <div style="font-size:11px; opacity:0.45;">Qty: <?= $item['quantity'] ?> · €<?= number_format($item['total_price'], 2) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </td>

                <td style="vertical-align:top; padding-top:14px;">
                    <div style="font-weight:600;"><?= htmlspecialchars($items[0]['delivery_name'] ?? $group['user_name']) ?></div>
                    <?php if (!empty($items[0]['delivery_address'])): ?>
                        <div style="font-size:11px; opacity:0.45; margin-top:3px; max-width:180px; line-height:1.4;">
                            <?= htmlspecialchars($items[0]['delivery_address']) ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($items[0]['delivery_phone'])): ?>
                        <div style="font-size:11px; color:#60a5fa; margin-top:2px;">📞 <?= htmlspecialchars($items[0]['delivery_phone']) ?></div>
                    <?php endif; ?>
                </td>

                <td class="price-cell" style="vertical-align:top; padding-top:18px;">€<?= number_format($group['group_total'], 2) ?></td>

                <td style="vertical-align:top; padding-top:16px;">
                    <?php $pm = $items[0]['payment_method'] ?? 'cash_on_delivery'; ?>
                    <?php if ($pm === 'card'): ?>
                        <span style="color:#60a5fa; font-size:13px; font-weight:700;">💳 Card</span>
                    <?php else: ?>
                        <span style="color:#4ade80; font-size:13px; font-weight:700;">🚚 Cash</span>
                    <?php endif; ?>
                </td>

                <td class="date-cell" style="vertical-align:top; padding-top:18px;"><?= date('d M Y, H:i', strtotime($group['order_date'])) ?></td>

                <!-- STATUS — updates ALL items in group -->
                <td style="vertical-align:top; padding-top:14px;">
                    <form method="POST">
                        <input type="hidden" name="group_id" value="<?= htmlspecialchars($gid) ?>">
                        <select name="status" class="status-select"
                                onchange="this.form.submit()"
                                style="border-color:<?= $statusColors[$status] ?>; color:<?= $statusColors[$status] ?>">
                            <?php foreach ($statusColors as $s => $color): ?>
                                <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>>
                                    <?= $statusIcons[$s] ?> <?= ucfirst($s) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

</div>

<script>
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