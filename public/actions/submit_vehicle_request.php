<?php
session_start();
require_once(__DIR__ . '/../../config/db.php'); 
require_once(__DIR__ . '/../../functions/auth.php'); 

if (!isset($_SESSION['user_id'])) {
    die("Error: You must be logged in."); 
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Get data
    $user_id = $_SESSION['user_id'];
    $date_needed = $_POST['date_needed'];
    $date_return = $_POST['date_return'];
    $destination = $_POST['destination'];
    $passengers_count = $_POST['passengers_count'];
    $passenger_names = $_POST['passenger_names'];
    $preferred_driver_name = $_POST['preferred_driver'];
    $purpose = $_POST['purpose'];

    // Combine purpose with preferred driver note if selected
    if(!empty($preferred_driver_name)) {
        $purpose_full = $purpose . " [Preferred: " . $preferred_driver_name . "]";
    } else {
        $purpose_full = $purpose;
    }

    // 2. Validate Dates
    if (strtotime($date_return) <= strtotime($date_needed)) {
        $error = "Return date must be after departure date.";
        header("Location: ../request_vehicle.php?error=" . urlencode($error));
        exit;
    }

    // 3. CHECK AVAILABILITY (The New Feature)
    if (!empty($preferred_driver_name)) {
        // First, get the Driver's ID from their Username
        $driver_stmt = $mysqli->prepare("SELECT id FROM users WHERE username = ? AND role = 'Driver'");
        $driver_stmt->bind_param("s", $preferred_driver_name);
        $driver_stmt->execute();
        $res = $driver_stmt->get_result();
        
        if ($res->num_rows > 0) {
            $driver_row = $res->fetch_assoc();
            $driver_id = $driver_row['id'];
            $driver_stmt->close();

            // Check for overlapping "Approved" trips for this driver
            // Logic: (RequestStart < ExistingEnd) AND (RequestEnd > ExistingStart)
            $check_sql = "SELECT id FROM vehicle_reservations 
                          WHERE assigned_driver_id = ? 
                          AND status = 'Approved' 
                          AND (date_needed < ? AND date_return > ?)";
            
            $check_stmt = $mysqli->prepare($check_sql);
            $check_stmt->bind_param("iss", $driver_id, $date_return, $date_needed);
            $check_stmt->execute();
            $check_stmt->store_result();

            if ($check_stmt->num_rows > 0) {
                // DRIVER IS BUSY!
                $error = "Driver '$preferred_driver_name' is already assigned to another trip during this time. Please choose another driver or select 'Any Available'.";
                header("Location: ../request_vehicle.php?error=" . urlencode($error) . "&driver=" . urlencode($preferred_driver_name));
                exit; // STOP HERE
            }
            $check_stmt->close();
        } else {
             // Driver name not found (unlikely if using dropdown, but good for security)
             $driver_stmt->close();
        }
    }

    // 4. Insert Request (If we passed the check)
    $sql = "INSERT INTO vehicle_reservations 
            (user_id, destination, purpose, date_needed, date_return, passengers_count, passenger_names) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param("issssis", $user_id, $destination, $purpose_full, $date_needed, $date_return, $passengers_count, $passenger_names);
        
        if ($stmt->execute()) {
            header("Location: ../vehicle_status.php");
            exit;
        } else {
            die("Error submitting request: " . $stmt->error);
        }
        $stmt->close();
    } else {
        die("System error: " . $mysqli->error);
    }
    
    $mysqli->close();

} else {
    header("Location: ../request_vehicle.php");
    exit;
}
?>