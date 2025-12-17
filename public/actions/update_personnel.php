<?php
session_start();
require_once(__DIR__ . '/../../config/db.php');
require_once(__DIR__ . '/../../functions/auth.php');
checkAuth();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Get ID (Crucial for update)
    $id = $_POST['id'];
    
    // 2. Get Data
    $employee_id = $_POST['employee_id'];
    $name = $_POST['name'];
    $sector = $_POST['sector'];
    $specialty = $_POST['specialty'];
    $employment_status = $_POST['employment_status'];
    $contact_number = $_POST['contact_number'];
    $address = $_POST['address'];
    $availability = $_POST['availability'];

    // 3. Update Query
    $sql = "UPDATE personnel SET 
            employee_id = ?, 
            name = ?, 
            sector = ?, 
            specialty = ?, 
            employment_status = ?, 
            contact_number = ?, 
            address = ?, 
            availability = ? 
            WHERE id = ?";

    if ($stmt = $mysqli->prepare($sql)) {
        // Bind parameters: 8 strings (s) and 1 integer (i) for ID
        $stmt->bind_param("ssssssssi", 
            $employee_id, $name, $sector, $specialty, 
            $employment_status, $contact_number, $address, $availability, 
            $id
        );

        if ($stmt->execute()) {
            header("Location: ../admin_dashboard.php?success=Updated#personnel");
        } else {
            error_log("Update Error: " . $stmt->error);
            header("Location: ../admin_dashboard.php?error=UpdateFailed#personnel");
        }
        $stmt->close();
    } else {
        header("Location: ../admin_dashboard.php?error=SystemError#personnel");
    }
    
    $mysqli->close();

} else {
    header("Location: ../admin_dashboard.php#personnel");
}
?>