<?php
// Creates a new category and its matching uploads folder.
require_once __DIR__ . '/db.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$input = get_json_input();
$name = trim($input['name'] ?? $_POST['name'] ?? '');

if ($name === '') {
    json_error('Category name is required');
}
if (strlen($name) > 120) {
    json_error('Category name must be 120 characters or fewer');
}

$stmt = $conn->prepare('SELECT id FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1');
$stmt->bind_param('s', $name);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    json_error('Category already exists', 409);
}

$stmt = $conn->prepare('INSERT INTO categories (name) VALUES (?)');
$stmt->bind_param('s', $name);
$stmt->execute();
ensure_category_folder($name);

json_success([
    'message' => 'Category created successfully',
    'category' => ['id' => $stmt->insert_id, 'name' => $name]
], 201);
?>
