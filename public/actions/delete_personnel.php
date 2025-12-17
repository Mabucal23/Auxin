<?php
session_start();
// Adjust these paths if your folder structure is different
require_once(__DIR__ . '/../../config/db.php');
require_once(__DIR__ . '/../../functions/auth.php');
checkAuth(); // Ensure only logged-in users access this

// 1. Check if an ID was passed in the URL (e.g., delete_personnel.php?id=5)
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    
    $id = $_GET['id'];
    
    // 2. Prepare the DELETE statement
    $stmt = $mysqli->prepare("DELETE FROM personnel WHERE id = ?");
    
    if ($stmt) {
        // 3. Bind the ID to the query
        $stmt->bind_param("i", $id);
        
        // 4. Execute
        if ($stmt->execute()) {
            // Success: Go back to dashboard
            header("Location: ../admin_dashboard.php?success=Deleted#personnel");
        } else {
            // Database Error (Often caused by Foreign Keys - see note below)
            error_log("Delete Error: " . $stmt->error);
            header("Location: ../admin_dashboard.php?error=DeleteFailed#personnel");
        }
        $stmt->close();
    } else {
        header("Location: ../admin_dashboard.php?error=SystemError#personnel");
    }

} else {
    // No ID provided
    header("Location: ../admin_dashboard.php#personnel");
}

$mysqli->close();
?>