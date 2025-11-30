<?php
// actions/update_maintenance_status.php

include_once("../../config/db.php");

// 1. Check if ID and Action are provided in the URL
if (isset($_GET['id']) && isset($_GET['action'])) {
    
    $ticket_id = $_GET['id'];
    $action = $_GET['action'];
    $new_status = '';

    // 2. Determine the new status based on the action
    if ($action == 'ongoing') {
        $new_status = 'Ongoing';
    } elseif ($action == 'finish') {
        $new_status = 'Finished';
    } else {
        // Invalid action
        echo "Invalid action.";
        exit;
    }

    // 3. Prepare and execute the database update
    // We assume your maintenance table is named 'maintenance'
    $stmt = $mysqli->prepare("UPDATE tickets SET status = ? WHERE id = ?");
    
    if (!$stmt) {
        error_log("Prepare failed: (" . $mysqli->errno . ") " . $mysqli->error);
        echo "Error: Could not prepare statement.";
        exit;
    }

    $stmt->bind_param("si", $new_status, $ticket_id);

    if ($stmt->execute()) {
        // 4. Success! Redirect back to the admin dashboard, maintenance tab
        header("Location: ../admin_dashboard.php#maintenance");
        exit;
    } else {
        // Handle execute error
        error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        echo "Error: Could not update maintenance ticket.";
    }

    $stmt->close();

} else {
    // If ID or action is missing, redirect back
    header("Location: ../admin_dashboard.php#maintenance");
    exit;
}
?>