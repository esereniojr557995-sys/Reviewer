<?php
// ── Image Upload Handler ────────────────────────────────────────────────────
function uploadImage(array $file): array {
    // No file chosen
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'filename' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload error code: ' . $file['error']];
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File exceeds 5 MB limit.'];
    }

    // Validate MIME type using finfo (more secure than trusting $_FILES['type'])
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    if (!in_array($mimeType, ALLOWED_TYPES, true)) {
        return ['success' => false, 'message' => 'Only JPG, PNG, GIF, and WEBP images are allowed.'];
    }

    // Build a unique filename
    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('img_', true) . '.' . strtolower($ext);
    $dest     = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['success' => false, 'message' => 'Could not save the uploaded file.'];
    }

    return ['success' => true, 'filename' => $filename];
}

// ── Delete an uploaded image file ───────────────────────────────────────────
function deleteImage(?string $filename): void {
    if ($filename) {
        $path = UPLOAD_DIR . $filename;
        if (file_exists($path)) {
            unlink($path);
        }
    }
}

// ── Sanitize output ─────────────────────────────────────────────────────────
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// ── Flash messages ──────────────────────────────────────────────────────────
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
?>
