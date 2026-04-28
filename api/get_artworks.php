<?php
// Returns uploaded files as JSON, or dashboard stats when ?stats=1 is used.
require_once __DIR__ . '/db.php';
require_login();

if (isset($_GET['stats'])) {
    $total = (int)$conn->query('SELECT COUNT(*) AS total FROM artworks')->fetch_assoc()['total'];
    $recent = [];
    $result = $conn->query("
        SELECT a.id, a.title, a.description, a.filename, a.filename AS image, a.file_type, a.file_type AS media_type,
               a.category_id, c.name AS category_name, c.name AS category, a.created_at
        FROM artworks a
        LEFT JOIN categories c ON c.id = a.category_id
        ORDER BY a.created_at DESC, a.id DESC
        LIMIT 5
    ");
    while ($row = $result->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $row['category_id'] = (int)$row['category_id'];
        $row['type'] = $row['file_type'];
        $recent[] = $row;
    }
    json_response(['totalArtworks' => $total, 'recentUploads' => $recent]);
}

$categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$sql = "
    SELECT a.id, a.title, a.description, a.filename, a.filename AS image, a.file_type, a.file_type AS media_type,
           a.category_id, c.name AS category_name, c.name AS category, a.created_at
    FROM artworks a
    LEFT JOIN categories c ON c.id = a.category_id
";

if ($categoryId > 0) {
    $sql .= ' WHERE a.category_id = ?';
    $stmt = $conn->prepare($sql . ' ORDER BY a.created_at DESC, a.id DESC');
    $stmt->bind_param('i', $categoryId);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql . ' ORDER BY a.created_at DESC, a.id DESC');
}

$artworks = [];
while ($row = $result->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['category_id'] = (int)$row['category_id'];
    $row['type'] = $row['file_type'];
    $artworks[] = $row;
}

json_response($artworks);
?>
