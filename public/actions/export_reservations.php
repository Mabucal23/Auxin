<?php
// actions/export_reservations.php
include_once("../../config/db.php");
include_once("../../functions/reservations.php");

$filename = "reservations_export_" . date('Y-m-d') . ".csv";
$reservations = getReservations($mysqli);

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Write header row (must match the keys from getReservations)
fputcsv($output, ['ID', 'User', 'Equipment', 'Date Needed', 'Purpose', 'Status']);

// Write data rows
foreach ($reservations as $row) {
    // Manually order the data to match the header
    $csvRow = [
        $row['id'],
        $row['user_name'],
        $row['equipment_name'],
        $row['date_needed'],
        $row['purpose'],
        $row['status']
    ];
    fputcsv($output, $csvRow);
}

fclose($output);
exit;
?>