<?php
require "../config.php";

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

/* =========================
   STATS
========================= */
$totalProducts = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
$lowStock      = $conn->query("SELECT COUNT(*) as c FROM products WHERE quantity <= 2 AND quantity > 0")->fetch_assoc()['c'];
$outStock      = $conn->query("SELECT COUNT(*) as c FROM products WHERE quantity = 0")->fetch_assoc()['c'];

/* PRODUSE */
$result = $conn->query("SELECT * FROM products ORDER BY created_at DESC");

/* CATEGORII */
$categories = $conn->query("SELECT DISTINCT category FROM products");
$catList = [];
while ($cat = $categories->fetch_assoc()) {
    $catList[] = $cat['category'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Manage Products</title>
    <link rel="stylesheet" href="../style.css?v=8">
</head>

<body class="dashboard-body">

<button class="theme-toggle" onclick="toggleTheme()">🌙</button>

<div class="dashboard-container">

    <h2 class="manage-title">Manage Products</h2>

    <!-- STATS -->
    <div class="stats">
        <div class="stat-card stat-total">
            <span class="stat-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>
                </svg>
            </span>
            <strong><?= $totalProducts ?></strong>
            <span>Total Products</span>
        </div>
        <div class="stat-card stat-low">
            <span class="stat-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
            </span>
            <strong><?= $lowStock ?></strong>
            <span>Low Stock</span>
        </div>
        <div class="stat-card stat-out">
            <span class="stat-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
                </svg>
            </span>
            <strong><?= $outStock ?></strong>
            <span>Out of Stock</span>
        </div>
    </div>

    <!-- FILTERS -->
    <div class="filters">

        <!-- Search -->
        <div class="filter-input-wrapper">
            <svg class="filter-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
            </svg>
            <input type="text" id="searchInput" placeholder="Search product...">
        </div>

        <!-- Custom dropdown -->
        <div class="filter-select-wrapper">
            <svg class="filter-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
            </svg>

            <div class="custom-select" id="customSelect">

                <div class="custom-select-selected" id="customSelectSelected">
                    All Categories
                    <svg class="select-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </div>

                <div class="custom-select-options" id="customSelectOptions">
                    <div class="custom-select-option selected" data-value="">All Categories</div>
                    <?php foreach ($catList as $c): ?>
                        <div class="custom-select-option" data-value="<?= htmlspecialchars(strtolower($c)) ?>">
                            <?= htmlspecialchars($c) ?>
                        </div>
                    <?php endforeach; ?>
                </div>

            </div>
        </div>

    </div>

    <!-- PRODUCTS GRID -->
    <div class="products-grid" id="productsGrid">

    <?php while ($product = $result->fetch_assoc()): ?>

        <div class="product-row <?= $product['quantity'] == 0 ? 'is-out' : ($product['quantity'] <= 2 ? 'is-low' : '') ?>"
             data-title="<?= strtolower(htmlspecialchars($product['title'])) ?>"
             data-category="<?= strtolower(htmlspecialchars($product['category'])) ?>">

            <div class="product-image-wrapper">
                <img
                    src="thumb.php?f=<?= urlencode($product['main_image']) ?>"
                    class="product-thumb"
                    alt="Product Image"
                >
                <?php if ($product['quantity'] == 0): ?>
                <div class="badge-corner badge-out">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
                    </svg>
                    OUT
                </div>
                <?php elseif ($product['quantity'] <= 2): ?>
                <div class="badge-corner badge-low">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                    LOW
                </div>
                <?php endif; ?>
                <div class="image-overlay"></div>
            </div>

            <div class="product-info">
                <strong><?= htmlspecialchars($product['title']) ?></strong>
                <span class="product-category"><?= htmlspecialchars($product['category']) ?></span>
                <div class="product-meta">
                    <span class="product-price">€<?= number_format($product['price'], 2) ?></span>
                    <span class="product-qty <?= $product['quantity'] == 0 ? 'qty-out' : ($product['quantity'] <= 2 ? 'qty-low' : '') ?>">
                        Qty: <?= $product['quantity'] ?>
                    </span>
                </div>
            </div>

            <div class="product-actions">
                <a href="edit_product.php?id=<?= $product['id'] ?>" class="btn-edit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/>
                        <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                    Edit
                </a>
                <button class="btn-delete"
                    onclick="openDeleteModal(<?= $product['id'] ?>, '<?= htmlspecialchars($product['title'], ENT_QUOTES) ?>')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/>
                        <path d="M10 11v6M14 11v6"/>
                        <path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/>
                    </svg>
                    Delete
                </button>
            </div>

        </div>

    <?php endwhile; ?>

    </div>

    <div class="back-wrapper">
        <a href="dashboard.php" class="btn-back">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 12H5M12 5l-7 7 7 7"/>
            </svg>
            Back to Dashboard
        </a>
    </div>

</div>

<!-- DELETE MODAL -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal-box">
        <div class="modal-icon">🗑️</div>
        <h3>Delete Product?</h3>
        <p id="modalProductName"></p>
        <div class="modal-actions">
            <button class="modal-cancel" onclick="closeDeleteModal()">Cancel</button>
            <a href="#" class="modal-confirm" id="modalConfirmBtn">Delete</a>
        </div>
    </div>
</div>

<script>
/* ---- THEME ---- */
function toggleTheme() {
    const body = document.body;
    const btn  = document.querySelector(".theme-toggle");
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

/* ---- CUSTOM SELECT ---- */
const customSelect    = document.getElementById("customSelect");
const selectedLabel   = document.getElementById("customSelectSelected");
const selectArrow     = customSelect.querySelector(".select-arrow");
let   selectedCategory = "";

// Toggle open/close
customSelect.querySelector(".custom-select-selected").addEventListener("click", function(e) {
    e.stopPropagation();
    customSelect.classList.toggle("open");
});

// Option click
document.querySelectorAll(".custom-select-option").forEach(function(opt) {
    opt.addEventListener("click", function(e) {
        e.stopPropagation();
        selectedCategory = this.dataset.value;

        // Update label (keep arrow)
        selectedLabel.childNodes[0].textContent = this.textContent.trim() + " ";

        // Mark selected
        document.querySelectorAll(".custom-select-option").forEach(function(o) {
            o.classList.remove("selected");
        });
        this.classList.add("selected");

        customSelect.classList.remove("open");
        applyFilters();
    });
});

// Close on outside click
document.addEventListener("click", function() {
    customSelect.classList.remove("open");
});

/* ---- SEARCH + FILTER ---- */
const searchInput = document.getElementById("searchInput");

function applyFilters() {
    const text = searchInput.value.toLowerCase();
    document.querySelectorAll(".product-row").forEach(function(row) {
        const matchText = row.dataset.title.includes(text);
        const matchCat  = !selectedCategory || row.dataset.category === selectedCategory;
        row.style.display = (matchText && matchCat) ? "block" : "none";
    });
}

searchInput.addEventListener("input", applyFilters);

/* ---- DELETE MODAL ---- */
function openDeleteModal(id, name) {
    document.getElementById("modalProductName").textContent =
        'Are you sure you want to delete "' + name + '"?';
    document.getElementById("modalConfirmBtn").href = "delete_product.php?id=" + id;
    document.getElementById("deleteModal").classList.add("active");
}

function closeDeleteModal() {
    document.getElementById("deleteModal").classList.remove("active");
}

document.getElementById("deleteModal").addEventListener("click", function(e) {
    if (e.target === this) closeDeleteModal();
});

document.addEventListener("keydown", function(e) {
    if (e.key === "Escape") closeDeleteModal();
});
</script>

</body>
</html>