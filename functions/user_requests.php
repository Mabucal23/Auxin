<?php
/**
 * Fetches all vehicle reservations FOR A SPECIFIC USER.
 * This is secure as it's filtered by the session user_id.
 */
function getMyVehicleRequests($mysqli, $user_id) {
    
    // The query is the same as the admin's, but with a "WHERE vr.user_id = ?" clause
    $sql = "SELECT 
                vr.id, 
                vr.destination,
                vr.purpose,
                vr.date_needed,
                vr.status,
                v.name AS vehicle_name,
                v.plate_number,
                d.name AS driver_name
            FROM 
                vehicle_reservations AS vr
            LEFT JOIN 
                vehicles AS v ON vr.vehicle_id = v.id
            LEFT JOIN 
                drivers AS d ON vr.driver_id = d.id
            WHERE 
                vr.user_id = ?
            ORDER BY 
                vr.requested_at DESC";

    $stmt = $mysqli->prepare($sql);
    
    if (!$stmt) {
        error_log("getMyVehicleRequests Prepare failed: (" . $mysqli->errno . ") " . $mysqli->error);
        return [];
    }

    // Bind the user_id
    $stmt->bind_param("i", $user_id);
    
    if (!$stmt->execute()) {
        error_log("getMyVehicleRequests Execute failed: " . $stmt->error);
        return [];
    }

    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}
?>