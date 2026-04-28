<?php
// Creates one ZIP containing a separate backup ZIP for every category.
require_once __DIR__ . '/db.php';
require_login();

if (!class_exists('ZipArchive')) {
    json_error('PHP ZipArchive extension is not enabled on this server.', 500);
}

$categories = $conn->query('SELECT id, name FROM categories ORDER BY name ASC');
if ($categories->num_rows === 0) {
    json_error('No categories found', 404);
}

$tmpFiles = [];
$outerTmp = tempnam(sys_get_temp_dir(), 'allzip_');
$outer = new ZipArchive();
if ($outer->open($outerTmp, ZipArchive::OVERWRITE) !== true) {
    json_error('Unable to create ZIP file', 500);
}

while ($category = $categories->fetch_assoc()) {
    $categoryTmp = tempnam(sys_get_temp_dir(), 'category_');
    $categoryZip = new ZipArchive();
    $categoryZip->open($categoryTmp, ZipArchive::OVERWRITE);

    $stmt = $conn->prepare('SELECT title, filename FROM artworks WHERE category_id = ? ORDER BY created_at ASC, id ASC');
    $stmt->bind_param('i', $category['id']);
    $stmt->execute();
    $files = $stmt->get_result();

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
        $categoryZip->addFile($path, $ext ? "{$name}.{$ext}" : $name);
        $added++;
    }

    if ($added === 0) {
        $categoryZip->addFromString('README.txt', "This category has no available files.\n");
    }
    $categoryZip->close();

    $tmpFiles[] = $categoryTmp;
    $outer->addFile($categoryTmp, sanitize_folder_name($category['name']) . '-backup.zip');
}

$outer->close();

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="all-category-backups.zip"');
header('Content-Length: ' . filesize($outerTmp));
readfile($outerTmp);

foreach ($tmpFiles as $file) {
    @unlink($file);
}
@unlink($outerTmp);
exit;
?>
