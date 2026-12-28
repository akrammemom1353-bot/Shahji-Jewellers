<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$isJson = is_ajax() || (($_POST['format'] ?? '') === 'json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isJson) json_response(['ok' => false, 'error' => 'Invalid request method.'], 405);
    die('Invalid request method.');
}

if (!verify_csrf()) {
    if ($isJson) json_response(['ok' => false, 'error' => 'Security token expired. Please refresh and try again.'], 419);
    die('Invalid security token.');
}

$name    = trim((string)($_POST['name'] ?? ''));
$email   = trim((string)($_POST['email'] ?? ''));
$phone   = trim((string)($_POST['phone'] ?? ''));
$date    = trim((string)($_POST['date'] ?? ''));
$time    = trim((string)($_POST['time'] ?? ''));
$service = trim((string)($_POST['service'] ?? ''));

$allowedServices = [
    'Gold Jewellery Consultation',
    'Diamond Custom Design',
    'Bridal Jewellery Styling',
    'Silver Ornament Inquiry',
];

if ($name === '' || $email === '' || $phone === '' || $date === '' || $time === '' || $service === '') {
    $err = 'Please fill in all fields.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $err = 'Please enter a valid email address.';
} elseif (!preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
    $err = 'Please enter a valid phone number.';
} elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d')) {
    $err = 'Please select a valid future date.';
} elseif (!in_array($service, $allowedServices, true)) {
    $err = 'Please choose a valid service.';
} else {
    $err = '';
}

if ($err !== '') {
    if ($isJson) json_response(['ok' => false, 'error' => $err], 422);
    echo $err;
    exit;
}

$conn = get_db();
$stmt = $conn->prepare("INSERT INTO appointments (name, email, phone, date, time, service, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
$stmt->bind_param('ssssss', $name, $email, $phone, $date, $time, $service);
$ok = $stmt->execute();
$stmt->close();

if ($ok) {
    if ($isJson) json_response(['ok' => true, 'message' => 'Your appointment has been booked successfully. We look forward to seeing you!']);
    echo 'success';
} else {
    if ($isJson) json_response(['ok' => false, 'error' => 'Database error. Please try again.'], 500);
    echo 'error';
}
