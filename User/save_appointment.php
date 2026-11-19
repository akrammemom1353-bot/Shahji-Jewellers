<?php
include 'db_connect.php';

// Get form data
$name = $_POST['name'] ?? '';
$email = $_POST['email'] ?? '';
$phone = $_POST['phone'] ?? '';
$date = $_POST['date'] ?? '';
$time = $_POST['time'] ?? '';
$service = $_POST['service'] ?? '';

// Validation check
if (empty($name) || empty($email) || empty($phone) || empty($date) || empty($time) || empty($service)) {
    echo "Please fill all fields.";
    exit;
}
// Ensure appointments table exists (safe to run repeatedly)
$create = "CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255),
    email VARCHAR(255),
    phone VARCHAR(50),
    date DATE,
    time TIME,
    service VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
$conn->query($create);

// Use escaped values to avoid SQL errors
$n = $conn->real_escape_string($name);
$e = $conn->real_escape_string($email);
$ph = $conn->real_escape_string($phone);
$d = $conn->real_escape_string($date);
$t = $conn->real_escape_string($time);
$s = $conn->real_escape_string($service);

$sql = "INSERT INTO appointments (name, email, phone, date, time, service) VALUES ('{$n}','{$e}','{$ph}','{$d}','{$t}','{$s}')";

if ($conn->query($sql) === TRUE) {
    echo "success";
} else {
    echo "Database Error: " . $conn->error;
}

$conn->close();
?>
