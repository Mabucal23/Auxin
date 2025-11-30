<?php
include_once(__DIR__ . '/../config/db.php');

// Force errors to display (helpful for debugging)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/**
 * Gets all equipment from the database.
 */
function getEquipment($mysqli) {
    // Select all columns from your table to be safe
    // --- MODIFIED: Added "WHERE is_active = 1" to hide deleted facilities ---
    $query = "SELECT id, name, location, status, last_maintenance, condition_status, description 
              FROM equipment 
              WHERE is_active = 1
              ORDER BY id DESC";
    
    $result = $mysqli->query($query);
    if (!$result) {
        // Log error if query fails
        error_log("GetEquipment Query failed: (" . $mysqli->errno . ") " . $mysqli->error);
        return [];
    }
    
    return $result->fetch_all(MYSQLI_ASSOC);
}


/**
 * Adds a new piece of equipment to the database.
 *
 * @param mysqli $mysqli The database connection object.
 * @param string $name The name of the equipment.
 * @param string $location The location of the equipment.
 * @param string $status The current status (e.g., 'Available').
 * @param string $condition The current condition (e.g., 'Good').
 * @param string $description A description of the equipment.
 * @return bool True on success, false on failure.
 */
function addEquipment($mysqli, $name, $location, $status, $condition, $description) {
    
    // Prepare an SQL statement to prevent SQL injection
    // This query matches your database structure
    $stmt = $mysqli->prepare(
        "INSERT INTO equipment (name, location, status, condition_status, description) 
         VALUES (?, ?, ?, ?, ?)"
    );
    
    if (!$stmt) {
        // Handle prepare error
        error_log("Prepare failed: (" . $mysqli->errno . ") " . $mysqli->error);
        return false;
    }

    // Bind the 5 variables to the statement ("sssss" = 5 strings)
    $stmt->bind_param("sssss", $name, $location, $status, $condition, $description);

    // Execute the statement
    if ($stmt->execute()) {
        $stmt->close();
        return true; // Success!
    } else {
        // Handle execute error
        error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        $stmt->close();
        return false; // Failed
    }
}
?>