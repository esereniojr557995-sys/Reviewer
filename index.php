<?php
session_start();
require 'includes/db.php';
require 'includes/helpers.php';

// ── Search & Filter ─────────────────────────────────────────────────────────
$search    = trim($_GET['search'] ?? '');
$filterCat = (int)($_GET['category_id'] ?? 0);

// ── SELECT with JOIN across 3 tables ────────────────────────────────────────
$sql = "SELECT
            p.id,
            p.name,
            p.description,
            p.image,
            p.created_at,
            c.id   AS category_id,
            c.name AS category_name,
            b.id   AS brand_id,
            b.name AS brand_name
        FROM products  p
        JOIN categories c ON p.category_id = c.id
        JOIN brands     b ON p.brand_id    = b.id
        WHERE 1=1";

$params = [];
$types  = '';

if ($search !== '') {
    $sql    .= " AND (p.name LIKE ? OR p.description LIKE ? OR b.name LIKE ?)";
    $like    = "%$search%";
    $params  = array_merge($params, [$like, $like, $like]);
    $types  .= 'sss';
}

if ($filterCat > 0) {
    $sql    .= " AND c.id = ?";
    $params[] = $filterCat;
    $types   .= 'i';
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ── Stats ────────────────────────────────────────────────────────────────────
$totalProducts  = $conn->query("SELECT COUNT(*) AS n FROM products")->fetch_assoc()['n'];
$totalCats      = $conn->query("SELECT COUNT(*) AS n FROM categories")->fetch_assoc()['n'];
$totalBrands    = $conn->query("SELECT COUNT(*) AS n FROM brands")->fetch_assoc()['n'];
$totalWithImage = $conn->query("SELECT COUNT(*) AS n FROM products WHERE image IS NOT NULL")->fetch_assoc()['n'];

// ── Categories for filter dropdown ───────────────────────────────────────────
$categories = $conn->query("SELECT id, name FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ProductVault — Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- ── Top Bar ─────────────────────────────────────────────────────────────── -->
<header class="topbar">
    <div class="topbar-brand">📦 Product<span>Vault</span></div>
    <a href="create.php" class="btn btn-primary">＋ Add Product</a>
</header>

<div class="container">

    <!-- Flash message -->
    <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>">
        <?= $flash['type'] === 'success' ? '✓' : '✕' ?> <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>

    <!-- Page header -->
    <div class="page-header">
        <div>
            <h1>Products</h1>
            <p>Manage your product catalog</p>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-value"><?= $totalProducts ?></div>
            <div class="stat-label">Total Products</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= $totalCats ?></div>
            <div class="stat-label">Categories</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= $totalBrands ?></div>
            <div class="stat-label">Brands</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= $totalWithImage ?></div>
            <div class="stat-label">With Image</div>
        </div>
    </div>

    <!-- Toolbar: search + filter -->
    <form method="GET" class="toolbar">
        <div class="search-wrap">
            <span class="search-icon">🔍</span>
            <input class="form-control" type="text" name="search"
                   placeholder="Search name, description, brand…"
                   value="<?= e($search) ?>">
        </div>
        <select class="form-control" name="category_id" style="width:auto;min-width:160px;">
            <option value="0">All Categories</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= $filterCat == $cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if ($search || $filterCat): ?>
        <a href="index.php" class="btn btn-secondary">✕ Clear</a>
        <?php endif; ?>
    </form>

    <!-- Product Table -->
    <div class="card">
        <div class="card-header">
            <h2>All Products
                <span style="font-weight:400;color:var(--muted);font-size:13px;">
                    — <?= count($products) ?> result<?= count($products) !== 1 ? 's' : '' ?>
                </span>
            </h2>
            <a href="create.php" class="btn btn-primary btn-sm">＋ Add</a>
        </div>

        <div class="table-wrap">
            <?php if (empty($products)): ?>
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <p>No products found.</p>
                <a href="create.php" class="btn btn-primary">Add your first product</a>
            </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Brand</th>
                        <th>Description</th>
                        <th>Added</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <?php if ($p['image']): ?>
                            <img src="<?= e(UPLOAD_URL . $p['image']) ?>"
                                 alt="<?= e($p['name']) ?>"
                                 class="product-thumb">
                        <?php else: ?>
                            <div class="no-image">📷</div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?= e($p['name']) ?></strong>
                    </td>
                    <td>
                        <span class="badge badge-blue"><?= e($p['category_name']) ?></span>
                    </td>
                    <td>
                        <span class="badge badge-gray"><?= e($p['brand_name']) ?></span>
                    </td>
                    <td style="max-width:220px;color:var(--muted);">
                        <?= e(mb_strimwidth($p['description'], 0, 80, '…')) ?>
                    </td>
                    <td style="color:var(--muted);white-space:nowrap;">
                        <?= date('M d, Y', strtotime($p['created_at'])) ?>
                    </td>
                    <td>
                        <div class="action-group">
                            <a href="view.php?id=<?= $p['id'] ?>"   class="btn btn-secondary btn-sm">View</a>
                            <a href="edit.php?id=<?= $p['id'] ?>"   class="btn btn-secondary btn-sm">Edit</a>
                            <a href="delete.php?id=<?= $p['id'] ?>"
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Delete \'<?= e(addslashes($p['name'])) ?>\'? This cannot be undone.')">
                               Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

</div><!-- /container -->
</body>
</html>
