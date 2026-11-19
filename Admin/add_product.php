<?php
include "db_connect.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = $_POST["name"];
    $price = $_POST["price"];
    $category = $_POST["category"];

    if (!empty($_FILES["image"]["name"])) {

        // Save uploads to project-level uploads folder so User pages can access them
        $target_dir = __DIR__ . "/../uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }

        $file_name = time() . "_" . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {

                // Store only filename in DB, keep files inside project-level uploads/ folder
            $sql = "INSERT INTO products (name, price, category, image) 
                    VALUES ('" . $conn->real_escape_string($name) . "', '" . $conn->real_escape_string($price) . "', '" . $conn->real_escape_string($category) . "', '" . $conn->real_escape_string($file_name) . "')";

            if ($conn->query($sql)) {
                echo "success";
            } else {
                echo "DB Error: " . $conn->error;
            }

        } else {
            echo "Failed to upload image";
        }

    } else {
        echo "Image required";
    }
}
?>
