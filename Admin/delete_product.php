<?php
include "db_connect.php";

if (isset($_GET['id'])) {

    $id = $_GET['id'];

    // Get image path
    $row = $conn->query("SELECT image FROM products WHERE id=$id")->fetch_assoc();
    if ($row && isset($row['image'])) {
        $stored = $row['image'];
        // Support both cases: stored value may be 'uploads/filename' or just 'filename'
        // Check project-level uploads folder and Admin's uploads path
        $path1 = __DIR__ . '/../' . $stored; // if DB has 'uploads/filename' or 'filename'
        $path2 = __DIR__ . '/uploads/' . $stored; // Admin/uploads/filename
        $path3 = __DIR__ . '/../uploads/' . $stored; // ../uploads/filename
        if (file_exists($path1)) {
            @unlink($path1);
        } elseif (file_exists($path2)) {
            @unlink($path2);
        } elseif (file_exists($path3)) {
            @unlink($path3);
        }
    }

    $sql = "DELETE FROM products WHERE id=$id";

    if ($conn->query($sql)) {
        echo "success";
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
