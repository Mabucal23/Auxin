<?php
// functions/reservations.php
include_once(__DIR__ . '/../config/db.php');

/**
 * Gets all reservations for the admin dashboard.
 * Joins with equipment and users tables to get names.
 */
function getReservations($mysqli) {
    $query = "SELECT 
                r.id, 
                r.date_needed, 
                r.purpose, 
                r.status, 
                r.department,  -- <-- ADD THIS LINE
                u.username as user_name, 
                e.name as equipment_name 
            FROM 
                reservations r 
            JOIN 
                users u ON r.user_id = u.id 
            JOIN 
                equipment e ON r.equipment_id = e.id 
            ORDER BY 
                r.id DESC"; 
    
    $result = $mysqli->query($query);
    if (!$result) {
        error_log("GetReservations Query failed: (" . $mysqli->errno . ") " . $mysqli->error);
        return [];
    }
    return $result->fetch_all(MYSQLI_ASSOC);
}