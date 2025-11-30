<?php
include_once("../../config/db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $plate_number = $_POST['plate_number'];
    $status = $_POST['status'];

    $sql = "INSERT INTO vehicles (name, plate_number, status) VALUES (?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("sss", $name, $plate_number, $status);
    
    if ($stmt->execute()) {
        header("Location: ../admin_dashboard.php#vehicles");
    } else {
        die("Error: " . $stmt->error);
    }
    $stmt->close();
    $mysqli->close();
}
?>