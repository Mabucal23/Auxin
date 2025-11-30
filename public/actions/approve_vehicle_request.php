<?php
// Start the session to check for admin/logged-in status
session_start();

// ---------------------------------
// 1. INCLUDE DATABASE CONNECTION
// ---------------------------------
include_once("../../config/db.php");

// ---------------------------------
// 2. SECURITY CHECK (MODIFIED)
// ---------------------------------
if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    echo "You must be logged in to perform this action.";
    exit;
}

// ---------------------------------
// 3. INPUT VALIDATION
// ---------------------------------
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: ../dashboard.php?error=invalidmethod");
    exit;
}

if (!isset($_POST['request_id']) || !isset($_POST['vehicle_id']) || !isset($_POST['driver_id'])) {
    header("Location: ../dashboard.php?error=missingfields");
    exit;
}

$request_id = $_POST['request_id'];
$vehicle_id = $_POST['vehicle_id'];
$driver_id = $_POST['driver_id'];

if (empty($request_id) || empty($vehicle_id) || empty($driver_id)) {
     header("Location: ../dashboard.php?error=emptyfields");
    exit;
}

// ---------------------------------
// 4. DATABASE UPDATE
// ---------------------------------

// --- FIXED: Added 'is_read = 0' for notifications ---
$sql = "UPDATE vehicle_reservations 
        SET 
            status = 'Approved', 
            vehicle_id = ?, 
            driver_id = ?,
            is_read = 0 
        WHERE 
            id = ?";

// --- FIXED: Switched from $pdo to $mysqli (from your code) ---
// --- and added proper MySQLi error checking (no try/catch) ---
$stmt = $mysqli->prepare($sql);

if (!$stmt) {
    // SQL preparation failed
    error_log("MySQLi prepare failed: " . $mysqli->error);
    header("Location: ../dashboard.php?error=db_error");
    exit;
}

// --- FIXED: This is the correct MySQLi way to bind and execute ---
// "i" = integer, so "iii" for three integer variables
$stmt->bind_param("iii", $vehicle_id, $driver_id, $request_id);

if ($stmt->execute()) {
    // Success
    header("Location: ../dashboard.php?success=approved");
} else {
    // Execute failed
    error_log("MySQLi execute failed: " . $stmt->error);
    header("Location: ../dashboard.php?error=db_error");
}

$stmt->close();
$mysqli->close();
exit;
?>