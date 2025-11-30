<?php
// actions/export_tickets.php
include_once("../../config/db.php");
include_once("../../functions/maintenance.php"); // We use getMaintenance() from here

$filename = "tickets_export_" . date('Y-m-d') . ".csv";
$tickets = getMaintenance($mysqli); // This function gets data from 'tickets' table

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Write header row (must match the keys from getMaintenance)
fputcsv($output, ['ID', 'Submitted By', 'Issue', 'Status', 'Date']);

foreach ($tickets as $row) {
    // Manually order the data to match the header
    $csvRow = [
        $row['id'],
        $row['user_name'],
        $row['issue'],
        $row['status'],
        $row['created_at']
    ];
    fputcsv($output, $csvRow);
}

fclose($output);
exit;
?>