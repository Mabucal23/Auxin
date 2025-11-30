<?php
include_once("../../config/db.php");

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Get all the data from the form
    $equipment_id = (int)$_POST['equipment_id'];
    $name = $_POST['name'];
    $location = $_POST['location'];
    $status = $_POST['status'];
    $condition_status = $_POST['condition_status'];

    // Basic validation
    if (empty($equipment_id) || empty($name) || empty($location)) {
        die("Error: Missing required data.");
    }

    // Prepare the SQL UPDATE statement
    $sql = "UPDATE equipment SET 
                name = ?, 
                location = ?, 
                status = ?, 
                condition_status = ?
            WHERE 
                id = ?";
    
    $stmt = $mysqli->prepare($sql);
    
    if ($stmt) {
        // Bind the parameters
        $stmt->bind_param("ssssi", $name, $location, $status, $condition_status, $equipment_id);
        
        // Execute the statement
        if ($stmt->execute()) {
            // Success: Redirect back to the equipment tab
            header("Location: ../admin_dashboard.php#equipment");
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
    // Not a POST request, redirect back
    header("Location: ../admin_dashboard.php#equipment");
    exit;
}
?>