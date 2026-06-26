<?php
require "../config.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$userId        = $_SESSION['user']['id'];
$cancelMsg     = "";
$cancelMsgType = "";

/* =====================
   HANDLE CANCEL GROUP
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_group_id'])) {
    $groupId = $_POST['cancel_group_id'];

    // Verify group belongs to this user and is cancellable
    $chk = $conn->prepare("SELECT id, product_id, quantity, status FROM orders WHERE order_group_id=? AND user_id=? AND status IN ('pending','confirmed')");
    $chk->bind_param("si", $groupId, $userId);
    $chk->execute();
    $items = $chk->get_result()->fetch_all(MYSQLI_ASSOC);
    $chk->close();

    if (!empty($items)) {
        foreach ($items as $item) {
            // Cancel
            $upd = $conn->prepare("UPDATE orders SET status='cancelled' WHERE id=?");
            $upd->bind_param("i", $item['id']);
            $upd->execute();
            $upd->close();

            // Restore stock
            $restore = $conn->prepare("UPDATE products SET quantity = quantity + ? WHERE id=?");
            $restore->bind_param("ii", $item['quantity'], $item['product_id']);
            $restore->execute();
            $restore->close();
        }
        $cancelMsg     = "Order cancelled and stock restored.";
        $cancelMsgType = "success";
    } else {
        $cancelMsg     = "This order cannot be cancelled.";
        $cancelMsgType = "error";
    }
}

/* =====================
   LOAD GROUPED ORDERS
===================== */
$stmt = $conn->prepare("
    SELECT order_group_id,
           MIN(created_at) as order_date,
           MAX(status)     as status,
           SUM(total_price) as group_total,
           COUNT(*)         as item_count
    FROM orders
    WHERE user_id = ?
    GROUP BY order_group_id
    ORDER BY MIN(created_at) DESC
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$orderGroups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* Load items for each group */
$groupItems = [];
foreach ($orderGroups as $group) {
    $gid  = $group['order_group_id'];
    $stmt = $conn->prepare("SELECT * FROM orders WHERE order_group_id=? AND user_id=?");
    $stmt->bind_param("si", $gid, $userId);
    $stmt->execute();
    $groupItems[$gid] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$statusColors = [
    'pending'   => ['bg' => '#fbbf2422', 'color' => '#fbbf24', 'icon' => '⏳'],
    'confirmed' => ['bg' => '#60a5fa22', 'color' => '#60a5fa', 'icon' => '✅'],
    'shipped'   => ['bg' => '#a78bfa22', 'color' => '#a78bfa', 'icon' => '🚚'],
    'delivered' => ['bg' => '#4ade8022', 'color' => '#4ade80', 'icon' => '📦'],
    'cancelled' => ['bg' => '#f8717122', 'color' => '#f87171', 'icon' => '❌'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders — AndreiSport</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Barlow:ital,wght@0,300;0,400;0,600;0,700;1,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
    <style>
        .orders-wrapper {
            margin-top: 90px;
            max-width: 900px;
            margin-left: auto; margin-right: auto;
            padding: 30px 40px 80px;
        }
        .page-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 42px; letter-spacing: 2px; margin-bottom: 32px;
        }
        .page-title span { color: #c9a84c; }

        /* ORDER CARD */
        .order-card {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 12px; margin-bottom: 20px;
            overflow: hidden; transition: border-color 0.2s;
        }
        .order-card:hover { border-color: rgba(201,168,76,0.2); }

        .order-card-header {
            display: flex; align-items: center;
            justify-content: space-between;
            padding: 14px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            flex-wrap: wrap; gap: 8px;
        }
        .order-number { font-family: monospace; font-size: 12px; color: rgba(245,245,240,0.4); }
        .order-date   { font-size: 12px; color: rgba(245,245,240,0.35); }
        .status-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 12px; border-radius: 20px;
            font-size: 11px; font-weight: 700;
            letter-spacing: 1px; text-transform: uppercase;
        }

        /* ORDER ITEMS LIST */
        .order-items { padding: 0 20px; }
        .order-item {
            display: flex; align-items: center;
            justify-content: space-between;
            padding: 14px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            gap: 16px;
        }
        .order-item:last-child { border-bottom: none; }
        .order-item-img {
            width: 56px; height: 56px;
            object-fit: cover; border-radius: 8px; flex-shrink: 0;
        }
        .order-item-info { flex: 1; min-width: 0; }
        .order-item-name {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 17px; letter-spacing: 1px; margin-bottom: 2px;
        }
        .order-item-meta { font-size: 12px; color: rgba(245,245,240,0.45); }
        .order-item-price { font-weight: 700; color: #e8c97a; white-space: nowrap; }

        /* ORDER FOOTER */
        .order-card-footer {
            display: flex; align-items: center;
            justify-content: space-between;
            padding: 14px 20px;
            border-top: 1px solid rgba(255,255,255,0.06);
            flex-wrap: wrap; gap: 12px;
        }
        .order-total-label { font-size: 13px; color: rgba(245,245,240,0.45); }
        .order-total-value { font-size: 22px; font-weight: 700; color: #e8c97a; }

        /* CANCEL BUTTON */
        .btn-cancel {
            padding: 8px 18px; border-radius: 6px;
            background: rgba(248,113,113,0.12);
            border: 1px solid rgba(248,113,113,0.35);
            color: #f87171; font-size: 12px; font-weight: 700;
            cursor: pointer; transition: all 0.2s;
        }
        .btn-cancel:hover { background: #ef4444; color: #fff; border-color: #ef4444; }

        /* STATUS TRACKER */
        .status-tracker { padding: 14px 20px; border-top: 1px solid rgba(255,255,255,0.06); }
        .tracker-steps { display: flex; align-items: center; }
        .tracker-step  { display: flex; flex-direction: column; align-items: center; flex: 1; }
        .tracker-dot {
            width: 26px; height: 26px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 700;
            border: 2px solid rgba(255,255,255,0.15);
            background: rgba(255,255,255,0.05);
            color: rgba(255,255,255,0.3); margin-bottom: 5px;
        }
        .tracker-dot.done    { background:#4ade8022; border-color:#4ade80; color:#4ade80; }
        .tracker-dot.current { background:#c9a84c22; border-color:#c9a84c; color:#c9a84c; }
        .tracker-label {
            font-size: 9px; font-weight: 700; letter-spacing: 1px;
            text-transform: uppercase; color: rgba(245,245,240,0.3); text-align: center;
        }
        .tracker-label.active    { color: #c9a84c; }
        .tracker-label.done-label { color: #4ade80; }
        .tracker-line { flex: 1; height: 2px; background: rgba(255,255,255,0.1); margin-bottom: 22px; }
        .tracker-line.done { background: #4ade8066; }

        /* EMPTY */
        .empty-orders { text-align: center; padding: 80px 20px; color: rgba(245,245,240,0.3); }
        .empty-orders .icon { font-size: 64px; display: block; margin-bottom: 16px; }
        .empty-orders p { font-size: 15px; margin-bottom: 20px; }
        .btn-shop {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 12px 28px; background: #c9a84c; color: #0a0a0a;
            font-weight: 700; font-size: 13px; letter-spacing: 1px;
            text-transform: uppercase; border-radius: 4px; text-decoration: none;
        }
        .btn-shop:hover { background: #e8c97a; }

        /* MODAL */
        .modal-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,0.65); backdrop-filter: blur(4px);
            z-index: 9999; justify-content: center; align-items: center;
        }
        .modal-overlay.active { display: flex; }
        .modal-box {
            background: #1e1e1e; color: #fff; border-radius: 16px;
            padding: 40px 32px; max-width: 380px; width: 90%;
            text-align: center; box-shadow: 0 25px 60px rgba(0,0,0,0.6);
            animation: modalIn 0.25s ease;
        }
        @keyframes modalIn { from { transform:scale(0.85); opacity:0; } to { transform:scale(1); opacity:1; } }
        .modal-icon { font-size: 48px; margin-bottom: 14px; }
        .modal-box h3 { font-size: 20px; margin-bottom: 8px; }
        .modal-box p  { font-size: 14px; opacity: 0.6; margin-bottom: 28px; }
        .modal-actions { display: flex; gap: 12px; }
        .modal-actions button {
            flex: 1; padding: 12px 0; border-radius: 8px;
            font-size: 14px; font-weight: 700; cursor: pointer; border: none; transition: 0.2s;
        }
        .modal-keep { background: rgba(255,255,255,0.1); color: #fff; }
        .modal-keep:hover { background: rgba(255,255,255,0.2); }
        .modal-confirm-cancel { background: #dc2626; color: #fff; }
        .modal-confirm-cancel:hover { background: #ef4444; }

        body.light-mode .order-card { background: rgba(255,255,255,0.95); border-color: rgba(0,0,0,0.08); }
        body.light-mode .order-card-header,
        body.light-mode .order-card-footer,
        body.light-mode .status-tracker { border-color: rgba(0,0,0,0.07); }
        body.light-mode .order-item { border-color: rgba(0,0,0,0.05); }
        body.light-mode .order-number,
        body.light-mode .order-date,
        body.light-mode .order-item-meta,
        body.light-mode .order-total-label { color: rgba(0,0,0,0.4); }
        body.light-mode .modal-box { background: #fff; color: #000; }

        @media (max-width: 768px) {
            .orders-wrapper { padding: 20px; margin-top: 80px; }
            .order-item { flex-wrap: wrap; }
            .tracker-label { font-size: 8px; }
        }
    </style>
</head>
<body class="dashboard-body">

<button class="theme-toggle" onclick="toggleTheme()" title="Toggle theme">🌙</button>

<header class="admin-navbar">
    <div class="nav-left"><h2>My Orders</h2></div>
    <nav class="nav-links">
        <a href="../index.php">Home</a>
        <a href="../shop.php">Shop</a>
        <a href="../cart.php">🛒 Cart</a>
        <a href="profile.php">Profile</a>
        <a href="orders.php">My Orders</a>
        <a href="logout.php" class="logout">Logout</a>
    </nav>
</header>

<div class="orders-wrapper">

    <div class="page-title">My <span>Orders</span></div>

    <?php if (isset($_GET['ordered'])): ?>
        <div style="margin-bottom:20px; padding:14px 18px; border-radius:8px;
             background:rgba(74,222,128,0.1); border:1px solid rgba(74,222,128,0.3); color:#4ade80; font-size:14px;">
            ✓ Your order has been placed! We'll contact you soon.
        </div>
    <?php endif; ?>

    <?php if ($cancelMsg): ?>
        <div style="margin-bottom:20px; padding:14px 18px; border-radius:8px;
             background:<?= $cancelMsgType === 'success' ? 'rgba(74,222,128,0.1)' : 'rgba(248,113,113,0.1)' ?>;
             border:1px solid <?= $cancelMsgType === 'success' ? '#4ade8044' : '#f8717144' ?>;
             color:<?= $cancelMsgType === 'success' ? '#4ade80' : '#f87171' ?>; font-size:14px;">
            <?= htmlspecialchars($cancelMsg) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($orderGroups)): ?>
        <div class="empty-orders">
            <span class="icon">🛒</span>
            <p>You haven't placed any orders yet.</p>
            <a href="../shop.php" class="btn-shop">Start Shopping →</a>
        </div>
    <?php else: ?>

        <?php foreach ($orderGroups as $group):
            $gid     = $group['order_group_id'];
            $items   = $groupItems[$gid] ?? [];
            $status  = $items[0]['status'] ?? 'pending';
            $sc      = $statusColors[$status] ?? $statusColors['pending'];
            $steps      = ['pending', 'confirmed', 'shipped', 'delivered'];
            $currentStep = array_search($status, $steps);
            $isCancelled = $status === 'cancelled';
            $canCancel   = in_array($status, ['pending', 'confirmed']);
            $groupTotal  = array_sum(array_column($items, 'total_price'));
        ?>
        <div class="order-card">

            <!-- HEADER -->
            <div class="order-card-header">
                <span class="order-number">Order #<?= $items[0]['id'] ?? '' ?></span>
                <span class="order-date"><?= date('d M Y, H:i', strtotime($group['order_date'])) ?></span>
                <span class="status-badge"
                      style="background:<?= $sc['bg'] ?>; color:<?= $sc['color'] ?>; border:1px solid <?= $sc['color'] ?>55;">
                    <?= $sc['icon'] ?> <?= ucfirst($status) ?>
                </span>
            </div>

            <!-- ITEMS LIST -->
            <div class="order-items">
                <?php foreach ($items as $item): ?>
                <div class="order-item">
                    <img src="../uploads/products/<?= htmlspecialchars($item['main_image'] ?? '') ?>"
                         class="order-item-img"
                         onerror="this.style.display='none'"
                         alt="<?= htmlspecialchars($item['product_name']) ?>">
                    <div class="order-item-info">
                        <div class="order-item-name"><?= htmlspecialchars($item['product_name']) ?></div>
                        <div class="order-item-meta">
                            Qty: <strong><?= $item['quantity'] ?>x</strong> &nbsp;·&nbsp;
                            Unit: <strong>€<?= number_format($item['total_price'] / $item['quantity'], 2) ?></strong>
                        </div>
                    </div>
                    <div class="order-item-price">€<?= number_format($item['total_price'], 2) ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- FOOTER -->
            <div class="order-card-footer">
                <div>
                    <div class="order-total-label">Order Total</div>
                    <div class="order-total-value">€<?= number_format($groupTotal, 2) ?></div>
                </div>
                <div style="text-align:center;">
                    <?php $pm = $items[0]['payment_method'] ?? 'cash_on_delivery'; ?>
                    <?php if ($pm === 'card'): ?>
                        <div style="font-size:12px; color:#60a5fa; font-weight:700;">💳 Paid by Card</div>
                    <?php else: ?>
                        <div style="font-size:12px; color:#4ade80; font-weight:700;">🚚 Cash on Delivery</div>
                    <?php endif; ?>
                </div>
                <?php if ($canCancel): ?>
                    <button class="btn-cancel"
                            onclick="confirmCancel('<?= htmlspecialchars($gid, ENT_QUOTES) ?>', <?= count($items) ?>)">
                        ✕ Cancel Order
                    </button>
                <?php endif; ?>
            </div>

            <!-- STATUS TRACKER -->
            <div class="status-tracker">
                <?php if ($isCancelled): ?>
                    <div style="color:#f87171; font-size:13px; font-weight:700;">❌ This order has been cancelled.</div>
                <?php else: ?>
                <div class="tracker-steps">
                    <?php foreach ($steps as $i => $step):
                        $isDone    = $i < $currentStep;
                        $isCurrent = $i === $currentStep;
                    ?>
                        <div class="tracker-step">
                            <div class="tracker-dot <?= $isDone ? 'done' : ($isCurrent ? 'current' : '') ?>">
                                <?= $isDone ? '✓' : ($i + 1) ?>
                            </div>
                            <div class="tracker-label <?= $isDone ? 'done-label' : ($isCurrent ? 'active' : '') ?>">
                                <?= ucfirst($step) ?>
                            </div>
                        </div>
                        <?php if ($i < count($steps) - 1): ?>
                            <div class="tracker-line <?= $isDone ? 'done' : '' ?>"></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

        </div>
        <?php endforeach; ?>

    <?php endif; ?>
</div>

<!-- CANCEL MODAL -->
<div class="modal-overlay" id="cancelModal">
    <div class="modal-box">
        <div class="modal-icon">⚠️</div>
        <h3>Cancel Order?</h3>
        <p id="modalText">Are you sure you want to cancel this order?</p>
        <div class="modal-actions">
            <button class="modal-keep" onclick="closeModal()">Keep Order</button>
            <form method="POST" style="flex:1;">
                <input type="hidden" name="cancel_group_id" id="cancelGroupId">
                <button type="submit" class="modal-confirm-cancel" style="width:100%;">Yes, Cancel</button>
            </form>
        </div>
    </div>
</div>

<script>
function confirmCancel(groupId, itemCount) {
    document.getElementById('cancelGroupId').value = groupId;
    document.getElementById('modalText').textContent =
        'Cancel this order (' + itemCount + ' item' + (itemCount > 1 ? 's' : '') + ')? Stock will be restored.';
    document.getElementById('cancelModal').classList.add('active');
}
function closeModal() {
    document.getElementById('cancelModal').classList.remove('active');
}
document.getElementById('cancelModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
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