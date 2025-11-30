<?php
include_once("../config/db.php");
// functions/reports.php

// This is your existing function for the dashboard cards
function getReportSummary($mysqli) {
    $summary = [];

    // Existing counts (make sure these WHERE clauses match your needs)
    $summary['reservations'] = $mysqli->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'Pending'")->fetch_assoc()['count'] ?? 0; // Example: Pending reservations
    $summary['equipment'] = $mysqli->query("SELECT COUNT(*) as count FROM equipment WHERE is_active = 1")->fetch_assoc()['count'] ?? 0;
    $summary['maintenance'] = $mysqli->query("SELECT COUNT(*) as count FROM maintenance WHERE status != 'Finished'")->fetch_assoc()['count'] ?? 0; // Example: Non-finished tickets
    $summary['users'] = $mysqli->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1")->fetch_assoc()['count'] ?? 0;

    // --- ADD THESE TWO NEW COUNTS ---
    $summary['vehicles'] = $mysqli->query("SELECT COUNT(*) as count FROM vehicles WHERE is_active = 1")->fetch_assoc()['count'] ?? 0;
    $summary['drivers'] = $mysqli->query("SELECT COUNT(*) as count FROM drivers WHERE is_active = 1")->fetch_assoc()['count'] ?? 0;
    // --- END OF NEW COUNTS ---

    return $summary;
}

// --- ADD THE NEW FUNCTIONS BELOW ---

/**
 * Gets the count of equipment grouped by its status.
 */
function getEquipmentStatusReport($mysqli, $filter = 'all') {
    // 1. Start with the base query
    $sql = "SELECT status, COUNT(*) as count FROM equipment WHERE is_active = 1";
    $params = [];
    $types = '';

    // 2. Add filtering condition only if 'all' is NOT selected, and the status is relevant for equipment
    if ($filter !== 'all' && in_array($filter, ['Available', 'In Use', 'Under Maintenance'])) {
        $sql .= " AND status = ?";
        $params[] = $filter;
        $types .= 's';
    }
    
    // 3. Complete the query and execute
    $sql .= " GROUP BY status";
    
    $stmt = $mysqli->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC) ?? [];
}

/**
 * Gets the count of reservations grouped by status.
 */
function getReservationStatusReport($mysqli) {
    $query = "SELECT status, COUNT(*) as count FROM reservations GROUP BY status";
    $result = $mysqli->query($query);
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

/**
 * Gets the count of maintenance tickets grouped by status.
 */
function getTicketStatusReport($mysqli) {
    $query = "SELECT status, COUNT(*) as count FROM tickets GROUP BY status";
    $result = $mysqli->query($query);
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}


?>