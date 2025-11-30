<?php
session_start();
// --- CORRECTED PATHS ---
// Use __DIR__ to get the current file's directory, then go up two levels
require_once(__DIR__ . '/../../config/db.php'); 
// Also include auth.php if you need functions from it (like checkAuth)
require_once(__DIR__ . '/../../functions/auth.php'); 

// Check if user is logged in
// You might want to use checkAuth() here if it handles redirection
if (!isset($_SESSION['user_id'])) {
    die("Error: You must be logged in to make a request."); 
}

// Check if it's a POST request
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Get data from the form
    $destination = $_POST['destination'];
    $purpose = $_POST['purpose'];
    $date_needed = $_POST['date_needed'];
    
    // 2. Get the user_id from the SESSION (This is secure)
    $user_id = $_SESSION['user_id'];

    // 3. Basic validation
    if (empty($destination) || empty($purpose) || empty($date_needed) || empty($user_id)) {
        die("Error: All fields are required.");
    }

    // 4. Prepare the SQL statement
    // We only insert these 4 fields. status defaults to 'Pending'.
    $sql = "INSERT INTO vehicle_reservations (user_id, destination, purpose, date_needed) 
            VALUES (?, ?, ?, ?)";
    
    // Ensure $mysqli is available from db.php
    if (!isset($mysqli) || !$mysqli) {
        die("Database connection error."); 
    }
            
    $stmt = $mysqli->prepare($sql);
    
    if ($stmt) {
        // 5. Bind parameters
        $stmt->bind_param("isss", $user_id, $destination, $purpose, $date_needed);
        
        // 6. Execute and check for success
        if ($stmt->execute()) {
            // Success! Redirect to the status page so they can see their request.
            header("Location: ../vehicle_status.php");
            exit;
        } else {
            // Provide more specific error if possible
            error_log("Vehicle request insert failed: " . $stmt->error); // Log error
            die("Error submitting request. Please try again later."); // User-friendly message
        }
        $stmt->close();
    } else {
        // Provide more specific error if possible
        error_log("Prepare statement failed: " . $mysqli->error); // Log error
        die("Error preparing request. Please try again later."); // User-friendly message
    }
    
    $mysqli->close();

} else {
    // Not a POST request
    header("Location: ../request_vehicle.php");
    exit;
}
?>