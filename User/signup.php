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

$username = trim((string)($_POST['username'] ?? ''));
$fullName = trim((string)($_POST['full_name'] ?? ''));
$email    = strtolower(trim((string)($_POST['email'] ?? '')));
$phone    = trim((string)($_POST['phone'] ?? ''));
$password = (string)($_POST['password'] ?? '');

if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $username)) {
    $err = 'Username must be 3–40 characters (letters, numbers, _, ., -).';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $err = 'Please enter a valid email address.';
} elseif (strlen($password) < 8) {
    $err = 'Password must be at least 8 characters long.';
} elseif ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
    $err = 'Please enter a valid phone number.';
} else {
    $err = '';
}

if ($err !== '') {
    if ($isJson) json_response(['ok' => false, 'error' => $err], 422);
    echo $err;
    exit;
}

$conn = get_db();
$chk = $conn->prepare('SELECT id, username, email FROM users WHERE username = ? OR email = ? LIMIT 1');
$chk->bind_param('ss', $username, $email);
$chk->execute();
$exists = $chk->get_result()->fetch_assoc();
$chk->close();

if ($exists) {
    $err = (strtolower($exists['email']) === $email)
        ? 'An account with this email already exists.'
        : 'That username is already taken.';
    if ($isJson) json_response(['ok' => false, 'error' => $err], 409);
    echo $err;
    exit;
}

if ($fullName === '') {
    $fullName = $username;
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare('INSERT INTO users (username, full_name, email, phone, password_hash, is_active) VALUES (?, ?, ?, ?, ?, 1)');
$stmt->bind_param('sssss', $username, $fullName, $email, $phone, $hash);
$ok = $stmt->execute();
$newId = (int)$conn->insert_id;
$stmt->close();

if (!$ok) {
    if ($isJson) json_response(['ok' => false, 'error' => 'Could not create your account. Please try again.'], 500);
    echo 'error';
    exit;
}

if ($isJson) {
    json_response(['ok' => true, 'message' => 'Account created! You can log in now.', 'user_id' => $newId]);
}
echo 'success';
