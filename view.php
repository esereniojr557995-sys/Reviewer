<?php
session_start();
require 'includes/db.php';
require 'includes/helpers.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: index.php'); exit; }

// SELECT with JOIN — fetch one product with its related category & brand
$stmt = $conn->prepare(
    "SELECT p.*, c.name AS category_name, b.name AS brand_name
     FROM products    p
     JOIN categories  c ON p.category_id = c.id
     JOIN brands      b ON p.brand_id    = b.id
     WHERE p.id = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$p) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($p['name']) ?> — ProductVault</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="topbar">
    <div class="topbar-brand">📦 Product<span>Vault</span></div>
    <a href="index.php" class="btn btn-secondary">← Back to list</a>
</header>

<div class="container">

    <div class="page-header">
        <div>
            <h1><?= e($p['name']) ?></h1>
            <p>Product details</p>
        </div>
        <div class="action-group">
            <a href="edit.php?id=<?= $p['id'] ?>"   class="btn btn-secondary">✏ Edit</a>
            <a href="delete.php?id=<?= $p['id'] ?>"
               class="btn btn-danger"
               onclick="return confirm('Delete this product?')">🗑 Delete</a>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:start;">

        <!-- Image panel -->
        <div class="card">
            <div class="card-body" style="padding:16px;">
                <?php if ($p['image']): ?>
                    <img src="<?= e(UPLOAD_URL . $p['image']) ?>"
                         alt="<?= e($p['name']) ?>"
                         style="width:100%;border-radius:6px;object-fit:cover;max-height:340px;">
                <?php else: ?>
                    <div style="height:240px;background:var(--bg);border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:48px;color:var(--border);">
                        📷
                    </div>
                    <p style="text-align:center;color:var(--muted);margin-top:10px;font-size:13px;">No image uploaded</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Info panel -->
        <div class="card">
            <div class="card-header"><h2>Product Info</h2></div>
            <div class="card-body">
                <table style="width:100%;border-collapse:collapse;">
                    <?php
                    $rows = [
                        ['ID',          '#' . $p['id']],
                        ['Name',        $p['name']],
                        ['Category',    $p['category_name']],
                        ['Brand',       $p['brand_name']],
                        ['Description', $p['description']],
                        ['Created',     date('F d, Y  H:i', strtotime($p['created_at']))],
                        ['Updated',     date('F d, Y  H:i', strtotime($p['updated_at']))],
                    ];
                    foreach ($rows as [$label, $value]):
                    ?>
                    <tr style="border-bottom:1px solid var(--border);">
                        <td style="padding:11px 0;width:110px;font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;vertical-align:top;">
                            <?= e($label) ?>
                        </td>
                        <td style="padding:11px 0 11px 16px;color:var(--text);">
                            <?php if ($label === 'Category'): ?>
                                <span class="badge badge-blue"><?= e($value) ?></span>
                            <?php elseif ($label === 'Brand'): ?>
                                <span class="badge badge-gray"><?= e($value) ?></span>
                            <?php else: ?>
                                <?= e($value) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>

    </div>

</div>

<style>@media(max-width:640px){div[style*="grid-template-columns"]{grid-template-columns:1fr!important}}</style>
</body>
</html>
