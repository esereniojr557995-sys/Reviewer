<?php
// ── Database Configuration ──────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // XAMPP default
define('DB_PASS', '');           // XAMPP default (no password)
define('DB_NAME', 'productvault');

// ── Connect via MySQLi ──────────────────────────────────────────────────────
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;padding:40px;color:#c0392b;">
        <h2>⚠ Database Connection Failed</h2>
        <p>' . htmlspecialchars($conn->connect_error) . '</p>
        <p>Make sure XAMPP MySQL is running and you have imported <code>database.sql</code>.</p>
    </div>');
}

$conn->set_charset('utf8mb4');

// ── Upload config ───────────────────────────────────────────────────────────
// __DIR__ = .../productvault/includes  →  go one level up to project root
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/');
define('UPLOAD_URL', 'uploads/');
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB

// Auto-create uploads folder if it doesn't exist
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}
?>
