<?php
session_start();
// Important: Only allow Admins
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    exit;
}

require_once(__DIR__ . '/../../config/db.php');

// Determine which type of request to mark based on query parameter
$type = $_GET['type'] ?? null;

if ($type === 'reservations') {
    $sql = "UPDATE reservations SET is_read = 1 WHERE status = 'Pending' AND is_read = 0";
} elseif ($type === 'vehicle_requests') {
    $sql = "UPDATE vehicle_reservations SET is_read = 1 WHERE status = 'Pending' AND is_read = 0";
} else {
    http_response_code(400); // Bad request
    exit;
}

// Execute the update
$stmt = $mysqli->prepare($sql);
if ($stmt) {
    $stmt->execute();
    $stmt->close();
    // No need to output anything on success
    http_response_code(200); // OK
} else {
    http_response_code(500); // Internal Server Error
}

$mysqli->close();
exit;
?>