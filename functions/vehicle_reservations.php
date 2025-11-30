<?php
/**
 * Fetches all vehicle reservations with joined data.
 */
function getVehicleReservations($mysqli) {
    $sql = "SELECT 
                vr.id, 
                vr.destination,
                vr.purpose,
                vr.date_needed,
                vr.status,
                u.username AS user_name,
                v.name AS vehicle_name,
                d.name AS driver_name
            FROM 
                vehicle_reservations AS vr
            JOIN 
                users AS u ON vr.user_id = u.id
            LEFT JOIN 
                vehicles AS v ON vr.vehicle_id = v.id
            LEFT JOIN 
                drivers AS d ON vr.driver_id = d.id
            ORDER BY 
                vr.requested_at DESC";

    $result = $mysqli->query($sql);
    
    if (!$result) {
        error_log("GetVehicleReservations Query failed: (" . $mysqli->errno . ") " . $mysqli->error);
        return [];
    }

    return $result->fetch_all(MYSQLI_ASSOC);
}
?>