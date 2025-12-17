<?php
// Set correct timezone to ensure 'TODAY' matches your local time
date_default_timezone_set('Asia/Manila'); 

function updateExpiredReservations($mysqli) {
    $current_date = date('Y-m-d');

    // 1. Mark 'Approved' items as 'Completed' if the return date is in the past
    // Logic: If return date was yesterday (or before), the item is returned.
    $sql_complete = "UPDATE reservations 
                     SET status = 'Completed' 
                     WHERE status = 'Approved' 
                     AND date_return < ?";
                     
    $stmt1 = $mysqli->prepare($sql_complete);
    $stmt1->bind_param("s", $current_date);
    $stmt1->execute();
    $stmt1->close();

    // 2. (Optional) Mark 'Pending' items as 'Cancelled' if the start date has passed
    // If a request wasn't approved by the time the date arrived, it's invalid.
    $sql_expire = "UPDATE reservations 
                   SET status = 'Cancelled' 
                   WHERE status = 'Pending' 
                   AND date_needed < ?";
                   
    $stmt2 = $mysqli->prepare($sql_expire);
    $stmt2->bind_param("s", $current_date);
    $stmt2->execute();
    $stmt2->close();
}
?>