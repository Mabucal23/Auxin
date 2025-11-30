<?php
// admin/actions/add_equipment.php

session_start(); 
include_once("../../config/db.php");
include_once("../../functions/equipment.php");

// Force errors to display (helpful for debugging)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// We only run this code if the form was submitted using POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Get data from the form
    $name = trim($_POST['name']);
    $location = trim($_POST['location']);
    $status = $_POST['status'];
    $condition_status = $_POST['condition_status'];
    $description = trim($_POST['description']); // Added description

    // 2. Simple validation (description can be empty)
    if (!empty($name) && !empty($location) && !empty($status) && !empty($condition_status)) {
        
        // 3. Call our function to add the equipment
        if (addEquipment($mysqli, $name, $location, $status, $condition_status, $description)) {
            // Success! Redirect back to the equipment tab
            header("Location: ../admin_dashboard.php#equipment");
            exit;
        } else {
            // Handle database error
            echo "Error: Could not add equipment. A database error occurred.";
        }

    } else {
        // Handle validation error
        echo "Error: Name, Location, Status, and Condition are required.";
    }

} else {
    // If someone tries to access this file directly, redirect them
    header("Location: ../index.php");
    exit;
}
?>