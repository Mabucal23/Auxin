<?php
include_once("../../config/db.php");

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    // Soft delete
    $sql = "UPDATE vehicles SET is_active = 0 WHERE id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header("Location: ../admin_dashboard.php#vehicles");
    } else {
        die("Error: " . $stmt->error);
    }
    $stmt->close();
    $mysqli->close();
}
?>