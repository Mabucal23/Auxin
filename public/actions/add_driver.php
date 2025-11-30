<?php
include_once("../../config/db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $license_number = $_POST['license_number'];
    $availability = $_POST['availability'];

    $sql = "INSERT INTO drivers (name, license_number, availability) VALUES (?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("sss", $name, $license_number, $availability);
    
    if ($stmt->execute()) {
        header("Location: ../admin_dashboard.php#drivers");
    } else {
        die("Error: " . $stmt->error);
    }
    $stmt->close();
    $mysqli->close();
}
?>