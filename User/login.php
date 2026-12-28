<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Invalid request method.'], 405);
}

$isJson = is_ajax() || (($_POST['format'] ?? '') === 'json');
if (!verify_csrf()) {
    if ($isJson) json_response(['ok' => false, 'error' => 'Security token expired. Please refresh and try again.'], 419);
    echo 'csrf';
    exit;
}

$identifier = trim((string)($_POST['username'] ?? $_POST['email'] ?? ''));
$password   = (string)($_POST['password'] ?? '');

if ($identifier === '' || $password === '') {
    if ($isJson) json_response(['ok' => false, 'error' => 'Please enter your username/email and password.'], 422);
    echo 'invalid';
    exit;
}

$conn = get_db();
$stmt = $conn->prepare('SELECT id, username, full_name, email, phone, password_hash, is_active FROM users WHERE username = ? OR email = ? LIMIT 1');
$stmt->bind_param('ss', $identifier, $identifier);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, (string)$user['password_hash'])) {
    if ($isJson) json_response(['ok' => false, 'error' => 'Invalid username/email or password.'], 401);
    echo 'invalid';
    exit;
}

if ((int)$user['is_active'] !== 1) {
    if ($isJson) json_response(['ok' => false, 'error' => 'Your account has been deactivated. Please contact support.'], 403);
    echo 'inactive';
    exit;
}

login_user($user);
merge_guest_cart_into_user((int)$user['id']);

$redirectTo = 'index.php';
if (!empty($_SESSION['_after_login_redirect'])) {
    $cand = (string)$_SESSION['_after_login_redirect'];
    unset($_SESSION['_after_login_redirect']);
    if (strpos($cand, '://') === false && strpos($cand, '//') !== 0) {
        $redirectTo = $cand;
    }
}

if ($isJson) {
    json_response(['ok' => true, 'message' => 'Welcome back!', 'redirect' => $redirectTo]);
}
echo 'success';
