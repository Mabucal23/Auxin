<?php
/**
 * Fetches all active personnel from the database.
 */
function getPersonnel($mysqli) {
    // Select all active personnel, order by name
    $query = "SELECT id, name, specialty, availability 
              FROM personnel 
              WHERE is_active = 1
              ORDER BY name ASC";
    
    $result = $mysqli->query($query);
    if (!$result) {
        error_log("GetPersonnel Query failed: (" . $mysqli->errno . ") " . $mysqli->error);
        return [];
    }
    
    return $result->fetch_all(MYSQLI_ASSOC);
}
?>