<?php
include_once("../../config/db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get data from form
    $name = $_POST['name'];
    $specialty = $_POST['specialty'];
    $availability = $_POST['availability'];

    // Basic validation
    if (empty($name) || empty($specialty) || empty($availability)) {
        die("Error: All fields are required.");
    }

    // Prepare SQL to prevent injection
    $sql = "INSERT INTO personnel (name, specialty, availability) VALUES (?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("sss", $name, $specialty, $availability);
        
        if ($stmt->execute()) {
            // Success: Redirect back to the personnel tab
            header("Location: ../admin_dashboard.php#personnel");
            exit;
        } else {
            die("Error executing statement: " . $stmt->error);
        }
        $stmt->close();
    } else {
        die("Error preparing statement: " . $mysqli->error);
    }
    
    $mysqli->close();
} else {
    // Not a POST request
    header("Location: ../admin_dashboard.php#personnel");
    exit;
}
?>