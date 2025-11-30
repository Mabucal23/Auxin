<?php
// Set content type to JSON
header('Content-Type: application/json');

// --- Initialization & Security ---
// Adjust paths based on your file structure
require_once(__DIR__ . "/../config/db.php");
require_once(__DIR__ . "/../functions/reports.php"); 

// Minimal security check for AJAX endpoint
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Optionally check user role again here if needed, but for now, we assume this file is safe.
if (!isset($mysqli)) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection missing.']);
    exit();
}

// --- 1. Get the filter parameter ---
// The filter status is passed via the URL query string (e.g., ?status=Approved)
$statusFilter = $_GET['status'] ?? 'all';

// --- 2. Fetch Filtered Data ---
// NOTE: We MUST assume the functions below now accept the $statusFilter parameter 
// and incorporate it into their SQL query WHERE clauses.
try {
    $equipmentData = getEquipmentStatusReport($mysqli, $statusFilter);
    $reservationData = getReservationStatusReport($mysqli, $statusFilter);
    $ticketData = getTicketStatusReport($mysqli, $statusFilter);
    
    // 3. Combine and Output the JSON
    $response = [
        'equipmentData' => $equipmentData,
        'reservationData' => $reservationData,
        'ticketData' => $ticketData,
    ];

    echo json_encode($response);
    
} catch (Exception $e) {
    // Return a structured error response
    http_response_code(500);
    echo json_encode(['error' => 'Server error fetching report data: ' . $e->getMessage()]);
}

?>