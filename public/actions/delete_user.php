<?php
// 1. Include your database connection
include_once("../../config/db.php");

// 2. Check if an ID was passed in the URL
if (isset($_GET['id'])) {
    
    // 3. Get the ID and sanitize it (as an integer)
    $user_id = (int)$_GET['id'];

    // 4. Prepare the SQL statement to DEACTIVATE the user
    // We set is_active = 0 instead of deleting
    $sql = "UPDATE users SET is_active = 0 WHERE id = ?";
    
    $stmt = $mysqli->prepare($sql);
    
    if ($stmt) {
        // 5. Bind the ID to the statement
        $stmt->bind_param("i", $user_id);
        
        // 6. Execute the update
        if ($stmt->execute()) {
            // Success: Redirect back to the admin panel, on the 'users' tab
            header("Location: ../admin_dashboard.php#users");
            exit;
        } else {
            // Error handling
            die("Error executing statement: " . $stmt->error);
        }
        
        $stmt->close();
    } else {
        die("Error preparing statement: " . $mysqli->error);
    }
    
    $mysqli->close();

} else {
    // No ID provided, redirect back
    header("Location: ../admin_dashboard.php#users");
    exit;
}
?>