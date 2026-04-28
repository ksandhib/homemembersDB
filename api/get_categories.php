<?php
// Returns all categories with a count of files in each category.
require_once __DIR__ . '/db.php';
require_login();

$sql = "
    SELECT c.id, c.name, c.created_at, COUNT(a.id) AS media_count
    FROM categories c
    LEFT JOIN artworks a ON a.category_id = c.id
    GROUP BY c.id, c.name, c.created_at
    ORDER BY c.name ASC
";

$result = $conn->query($sql);
$categories = [];
while ($row = $result->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['media_count'] = (int)$row['media_count'];
    $categories[] = $row;
}

json_response($categories);
?>
