<?php
// actions/export_equipment.php
include_once("../../config/db.php");
include_once("../../functions/equipment.php");

$filename = "equipment_export_" . date('Y-m-d') . ".csv";
$equipment = getEquipment($mysqli);

// Set HTTP headers to force download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Open PHP output stream
$output = fopen('php://output', 'w');

// Write header row
fputcsv($output, ['ID', 'Name', 'Location', 'Status', 'Last Maintenance', 'Condition', 'Description']);

// Write data rows
foreach ($equipment as $row) {
    fputcsv($output, $row);
}

fclose($output);
exit;
?>