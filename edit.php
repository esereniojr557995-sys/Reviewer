<?php
session_start();
require 'includes/db.php';
require 'includes/helpers.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: index.php'); exit; }

// Fetch existing product
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) { header('Location: index.php'); exit; }

// Fetch related table dropdowns
$categories = $conn->query("SELECT id, name FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$brands     = $conn->query("SELECT id, name FROM brands     ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$errors = [];
// Pre-fill with existing values
$old = [
    'name'        => $product['name'],
    'description' => $product['description'],
    'category_id' => $product['category_id'],
    'brand_id'    => $product['brand_id'],
];

// ── Handle POST ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name']        ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $brand_id    = (int)($_POST['brand_id']    ?? 0);
    $removeImage = isset($_POST['remove_image']);

    $old = compact('name', 'description', 'category_id', 'brand_id');

    if ($name === '')        $errors['name']        = 'Product name is required.';
    if ($description === '') $errors['description'] = 'Description is required.';
    if ($category_id <= 0)  $errors['category_id'] = 'Please select a category.';
    if ($brand_id    <= 0)  $errors['brand_id']    = 'Please select a brand.';

    // Handle image
    $newFilename   = $product['image']; // keep existing by default
    $uploadAttempt = isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE;

    if ($uploadAttempt) {
        $upload = uploadImage($_FILES['image']);
        if (!$upload['success']) {
            $errors['image'] = $upload['message'];
        } else {
            // Delete old image file if replacing
            deleteImage($product['image']);
            $newFilename = $upload['filename'];
        }
    } elseif ($removeImage) {
        deleteImage($product['image']);
        $newFilename = null;
    }

    if (empty($errors)) {
        $stmt = $conn->prepare(
            "UPDATE products
             SET name=?, description=?, category_id=?, brand_id=?, image=?
             WHERE id=?"
        );
        $stmt->bind_param('ssiisi', $name, $description, $category_id, $brand_id, $newFilename, $id);
        $stmt->execute();
        $stmt->close();

        setFlash('success', "Product \"$name\" updated successfully!");
        header("Location: view.php?id=$id");
        exit;
    }

    // On error — refresh product image state
    $product['image'] = $newFilename;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product — ProductVault</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="topbar">
    <div class="topbar-brand">📦 Product<span>Vault</span></div>
    <a href="view.php?id=<?= $id ?>" class="btn btn-secondary">← Back</a>
</header>

<div class="container">

    <div class="page-header">
        <div>
            <h1>Edit Product</h1>
            <p>Updating: <strong><?= e($product['name']) ?></strong></p>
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
                               value="<?= e($old['name']) ?>">
                        <?php if (isset($errors['name'])): ?>
                        <span class="field-error">⚠ <?= e($errors['name']) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Category + Brand -->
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
                        <textarea class="form-control" id="description" name="description"><?= e($old['description']) ?></textarea>
                        <?php if (isset($errors['description'])): ?>
                        <span class="field-error">⚠ <?= e($errors['description']) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Image Upload -->
                    <div class="form-group">
                        <label class="form-label">Product Image</label>

                        <?php if ($product['image']): ?>
                        <!-- Existing image -->
                        <div id="existingImageWrap">
                            <div class="upload-preview" style="display:inline-block;width:100%;">
                                <img src="<?= e(UPLOAD_URL . $product['image']) ?>"
                                     alt="Current image"
                                     id="currentImg">
                                <button type="button" class="upload-preview-remove"
                                        id="removeCurrentBtn" title="Remove image">✕</button>
                            </div>
                            <input type="hidden" name="remove_image" id="removeImageFlag" value="" disabled>
                            <p style="font-size:12px;color:var(--muted);margin-top:6px;">
                                Current image. Click ✕ to remove, or choose a new file below to replace it.
                            </p>
                        </div>
                        <?php endif; ?>

                        <!-- Upload zone (shown when no existing image or after removal) -->
                        <div class="upload-zone <?= $product['image'] ? 'hidden-zone' : '' ?>" id="uploadZone"
                             style="<?= $product['image'] ? 'display:none;margin-top:10px;' : '' ?>">
                            <input type="file" id="imageInput" name="image" accept="image/*">
                            <div class="upload-zone-icon">🖼️</div>
                            <p><strong>Click to choose</strong> or drag & drop</p>
                            <p style="margin-top:4px;font-size:12px;color:#aaa;">JPG, PNG, GIF, WEBP — max 5 MB</p>
                        </div>

                        <!-- New image preview (after picking a file) -->
                        <div id="newPreviewWrap" style="display:none;" class="upload-preview">
                            <img id="newPreviewImg" src="" alt="New image preview">
                            <button type="button" class="upload-preview-remove" id="cancelNewBtn">✕</button>
                        </div>

                        <?php if (isset($errors['image'])): ?>
                        <span class="field-error">⚠ <?= e($errors['image']) ?></span>
                        <?php endif; ?>
                    </div>

                </div><!-- /form-grid -->

                <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:24px;padding-top:20px;border-top:1px solid var(--border);">
                    <a href="view.php?id=<?= $id ?>" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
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
const zone         = document.getElementById('uploadZone');
const input        = document.getElementById('imageInput');
const newPreview   = document.getElementById('newPreviewImg');
const newPreviewWrap = document.getElementById('newPreviewWrap');
const cancelNewBtn = document.getElementById('cancelNewBtn');
const removeCurrentBtn = document.getElementById('removeCurrentBtn');
const existingWrap = document.getElementById('existingImageWrap');
const removeFlag   = document.getElementById('removeImageFlag');

// Click zone to open file dialog
if (zone) zone.addEventListener('click', () => input && input.click());

// Drag-and-drop
if (zone) {
    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('dragover'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
    zone.addEventListener('drop', e => {
        e.preventDefault(); zone.classList.remove('dragover');
        const file = e.dataTransfer.files[0];
        if (file) { showNewPreview(file); assignFile(file); }
    });
}

if (input) input.addEventListener('change', () => {
    if (input.files[0]) showNewPreview(input.files[0]);
});

function showNewPreview(file) {
    if (!file.type.startsWith('image/')) { alert('Please choose an image file.'); return; }
    const reader = new FileReader();
    reader.onload = e => {
        newPreview.src = e.target.result;
        zone.style.display = 'none';
        newPreviewWrap.style.display = 'inline-block';
        newPreviewWrap.style.width   = '100%';
    };
    reader.readAsDataURL(file);
}

function assignFile(file) {
    const dt = new DataTransfer();
    dt.items.add(file);
    input.files = dt.files;
}

// Cancel new file selection
if (cancelNewBtn) cancelNewBtn.addEventListener('click', () => {
    input.value = '';
    newPreview.src = '';
    newPreviewWrap.style.display = 'none';
    zone.style.display = '';
});

// Remove existing image
if (removeCurrentBtn) removeCurrentBtn.addEventListener('click', () => {
    existingWrap.style.display = 'none';
    zone.style.display = '';
    if (removeFlag) { removeFlag.disabled = false; removeFlag.value = '1'; }
});
</script>

</body>
</html>
