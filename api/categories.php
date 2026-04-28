<?php
// Simple combined category endpoint: GET lists categories, POST creates one.
require_once __DIR__ . '/db.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    require __DIR__ . '/get_categories.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/create_category.php';
}

json_error('Method not allowed', 405);
?>
