<?php
// functions/maintenance.php
include_once(__DIR__ . '/../config/db.php');

function getMaintenance($mysqli) {
    
    // This query now only gets info from 'tickets' and 'users'
    // The JOIN to 'equipment' has been removed.
    $query = "SELECT 
                m.id, 
                u.username AS user_name, 
                m.subject AS issue,
                m.status, 
                m.created_at 
              
              FROM tickets m  -- This is correct

              JOIN users u ON m.user_id = u.id 
              
              ORDER BY 
                CASE 
                  WHEN m.status = 'Pending' THEN 1
                  WHEN m.status = 'Ongoing' THEN 2
                  WHEN m.status = 'Finished' THEN 3
                END ASC, 
                m.id DESC";
              
    $result = $mysqli->query($query); 
    
    if (!$result) {
        error_log("Maintenance Query failed: (" . $mysqli->errno . ") " . $mysqli->error);
        return [];
    }
    return $result->fetch_all(MYSQLI_ASSOC);
}
?>