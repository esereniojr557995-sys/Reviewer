<?php
session_start();
require 'includes/db.php';
require 'includes/helpers.php';

// ── Fetch related table data for dropdowns ───────────────────────────────────
$categories = $conn->query("SELECT id, name FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$brands     = $conn->query("SELECT id, name FROM brands     ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$errors = [];
$old    = ['name'=>'','description'=>'','category_id'=>'','brand_id'=>''];

// ── Handle POST (form submission) ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize / validate
    $name        = trim($_POST['name']        ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $brand_id    = (int)($_POST['brand_id']    ?? 0);

    $old = compact('name', 'description', 'category_id', 'brand_id');

    if ($name === '')        $errors['name']        = 'Product name is required.';
    if ($description === '') $errors['description'] = 'Description is required.';
    if ($category_id <= 0)  $errors['category_id'] = 'Please select a category.';
    if ($brand_id    <= 0)  $errors['brand_id']    = 'Please select a brand.';

    // Handle image upload
    $imageFilename = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = uploadImage($_FILES['image']);
        if (!$upload['success']) {
            $errors['image'] = $upload['message'];
        } else {
            $imageFilename = $upload['filename'];
        }
    }

    if (empty($errors)) {
        // INSERT into products table
        $stmt = $conn->prepare(
            "INSERT INTO products (name, description, category_id, brand_id, image)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('ssiis', $name, $description, $category_id, $brand_id, $imageFilename);
        $stmt->execute();
        $stmt->close();

        setFlash('success', "Product \"$name\" created successfully!");
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product — ProductVault</title>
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
            <h1>Add New Product</h1>
            <p>Fill in the details below to create a new product record.</p>
        </div>
    </div>

    <div class="card" style="max-width:720px;">
        <div class="card-header"><h2>Product Information</h2></div>
        <div class="card-body">

            <form method="POST" enctype="multipart/form-data" novalidate>

                <div class="form-grid">

                    <!-- Name -->
                    <div class="form-group">
                        <label class="form-label" for="name">Product Name *</label>
                        <input class="form-control <?= isset($errors['name']) ? 'is-error' : '' ?>"
                               type="text" id="name" name="name"
                               value="<?= e($old['name']) ?>"
                               placeholder="e.g. WH-1000XM5 Headphones">
                        <?php if (isset($errors['name'])): ?>
                        <span class="field-error">⚠ <?= e($errors['name']) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Category + Brand (side by side) -->
                    <div class="form-grid form-grid-2">
                        <div class="form-group">
                            <label class="form-label" for="category_id">Category *</label>
                            <select class="form-control" id="category_id" name="category_id">
                                <option value="">— Select —</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"
                                    <?= $old['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['category_id'])): ?>
                            <span class="field-error">⚠ <?= e($errors['category_id']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="brand_id">Brand *</label>
                            <select class="form-control" id="brand_id" name="brand_id">
                                <option value="">— Select —</option>
                                <?php foreach ($brands as $brand): ?>
                                <option value="<?= $brand['id'] ?>"
                                    <?= $old['brand_id'] == $brand['id'] ? 'selected' : '' ?>>
                                    <?= e($brand['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['brand_id'])): ?>
                            <span class="field-error">⚠ <?= e($errors['brand_id']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="form-group">
                        <label class="form-label" for="description">Description *</label>
                        <textarea class="form-control" id="description" name="description"
                                  placeholder="Short product description…"><?= e($old['description']) ?></textarea>
                        <?php if (isset($errors['description'])): ?>
                        <span class="field-error">⚠ <?= e($errors['description']) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Image Upload -->
                    <div class="form-group">
                        <label class="form-label">Product Image</label>

                        <div class="upload-zone" id="uploadZone">
                            <input type="file" id="imageInput" name="image" accept="image/*">
                            <div class="upload-zone-icon">🖼️</div>
                            <p><strong>Click to choose</strong> or drag & drop an image</p>
                            <p style="margin-top:4px;font-size:12px;color:#aaa;">JPG, PNG, GIF, WEBP — max 5 MB</p>
                        </div>

                        <div id="previewWrap" style="display:none;" class="upload-preview">
                            <img id="previewImg" src="" alt="Preview">
                            <button type="button" class="upload-preview-remove" id="removeBtn">✕</button>
                        </div>

                        <?php if (isset($errors['image'])): ?>
                        <span class="field-error">⚠ <?= e($errors['image']) ?></span>
                        <?php endif; ?>
                    </div>

                </div><!-- /form-grid -->

                <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:24px;padding-top:20px;border-top:1px solid var(--border);">
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Create Product</button>
                </div>

            </form>
        </div>
    </div>

</div>

<style>
.is-error { border-color: var(--danger) !important; }
.field-error { font-size: 12px; color: var(--danger); margin-top: 2px; }
</style>

<script>
// ── Drag-and-drop + click-to-upload image preview ────────────────────────────
const zone      = document.getElementById('uploadZone');
const input     = document.getElementById('imageInput');
const preview   = document.getElementById('previewImg');
const previewWrap = document.getElementById('previewWrap');
const removeBtn = document.getElementById('removeBtn');

zone.addEventListener('click', () => input.click());

zone.addEventListener('dragover', e => {
    e.preventDefault();
    zone.classList.add('dragover');
});
zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
zone.addEventListener('drop', e => {
    e.preventDefault();
    zone.classList.remove('dragover');
    const file = e.dataTransfer.files[0];
    if (file) showPreview(file);
    // Assign dropped file to the input (so it gets submitted)
    const dt = new DataTransfer();
    dt.items.add(file);
    input.files = dt.files;
});

input.addEventListener('change', () => {
    if (input.files[0]) showPreview(input.files[0]);
});

function showPreview(file) {
    if (!file.type.startsWith('image/')) {
        alert('Please choose an image file.');
        return;
    }
    const reader = new FileReader();
    reader.onload = e => {
        preview.src = e.target.result;
        zone.style.display = 'none';
        previewWrap.style.display = 'inline-block';
        previewWrap.style.width = '100%';
    };
    reader.readAsDataURL(file);
}

removeBtn.addEventListener('click', () => {
    input.value = '';
    preview.src = '';
    zone.style.display = '';
    previewWrap.style.display = 'none';
});
</script>

</body>
</html>
