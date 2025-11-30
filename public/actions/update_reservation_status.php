<?php
// actions/update_reservation_status.php

// Go up two levels to find config/db.php
include_once("../../config/db.php");
// We might need session auth checks here, but for now, let's keep it simple.

// 1. Check if ID and Action are provided in the URL
if (isset($_GET['id']) && isset($_GET['action'])) {
    
    $reservation_id = $_GET['id'];
    $action = $_GET['action'];
    $new_status = '';

    // 2. Determine the new status based on the action
    if ($action == 'approve') {
        $new_status = 'Approved';
    } elseif ($action == 'reject') {
        $new_status = 'Rejected';
    } else {
        // Invalid action
        echo "Invalid action.";
        exit;
    }

    // 3. Prepare and execute the database update
    $stmt = $mysqli->prepare("UPDATE reservations SET status = ? WHERE id = ?");
    
    if (!$stmt) {
        error_log("Prepare failed: (" . $mysqli->errno . ") " . $mysqli->error);
        echo "Error: Could not prepare statement.";
        exit;
    }

    $stmt->bind_param("si", $new_status, $reservation_id);

    if ($stmt->execute()) {
        // 4. Success! Redirect back to the admin dashboard, reservations tab
        header("Location: ../admin_dashboard.php#reservations");
        exit;
    } else {
        // Handle execute error
        error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        echo "Error: Could not update reservation.";
    }

    $stmt->close();

} else {
    // If ID or action is missing, redirect back
    header("Location: ../admin_dashboard.php#reservations");
    exit;
}
?>