<?php
// Start the session to check for logged-in status
session_start();

// ---------------------------------
// 1. INCLUDE DATABASE CONNECTION
// ---------------------------------
include_once("../../config/db.php");

// ---------------------------------
// 2. SECURITY CHECK
// ---------------------------------
if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    echo "You must be logged in to perform this action.";
    exit;
}

// ---------------------------------
// 3. INPUT VALIDATION
// ---------------------------------
if (!isset($_GET['id']) || !isset($_GET['action'])) {
    header("Location: ../dashboard.php?error=missingparams");
    exit;
}

$request_id = $_GET['id'];
$action = $_GET['action'];
$new_status = '';

switch ($action) {
    case 'reject':
        $new_status = 'Rejected';
        break;
    case 'complete':
        $new_status = 'Completed';
        break;
    default:
        header("Location: ../dashboard.php?error=invalidaction");
        exit;
}

// ---------------------------------
// 4. DATABASE UPDATE
// ---------------------------------

// --- FIXED: Added 'is_read = 0' for notifications ---
$sql = "UPDATE vehicle_reservations SET status = ?, is_read = 0 WHERE id = ?";

// --- FIXED: Switched from $conn to $mysqli (from your code) ---
// --- and added proper MySQLi error checking (no try/catch) ---
$stmt = $mysqli->prepare($sql);

if (!$stmt) {
    // SQL preparation failed
    error_log("MySQLi prepare failed: " . $mysqli->error);
    header("Location: ../dashboard.php?error=db_error");
    exit;
}

// --- FIXED: This is the correct MySQLi way to bind and execute ---
// "s" = string ($new_status), "i" = integer ($request_id)
$stmt->bind_param("si", $new_status, $request_id);

if ($stmt->execute()) {
    // Success
    header("Location: ../dashboard.php?success=statusupdated");
} else {
    // Execute failed
    error_log("MySQLi execute failed: " . $stmt->error);
    header("Location: ../dashboard.php?error=db_error");
}

$stmt->close();
$mysqli->close();
exit;
?>