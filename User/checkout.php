<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "shahji";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $payment = $_POST['payment'];
    $cart = json_decode($_POST['cart'], true);

    $itemsList = [];
    $total = 0;

    foreach ($cart as $item) {
        $itemsList[] = $item['name'] . " x " . $item['quantity'];
        $total += $item['price'] * $item['quantity'];
    }

    $itemsString = implode(", ", $itemsList);

    $stmt = $conn->prepare("INSERT INTO orders (name, email, phone, address, payment, items, total) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssd", $name, $email, $phone, $address, $payment, $itemsString, $total);

    if ($stmt->execute()) {
        echo "success";
    } else {
        echo "error: " . $conn->error;
    }

    $stmt->close();
    $conn->close();
}
?>
