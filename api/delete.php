<?php
// Deletes one uploaded file from disk and removes its database record.
require_once __DIR__ . '/db.php';
require_login();

if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'DELETE'], true)) {
    json_error('Method not allowed', 405);
}

$input = get_json_input();
$id = (int)($input['id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);

if ($id <= 0) {
    json_error('File id is required');
}

$stmt = $conn->prepare("
    SELECT a.id, a.filename, c.name AS category_name
    FROM artworks a
    LEFT JOIN categories c ON c.id = a.category_id
    WHERE a.id = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$artwork = $stmt->get_result()->fetch_assoc();

if (!$artwork) {
    json_error('File not found', 404);
}

$filePath = stored_file_absolute_path($artwork['filename']);
if ($filePath && is_file($filePath)) {
    @unlink($filePath);
}

$stmt = $conn->prepare('DELETE FROM artworks WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();

json_success(['message' => 'File deleted successfully']);
?>
