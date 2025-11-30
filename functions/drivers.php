<?php
/**
 * Fetches all active drivers from the database.
 */
function getDrivers($mysqli) {
    $query = "SELECT id, name, license_number, availability 
              FROM drivers 
              WHERE is_active = 1
              ORDER BY name ASC";
    
    $result = $mysqli->query($query);
    if (!$result) {
        error_log("GetDrivers Query failed: (" . $mysqli->errno . ") " . $mysqli->error);
        return [];
    }
    
    return $result->fetch_all(MYSQLI_ASSOC);
}
?>