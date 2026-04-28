<?php
// Logs the admin user in and stores the session in a PHP cookie.
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$input = get_json_input();
$username = trim($input['username'] ?? $_POST['username'] ?? '');
$password = (string)($input['password'] ?? $_POST['password'] ?? '');

if ($username === '' || $password === '') {
    json_error('Username and password are required');
}

$stmt = $conn->prepare('SELECT id, username, password FROM users WHERE username = ? LIMIT 1');
$stmt->bind_param('s', $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user || !password_verify($password, $user['password'])) {
    json_error('Invalid username or password', 401);
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['username'] = $user['username'];

json_success([
    'message' => 'Login successful',
    'user' => ['id' => (int)$user['id'], 'username' => $user['username']]
]);
?>
