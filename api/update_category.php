<?php
// Renames a category, moves its folder, and updates stored file paths.
require_once __DIR__ . '/db.php';
require_login();

if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT'], true)) {
    json_error('Method not allowed', 405);
}

$input = get_json_input();
$categoryId = (int)($input['id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);
$name = trim($input['name'] ?? $_POST['name'] ?? '');

if ($categoryId <= 0) {
    json_error('Category id is required');
}
if ($name === '') {
    json_error('Category name is required');
}
if (strlen($name) > 120) {
    json_error('Category name must be 120 characters or fewer');
}

$category = db_category($conn, $categoryId);
if (!$category) {
    json_error('Category not found', 404);
}

$stmt = $conn->prepare('SELECT id FROM categories WHERE LOWER(name) = LOWER(?) AND id <> ? LIMIT 1');
$stmt->bind_param('si', $name, $categoryId);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    json_error('Category already exists', 409);
}

$oldFolder = upload_root() . DIRECTORY_SEPARATOR . sanitize_folder_name($category['name']);
$newFolder = upload_root() . DIRECTORY_SEPARATOR . sanitize_folder_name($name);

$stmt = $conn->prepare('UPDATE categories SET name = ? WHERE id = ?');
$stmt->bind_param('si', $name, $categoryId);
$stmt->execute();

if (is_dir($oldFolder) && $oldFolder !== $newFolder) {
    if (!is_dir($newFolder)) {
        rename($oldFolder, $newFolder);
    } else {
        foreach (scandir($oldFolder) as $file) {
            if ($file === '.' || $file === '..') continue;
            rename($oldFolder . DIRECTORY_SEPARATOR . $file, $newFolder . DIRECTORY_SEPARATOR . $file);
        }
        @rmdir($oldFolder);
    }
}
ensure_category_folder($name);

$oldPrefix = 'uploads/' . sanitize_folder_name($category['name']) . '/';
$newPrefix = 'uploads/' . sanitize_folder_name($name) . '/';
$stmt = $conn->prepare('UPDATE artworks SET filename = REPLACE(filename, ?, ?) WHERE category_id = ?');
$stmt->bind_param('ssi', $oldPrefix, $newPrefix, $categoryId);
$stmt->execute();

json_success([
    'message' => 'Category renamed successfully',
    'category' => ['id' => $categoryId, 'name' => $name]
]);
?>
