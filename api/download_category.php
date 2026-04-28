<?php
// Creates and downloads a ZIP backup for one category.
require_once __DIR__ . '/db.php';
require_login();

$categoryId = (int)($_GET['id'] ?? $_GET['category_id'] ?? 0);
if ($categoryId <= 0) {
    json_error('Category id is required');
}

$category = db_category($conn, $categoryId);
if (!$category) {
    json_error('Category not found', 404);
}
if (!class_exists('ZipArchive')) {
    json_error('PHP ZipArchive extension is not enabled on this server.', 500);
}

$stmt = $conn->prepare('SELECT title, filename FROM artworks WHERE category_id = ? ORDER BY created_at ASC, id ASC');
$stmt->bind_param('i', $categoryId);
$stmt->execute();
$files = $stmt->get_result();

$tmp = tempnam(sys_get_temp_dir(), 'catzip_');
$zip = new ZipArchive();
if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
    json_error('Unable to create ZIP file', 500);
}

$added = 0;
$used = [];
while ($file = $files->fetch_assoc()) {
    $path = stored_file_absolute_path($file['filename']);
    if (!$path || !is_file($path)) continue;

    $ext = pathinfo($path, PATHINFO_EXTENSION);
    $base = safe_zip_name($file['title'] ?: pathinfo($path, PATHINFO_FILENAME));
    $key = strtolower($base);
    $used[$key] = ($used[$key] ?? 0) + 1;
    $name = $used[$key] === 1 ? $base : $base . '-' . $used[$key];
    $zip->addFile($path, $ext ? "{$name}.{$ext}" : $name);
    $added++;
}
$zip->close();

if ($added === 0) {
    @unlink($tmp);
    json_error('No files found for this category', 404);
}

$fileName = sanitize_folder_name($category['name']) . '-backup.zip';
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Content-Length: ' . filesize($tmp));
readfile($tmp);
@unlink($tmp);
exit;
?>
