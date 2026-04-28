<?php
// Deletes an empty category and removes its empty uploads folder.
require_once __DIR__ . '/db.php';
require_login();

if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'DELETE'], true)) {
    json_error('Method not allowed', 405);
}

$input = get_json_input();
$categoryId = (int)($input['id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);

if ($categoryId <= 0) {
    json_error('Category id is required');
}

$category = db_category($conn, $categoryId);
if (!$category) {
    json_error('Category not found', 404);
}

$stmt = $conn->prepare('SELECT COUNT(*) AS total FROM artworks WHERE category_id = ?');
$stmt->bind_param('i', $categoryId);
$stmt->execute();
$count = (int)$stmt->get_result()->fetch_assoc()['total'];
if ($count > 0) {
    json_error('Cannot delete category because files exist', 409);
}

$stmt = $conn->prepare('DELETE FROM categories WHERE id = ?');
$stmt->bind_param('i', $categoryId);
$stmt->execute();

$folder = upload_root() . DIRECTORY_SEPARATOR . sanitize_folder_name($category['name']);
if (is_dir($folder) && count(array_diff(scandir($folder), ['.', '..'])) === 0) {
    @rmdir($folder);
}

json_success(['message' => 'Category deleted successfully']);
?>
