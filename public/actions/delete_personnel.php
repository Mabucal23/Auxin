<?php
include_once("../../config/db.php");

if (isset($_GET['id'])) {
    
    $personnel_id = (int)$_GET['id'];

    // Use UPDATE to "soft delete" the record
    $sql = "UPDATE personnel SET is_active = 0 WHERE id = ?";
    
    $stmt = $mysqli->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("i", $personnel_id);
        
        if ($stmt->execute()) {
            // Success: Redirect back
            header("Location: ../admin_dashboard.php#personnel");
            exit;
        } else {
            die("Error executing statement: " . $stmt->error);
        }
        $stmt->close();
    } else {
        die("Error preparing statement: " . $mysqli->error);
    }
    
    $mysqli->close();

} else {
    // No ID provided
    header("Location: ../admin_dashboard.php#personnel");
    exit;
}
?>