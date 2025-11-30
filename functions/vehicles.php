<?php
/**
 * Fetches all active vehicles from the database.
 */
function getVehicles($mysqli) {
    $query = "SELECT id, name, plate_number, status 
              FROM vehicles 
              WHERE is_active = 1
              ORDER BY name ASC";
    
    $result = $mysqli->query($query);
    if (!$result) {
        error_log("GetVehicles Query failed: (" . $mysqli->errno . ") " . $mysqli->error);
        return [];
    }
    
    return $result->fetch_all(MYSQLI_ASSOC);
}
?>