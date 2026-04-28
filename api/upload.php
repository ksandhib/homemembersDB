<?php
// Handles one or more uploaded files and saves their paths in MySQL.
require_once __DIR__ . '/db.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$categoryId = (int)($_POST['category_id'] ?? 0);

if ($categoryId <= 0) {
    json_error('Please select a category');
}
if ($title === '') {
    json_error('Title is required');
}
if (strlen($title) > 255) {
    json_error('Title must be 255 characters or fewer');
}
if (empty($_FILES['files'])) {
    json_error('Please select at least one file');
}

$category = db_category($conn, $categoryId);
if (!$category) {
    json_error('Please select a valid category');
}

$files = $_FILES['files'];
$count = is_array($files['name']) ? count($files['name']) : 1;
$targetDir = ensure_category_folder($category['name']);
if (!is_writable($targetDir)) {
    json_error('Upload folder is not writable. Check hosting file permissions.', 500);
}
$uploadedIds = [];
$movedFiles = [];

try {
    for ($i = 0; $i < $count; $i++) {
        $error = is_array($files['error']) ? $files['error'][$i] : $files['error'];
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException(upload_error_message($error));
        }

        $originalName = is_array($files['name']) ? $files['name'][$i] : $files['name'];
        $tmpName = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
        $size = is_array($files['size']) ? (int)$files['size'][$i] : (int)$files['size'];
        $fileType = validate_uploaded_file($originalName, $tmpName, $size);
        $storedName = unique_upload_name($originalName);
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $storedName;

        if (!move_uploaded_file($tmpName, $targetPath)) {
            throw new RuntimeException('Could not save uploaded file');
        }
        $movedFiles[] = $targetPath;

        $storedPath = public_upload_path($category['name'], $storedName);
        $fileTitle = $count > 1 ? $title . ' - ' . safe_original_name($originalName) : $title;

        $stmt = $conn->prepare('INSERT INTO artworks (category_id, title, description, filename, file_type) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('issss', $categoryId, $fileTitle, $description, $storedPath, $fileType);
        $stmt->execute();
        $uploadedIds[] = $stmt->insert_id;
    }
} catch (Throwable $e) {
    foreach ($movedFiles as $path) {
        if (is_file($path)) @unlink($path);
    }
    json_error($e->getMessage(), 500);
}

json_success([
    'message' => 'Upload successful',
    'uploadedCount' => count($uploadedIds),
    'artworkIds' => $uploadedIds
]);
?>
