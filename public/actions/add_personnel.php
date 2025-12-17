<?php
session_start();
// This assumes your structure is public/actions/add_personnel.php
require_once(__DIR__ . '/../../config/db.php');
require_once(__DIR__ . '/../../functions/auth.php');
checkAuth();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Get data from form
    $employee_id = $_POST['employee_id'];
    $name = $_POST['name'];
    $sector = $_POST['sector']; 
    $specialty = $_POST['specialty'];
    $employment_status = $_POST['employment_status'];
    $contact_number = $_POST['contact_number'];
    $address = $_POST['address'];
    $availability = $_POST['availability'];

    // 2. Validate
    if (empty($name) || empty($specialty) || empty($employee_id)) {
        // Redirect back with error if fields are missing
        header("Location: ../admin_dashboard.php?error=MissingFields#personnel");
        exit();
    }

    // 3. Prepare Insert SQL
    $sql = "INSERT INTO personnel 
            (employee_id, name, sector, specialty, employment_status, contact_number, address, availability) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    if ($stmt = $mysqli->prepare($sql)) {
        // Bind 8 string parameters
        $stmt->bind_param("ssssssss", 
            $employee_id, 
            $name, 
            $sector, 
            $specialty, 
            $employment_status, 
            $contact_number, 
            $address, 
            $availability
        );

        if ($stmt->execute()) {
            // Success! Redirect back to dashboard
            header("Location: ../admin_dashboard.php?success=PersonnelAdded#personnel");
        } else {
            // Error (like duplicate ID)
            error_log("DB Error: " . $stmt->error);
            header("Location: ../admin_dashboard.php?error=DatabaseError#personnel");
        }
        $stmt->close();
    } else {
        header("Location: ../admin_dashboard.php?error=SystemError#personnel");
    }
    
    $mysqli->close();

} else {
    // If someone tries to open this file directly without submitting the form
    header("Location: ../admin_dashboard.php#personnel");
    exit();
}
?>