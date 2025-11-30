<?php
session_start();
// Important: Only allow Admins to access this check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403); // Forbidden
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once(__DIR__ . '/../../config/db.php');

$response = [
    'new_reservations' => 0,
    'new_vehicle_requests' => 0
];

// Count unread facility reservations
$res_query = "SELECT COUNT(*) as count FROM reservations WHERE status = 'Pending' AND is_read = 0";
$res_result = $mysqli->query($res_query);
if ($res_result) {
    $response['new_reservations'] = (int)$res_result->fetch_assoc()['count'];
}

// Count unread vehicle requests
$veh_query = "SELECT COUNT(*) as count FROM vehicle_reservations WHERE status = 'Pending' AND is_read = 0";
$veh_result = $mysqli->query($veh_query);
if ($veh_result) {
    $response['new_vehicle_requests'] = (int)$veh_result->fetch_assoc()['count'];
}

$mysqli->close();

// Set content type to JSON and output the response
header('Content-Type: application/json');
echo json_encode($response);
exit;
?>