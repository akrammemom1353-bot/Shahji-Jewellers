<?php
include 'db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Save into sign up table
    $stmt1 = $conn->prepare("INSERT INTO `sign up` (Username, Email, Password) VALUES (?, ?, ?)");
    $stmt1->bind_param("sss", $username, $email, $password);

    // Save into login table
    $stmt2 = $conn->prepare("INSERT INTO `login` (Username, Password) VALUES (?, ?)");
    $stmt2->bind_param("ss", $username, $password);

    if ($stmt1->execute() && $stmt2->execute()) {
        echo "success";
    } else {
        echo "error: " . $conn->error;
    }

    $stmt1->close();
    $stmt2->close();
}
$conn->close();
?>
