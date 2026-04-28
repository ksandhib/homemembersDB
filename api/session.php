<?php
// Returns the current login state for the frontend.
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

if (empty($_SESSION['user_id'])) {
    json_response(['authenticated' => false], 401);
}

json_success([
    'authenticated' => true,
    'user' => [
        'id' => (int)$_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? ''
    ]
]);
