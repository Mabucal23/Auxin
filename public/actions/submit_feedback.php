<?php
session_start();
require_once(__DIR__ . '/../../functions/auth.php'); // Go up two levels
require_once(__DIR__ . '/../../config/db.php');     // Go up two levels
checkAuth();

// Check if ID and action are set
if (isset($_GET['id']) && isset($_GET['action'])) {
    
    $ticket_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];
    
    // Set confirmation status: 1 for 'yes', 2 for 'no'
    $confirmation_status = ($_GET['action'] == 'yes') ? 1 : 2;

    // Prepare a secure update query.
    // This query ONLY updates the ticket if the ID matches AND it belongs to the logged-in user.
    $stmt = $mysqli->prepare("UPDATE tickets 
                              SET user_confirmed = ? 
                              WHERE id = ? AND user_id = ?");
    
    $stmt->bind_param("iii", $confirmation_status, $ticket_id, $user_id);
    $stmt->execute();
    $stmt->close();

    // Set a success message
    $_SESSION['feedback_success'] = "Thank you for your feedback!";

} else {
    // Set an error message
    $_SESSION['feedback_error'] = "Invalid request.";
}

// Redirect back to the status page
header("Location: ../maintenance_status.php");
exit();
?>