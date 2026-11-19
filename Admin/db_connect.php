<?php
$servername = "localhost";
$username = "root";      // change if different
$password = "";          // change if your MySQL has a password
$dbname = "shahji";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
