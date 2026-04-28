<?php
// Shared database and helper file for every PHP API endpoint.
// Copy api/config.example.php to api/config.php and add your hosting database values.
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

session_name('sss_family_backup');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$configFile = __DIR__ . '/config.php';
$dbConfig = is_file($configFile) ? require $configFile : [];
if (!is_array($dbConfig)) {
    $dbConfig = [];
}

$DB_HOST = $dbConfig['host'] ?? (getenv('DB_HOST') ?: 'localhost');
$DB_USER = $dbConfig['user'] ?? (getenv('DB_USER') ?: '');
$DB_PASS = $dbConfig['pass'] ?? (getenv('DB_PASS') ?: '');
$DB_NAME = $dbConfig['name'] ?? (getenv('DB_NAME') ?: '');

if ($DB_USER === '' || $DB_NAME === '') {
    json_error('Database is not configured. Copy api/config.example.php to api/config.php and add your hosting MySQL credentials.', 500);
}

try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (Throwable $e) {
    json_error('Database connection failed. Check api/config.php MySQL credentials.', 500);
}

function json_response($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

function json_success($data = [], $statusCode = 200) {
    json_response(array_merge(['status' => 'success'], $data), $statusCode);
}

function json_error($message, $statusCode = 400) {
    json_response(['status' => 'error', 'message' => $message], $statusCode);
}

set_exception_handler(function ($e) {
    json_error('Server error. Please check the PHP error log.', 500);
});

set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

function require_login() {
    if (empty($_SESSION['user_id'])) {
        json_error('Access denied. Please login first.', 401);
    }
}

function get_json_input() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function sanitize_folder_name($name) {
    $name = trim((string)$name);
    $name = preg_replace('/[^a-zA-Z0-9]+/', '_', $name);
    $name = trim($name, '_');
    $name = substr($name, 0, 80);
    return $name !== '' ? $name : 'Uncategorized';
}

function upload_root() {
    return realpath(__DIR__ . '/../uploads') ?: (__DIR__ . '/../uploads');
}

function public_upload_path($categoryName, $filename) {
    return 'uploads/' . sanitize_folder_name($categoryName) . '/' . $filename;
}

function ensure_category_folder($categoryName) {
    $root = upload_root();
    if (!is_dir($root)) {
        mkdir($root, 0755, true);
    }

    $folder = $root . DIRECTORY_SEPARATOR . sanitize_folder_name($categoryName);
    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }
    return $folder;
}

function safe_original_name($name) {
    $name = basename((string)$name);
    $name = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $name);
    $name = trim($name, '._-');
    return $name !== '' ? $name : 'file';
}

function unique_upload_name($originalName) {
    $safe = safe_original_name($originalName);
    $ext = strtolower(pathinfo($safe, PATHINFO_EXTENSION));
    $base = pathinfo($safe, PATHINFO_FILENAME);
    $base = substr($base, 0, 80);
    $suffix = time() . '-' . random_int(100000, 999999);
    return $ext ? "{$suffix}-{$base}.{$ext}" : "{$suffix}-{$base}";
}

function upload_error_message($errorCode) {
    $messages = [
        UPLOAD_ERR_INI_SIZE => 'The uploaded file is larger than the server allows.',
        UPLOAD_ERR_FORM_SIZE => 'The uploaded file is too large.',
        UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded.',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
        UPLOAD_ERR_NO_TMP_DIR => 'The server upload temp folder is missing.',
        UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded file.',
        UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the upload.'
    ];
    return $messages[$errorCode] ?? 'Upload failed for one or more files.';
}

function detected_mime_type($tmpName) {
    if (function_exists('finfo_open') && is_file($tmpName)) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $tmpName);
        finfo_close($finfo);
        return $mime ?: 'application/octet-stream';
    }
    return 'application/octet-stream';
}

function validate_uploaded_file($originalName, $tmpName, $size) {
    $maxBytes = 100 * 1024 * 1024;
    if (!is_uploaded_file($tmpName)) {
        json_error('Invalid upload request.');
    }
    if ($size <= 0) {
        json_error('Uploaded file is empty.');
    }
    if ($size > $maxBytes) {
        json_error('Each file must be 100MB or smaller.');
    }

    $safeName = safe_original_name($originalName);
    $extension = strtolower(pathinfo($safeName, PATHINFO_EXTENSION));
    $blockedExtensions = [
        'php', 'php3', 'php4', 'php5', 'phtml', 'phar', 'cgi', 'pl',
        'asp', 'aspx', 'jsp', 'js', 'mjs', 'html', 'htm', 'shtml',
        'exe', 'bat', 'cmd', 'com', 'scr', 'vbs', 'ps1', 'sh'
    ];

    if ($extension === '' || in_array($extension, $blockedExtensions, true)) {
        json_error('This file type is not allowed for security reasons.');
    }

    return detected_mime_type($tmpName);
}

function ensure_schema($conn) {
    $conn->query("
        CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            username VARCHAR(60) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS categories (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL UNIQUE,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS artworks (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            category_id INT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            filename VARCHAR(500) NOT NULL,
            file_type VARCHAR(120) NOT NULL DEFAULT 'application/octet-stream',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_category (category_id),
            KEY idx_date (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $adminUser = 'sss';
    $adminHash = '$2y$10$435J92sy8BESy9QOgq4QquKBOa0mj3sE.zw9NLeD8QbGh0AEmtPMi';
    $stmt = $conn->prepare('INSERT IGNORE INTO users (username, password) VALUES (?, ?)');
    $stmt->bind_param('ss', $adminUser, $adminHash);
    $stmt->execute();

    $defaults = ['Sandhib', 'Saranya', 'Kumar', 'Amma Artworks', 'Family Videos'];
    $stmt = $conn->prepare('INSERT INTO categories (name) VALUES (?) ON DUPLICATE KEY UPDATE name = VALUES(name)');
    foreach ($defaults as $name) {
        $stmt->bind_param('s', $name);
        $stmt->execute();
        ensure_category_folder($name);
    }
}

function db_category($conn, $categoryId) {
    $stmt = $conn->prepare('SELECT id, name FROM categories WHERE id = ?');
    $stmt->bind_param('i', $categoryId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function stored_file_absolute_path($storedPath) {
    $relative = str_replace(['\\', "\0"], ['/', ''], (string)$storedPath);
    $relative = preg_replace('#^/?uploads/#', '', $relative);
    $fullPath = upload_root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    $uploadRoot = realpath(upload_root());
    $real = realpath($fullPath);

    if (!$uploadRoot || !$real || strpos($real, $uploadRoot . DIRECTORY_SEPARATOR) !== 0) {
        return null;
    }

    return $real;
}

function safe_zip_name($name) {
    $name = preg_replace('/[<>:"\/\\\\|?*\x00-\x1F]+/', '_', (string)$name);
    $name = trim(preg_replace('/\s+/', ' ', $name));
    return substr($name !== '' ? $name : 'file', 0, 120);
}

ensure_schema($conn);
?>
