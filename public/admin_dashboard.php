<?php
// --- 1. SESSION & SECURITY (ALWAYS FIRST) ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include Auth functions
include_once(__DIR__ . "/../functions/auth.php");
require_once(__DIR__ . '/../functions/auto_update.php');

updateExpiredReservations($mysqli);

// Check if user is logged in
checkAuth();

// Check if user is 'Admin'
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    // Redirect non-admins to the regular user dashboard
    header("Location: dashboard.php");
    exit();
}

// --- 2. DATABASE CONNECTION ---
// This file creates the $mysqli variable. It must be included BEFORE using $mysqli.
include_once(__DIR__ . "/../config/db.php");


// --- 3. NOTIFICATION LOGIC ---
// Now that we have $mysqli, we can run the query safely.
$user_id = $_SESSION['user_id'];
$unread_count = 0; // Default value

$sql_count = "
    SELECT 
    (SELECT COUNT(*) FROM reservations WHERE user_id = ? AND is_read = 0) + 
    (SELECT COUNT(*) FROM maintenance_tickets WHERE user_id = ? AND is_read = 0) + 
    (SELECT COUNT(*) FROM vehicle_reservations WHERE user_id = ? AND is_read = 0) 
    as total_unread
";

if ($stmt = $mysqli->prepare($sql_count)) {
    $stmt->bind_param("iii", $user_id, $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $unread_count = $row['total_unread'];
    }
    $stmt->close();
}

// --- 4. FUNCTION FILES ---
include_once(__DIR__ . "/../functions/reservations.php");
include_once(__DIR__ . "/../functions/equipment.php");
include_once(__DIR__ . "/../functions/maintenance.php");
include_once(__DIR__ . "/../functions/users.php");
include_once(__DIR__ . "/../functions/reports.php");
include_once(__DIR__ . "/../functions/personnel.php");
include_once(__DIR__ . "/../functions/vehicles.php");
include_once(__DIR__ . "/../functions/drivers.php");
include_once(__DIR__ . "/../functions/vehicle_reservations.php");


// --- 5. DATA FETCHING FOR TABLES & STATS ---
$reservations = getReservations($mysqli);
$equipment = getEquipment($mysqli);
$maintenance = getMaintenance($mysqli);
$users = getUsers($mysqli);
$personnel = getPersonnel($mysqli);
$vehicles = getVehicles($mysqli);
$drivers = getDrivers($mysqli);
$vehicle_reservations = getVehicleReservations($mysqli);

// Get data for the dashboard summary cards
$report = getReportSummary($mysqli);


// --- 6. DATA FETCHING FOR CHARTS (REPORTS TAB) ---
$equipmentStatusData = getEquipmentStatusReport($mysqli);
$reservationStatusData = getReservationStatusReport($mysqli);
$ticketStatusData = getTicketStatusReport($mysqli);

// Encode the data as JSON for JavaScript to use
$jsonEquipmentData = json_encode($equipmentStatusData);
$jsonReservationData = json_encode($reservationStatusData);
$jsonTicketData = json_encode($ticketStatusData);

// Example query for your Admin Dashboard file
$sql = "SELECT vr.*, 
        u.username AS user_name, 
        v.name AS vehicle_name, 
        d.username AS driver_name 
        FROM vehicle_reservations vr
        JOIN users u ON vr.user_id = u.id
        LEFT JOIN vehicles v ON vr.assigned_vehicle_id = v.id
        LEFT JOIN users d ON vr.assigned_driver_id = d.id
        ORDER BY vr.date_needed DESC";

// Top of admin_dashboard.php
$personnel = $mysqli->query("SELECT * FROM personnel ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
$reservations = $mysqli->query("
    SELECT r.*, u.username AS user_name, e.name AS equipment_name 
    FROM reservations r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN equipment e ON r.equipment_id = e.id
    ORDER BY r.id DESC
")->fetch_all(MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>AUXIN Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* FACILITY CALENDAR STYLES */
        .calendar-wrapper {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .calendar-header {
            text-align: center;
            color: #14ffec;
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 8px;
        }

        .cal-cell {
            background: rgba(255, 255, 255, 0.03);
            min-height: 100px;
            padding: 5px;
            border-radius: 8px;
            border: 1px solid transparent;
        }

        .status-Completed {
            background: rgba(0, 123, 255, 0.2);
            color: #007bff;
            border: 1px solid #007bff;
        }

        .cal-cell:hover {
            background: rgba(255, 255, 255, 0.08);
        }

        .cal-cell-header {
            text-align: center;
            color: #b2dfdb;
            font-size: 0.8rem;
            padding-bottom: 10px;
            text-transform: uppercase;
        }

        .day-number {
            font-weight: bold;
            color: #fff;
            display: block;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        /* Event Bars */
        .cal-event-bar {
            display: block;
            font-size: 0.7rem;
            padding: 3px 6px;
            margin-bottom: 2px;
            border-radius: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            cursor: help;
            position: relative;
        }

        .status-Approved {
            background: rgba(20, 255, 236, 0.2);
            color: #14ffec;
            border: 1px solid rgba(20, 255, 236, 0.3);
        }

        .status-Pending {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        /* Tooltip */
        .cal-event-bar:hover::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: #0a192f;
            border: 1px solid #14ffec;
            color: #fff;
            padding: 8px;
            border-radius: 5px;
            font-size: 0.75rem;
            width: 150px;
            white-space: normal;
            z-index: 100;
        }

        /* --- CALENDAR STYLES --- */
        .calendar-wrapper {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .calendar-header {
            text-align: center;
            color: #14ffec;
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            /* 7 Days */
            gap: 8px;
        }

        .cal-cell {
            background: rgba(255, 255, 255, 0.03);
            min-height: 100px;
            padding: 8px;
            border-radius: 8px;
            position: relative;
            border: 1px solid transparent;
            transition: 0.2s;
        }

        .cal-cell:hover {
            background: rgba(255, 255, 255, 0.08);
        }

        .cal-cell-header {
            text-align: center;
            font-weight: 600;
            color: #b2dfdb;
            padding-bottom: 10px;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 1px;
        }

        .day-number {
            font-weight: bold;
            color: #fff;
            margin-bottom: 5px;
            display: block;
        }

        .cal-event-dot {
            display: block;
            font-size: 0.7rem;
            padding: 3px 6px;
            margin-bottom: 3px;
            border-radius: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            cursor: help;
        }

        /* Color coding for status */
        .event-Approved {
            background: rgba(20, 255, 236, 0.2);
            color: #14ffec;
            border: 1px solid rgba(20, 255, 236, 0.3);
        }

        .event-Pending {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        .event-Rejected {
            background: rgba(220, 53, 69, 0.2);
            color: #dc3545;
            text-decoration: line-through;
            opacity: 0.7;
        }

        .event-Completed {
            background: rgba(0, 123, 255, 0.2);
            color: #007bff;
        }

        /* Tooltip on Hover */
        .cal-cell .tooltip {
            display: none;
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: #0a192f;
            border: 1px solid #14ffec;
            padding: 10px;
            z-index: 20;
            width: 220px;
            border-radius: 8px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.6);
            pointer-events: none;
            text-align: left;
        }

        .cal-cell:hover .tooltip {
            display: block;
        }

        .tooltip-item {
            margin-bottom: 5px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding-bottom: 3px;
        }

        .tooltip-item:last-child {
            border: none;
        }

        /* General Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            display: flex;
            min-height: 100vh;
            background: linear-gradient(135deg, #141E30, #243B55);
            color: #fff;
            overflow-x: hidden;
        }

        .container {
            display: flex;
            width: 100%;
        }

        /* Sidebar */
        .sidebar {
            width: 240px;
            background: rgba(255, 255, 255, 0.05);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            padding: 30px 15px;
            transition: transform 0.3s ease;
            flex-shrink: 0;
        }

        .sidebar .logo h1 {
            color: #00bcd4;
            font-size: 1.6rem;
            text-align: center;
            margin-bottom: 30px;
            letter-spacing: 2px;
        }

        .nav-menu {
            list-style: none;
            padding: 0;
        }

        .nav-menu li {
            margin: 15px 0;
        }

        .nav-link {
            color: #bbb;
            text-decoration: none;
            display: block;
            padding: 12px 15px;
            border-radius: 8px;
            transition: 0.3s;
            position: relative;
        }

        .nav-link:hover,
        .nav-link.active {
            background: #00bcd4;
            color: #fff;
        }

        .menu-toggle {
            display: none;
            background: none;
            border: none;
            color: #00bcd4;
            font-size: 1.8rem;
            cursor: pointer;
            padding: 10px;
            z-index: 1100;
            margin-right: 10px;
        }

        /* Main Content Area */
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .header {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(8px);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-left {
            display: flex;
            align-items: center;
        }

        .header h2 {
            color: #00bcd4;
            font-weight: 600;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .avatar {
            background: #00bcd4;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            color: #fff;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .logout-btn {
            text-decoration: none;
            background: #00bcd4;
            color: #fff;
            padding: 8px 16px;
            border-radius: 25px;
            margin-left: 15px;
            font-weight: 500;
            transition: background 0.3s ease, transform 0.2s ease;
            white-space: nowrap;
        }

        .logout-btn:hover {
            background: #0288a7;
            transform: translateY(-2px);
        }

        /* Content Sections */
        .content {
            flex: 1;
            padding: 30px 40px;
            overflow-y: auto;
        }

        .section {
            display: none;
        }

        .section.active {
            display: block;
            animation: fadeIn 0.3s ease-in-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Dashboard Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 20px;
            border-radius: 14px;
            text-align: center;
            transition: 0.3s;
            cursor: pointer;
        }

        .stat-card:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-4px);
        }

        .stat-card h4 {
            color: #00bcd4;
            font-weight: 600;
            font-size: 0.95rem;
        }

        .stat-card p {
            font-size: 1.4rem;
            margin-top: 8px;
        }

        /* Tables */
        .table-container {
            margin-top: 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
            overflow-x: auto;
        }

        .table-header {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px 20px;
            font-size: 1.1rem;
            color: #00bcd4;
            font-weight: 600;
            white-space: nowrap;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            color: #fff;
            min-width: 600px;
        }

        th,
        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            white-space: nowrap;
        }

        th {
            color: #00bcd4;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.05);
        }

        tr:hover td {
            background: rgba(255, 255, 255, 0.08);
        }

        td .action-btn {
            margin-bottom: 5px;
            margin-right: 5px;
        }

        td .action-btn:last-child {
            margin-right: 0;
            margin-bottom: 0;
        }

        /* Forms */
        .form-container {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 25px;
            border-radius: 14px;
            margin-bottom: 30px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .form-header {
            font-size: 1.2rem;
            color: #00bcd4;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .form-header .close-btn {
            float: right;
            color: #aaa;
            font-size: 1.5rem;
            font-weight: bold;
            text-decoration: none;
            transition: color 0.2s;
        }

        .form-header .close-btn:hover {
            color: #fff;
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #bbb;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
        }

        .form-group input::placeholder {
            color: #999;
        }

        .form-group select option {
            background: #243B55;
            color: #fff;
        }

        .add-btn-container {
            margin-bottom: 20px;
        }

        .submit-btn {
            text-decoration: none;
            background: #00bcd4;
            color: #fff;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 500;
            transition: background 0.3s ease, transform 0.2s ease;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            display: inline-block;
            margin-top: 10px;
        }

        .submit-btn:hover {
            background: #0288a7;
            transform: translateY(-2px);
        }

        /* Action Buttons (Approve, Reject, Ongoing, Finish) */
        .action-btn {
            text-decoration: none;
            color: #fff;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            margin: 2px;
            transition: 0.2s ease;
            cursor: pointer;
            border: none;
            display: inline-block;
        }

        .action-btn.approve {
            background: #28a745;
        }

        .action-btn.approve:hover {
            background: #218838;
        }

        .action-btn.reject {
            background: #dc3545;
        }

        .action-btn.reject:hover {
            background: #c82333;
        }

        .action-btn.ongoing {
            background: #ffc107;
        }

        .action-btn.ongoing:hover {
            background: #e0a800;
        }

        .action-btn.finish {
            background: #28a745;
        }

        .action-btn.finish:hover {
            background: #218838;
        }


        /* Status Badges */
        .status-badge {
            padding: 4px 10px;
            border-radius: 10px;
            font-weight: 500;
            font-size: 0.85rem;
            white-space: nowrap;
        }

        .status-Pending,
        .status-Ongoing {
            background: rgba(255, 193, 7, 0.3);
            color: #ffc107;
        }

        .status-Approved,
        .status-Finished {
            background: rgba(40, 167, 69, 0.3);
            color: #28a745;
        }

        .status-Rejected {
            background: rgba(220, 53, 69, 0.3);
            color: #dc3545;
        }

        .status-Completed {
            background: rgba(0, 123, 255, 0.3);
            color: #007bff;
        }

        /* --- 🎨 NEW CSS FOR FEEDBACK --- */
        .status-Confirmed {
            background: rgba(20, 255, 236, 0.3);
            color: #14ffec;
        }

        .status-Awaiting {
            background: rgba(108, 117, 125, 0.3);
            color: #ccc;
        }

        /* --- END NEW CSS --- */


        /* Modals */
        .modal-overlay {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.7);
            align-items: center;
            justify-content: center;
            padding: 15px;
        }

        .modal-content {
            background: rgba(30, 40, 55, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.4);
            width: 100%;
            max-width: 450px;
            color: #fff;
            animation: fadeIn 0.3s ease-in-out;
        }

        .modal-content h3 {
            color: #00bcd4;
            font-weight: 600;
            margin-bottom: 15px;
            font-size: 1.2rem;
        }

        .modal-content p {
            color: #ccc;
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .modal-actions .modal-btn {
            text-decoration: none;
            color: #fff;
            padding: 8px 15px;
            border-radius: 25px;
            font-weight: 500;
            transition: background 0.3s ease, transform 0.2s ease;
            border: none;
            cursor: pointer;
            font-size: 0.90rem;
        }

        .modal-btn.cancel {
            background: rgba(255, 255, 255, 0.2);
        }

        .modal-btn.cancel:hover {
            background: rgba(255, 255, 255, 0.4);
            transform: translateY(-2px);
        }

        .modal-btn.reject {
            background: #dc3545;
        }

        .modal-btn.reject:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .modal-btn.approve {
            background: #28a745;
        }

        .modal-btn.approve:hover {
            background: #218838;
            transform: translateY(-2px);
        }


        /* Reports */
        .export-container {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .export-btn {
            display: inline-block;
            text-decoration: none;
            background: #00bcd4;
            color: #fff;
            padding: 10px 15px;
            border-radius: 25px;
            font-weight: 500;
            transition: background 0.3s ease, transform 0.2s ease;
            font-size: 0.9rem;
        }

        .export-btn:hover {
            background: #0288a7;
            transform: translateY(-2px);
        }

        .chart-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .chart-container {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 15px;
            border-radius: 14px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .chart-container h4 {
            color: #00bcd4;
            text-align: center;
            margin-bottom: 15px;
            font-weight: 600;
        }

        /* Notification Badge Styles */
        .notification-badge {
            display: none;
            background-color: #dc3545;
            color: #fff;
            padding: 2px 6px;
            margin-left: 8px;
            border-radius: 10px;
            font-size: 0.75em;
            font-weight: bold;
            vertical-align: middle;
            min-width: 18px;
            text-align: center;
        }

        #notification-badge-main {
            position: absolute;
            top: -5px;
            right: -8px;
        }

        /* Filter Dropdown Style */
        .filter-container {
            max-width: 100%;
            margin-bottom: 20px;
        }

        /* Flash Messages */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            border: 1px solid transparent;
            font-weight: 500;
        }

        .alert-success {
            background-color: rgba(40, 167, 69, 0.3);
            border-color: rgba(40, 167, 69, 0.5);
            color: #28a745;
        }

        .alert-error {
            background-color: rgba(220, 53, 69, 0.3);
            border-color: rgba(220, 53, 69, 0.5);
            color: #dc3545;
        }

        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1150;
        }

        .overlay.active {
            display: block;
        }


        /* Responsive Overrides */
        @media (max-width: 900px) {
            .sidebar {
                width: 200px;
            }

            .content {
                padding: 20px;
            }

            th,
            td {
                font-size: 0.9rem;
                padding: 10px 12px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .header {
                padding: 15px 20px;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .user-profile span {
                display: none;
            }

            .header h2 {
                font-size: 1.1rem;
            }

            .content {
                padding: 15px;
            }

            .modal-content {
                padding: 20px;
            }

            .modal-content h3 {
                font-size: 1.1rem;
            }

            .export-container {
                justify-content: center;
            }
        }

        @media (max-width: 600px) {
            .sidebar {
                position: fixed;
                left: 0;
                top: 0;
                height: 100%;
                transform: translateX(-100%);
                z-index: 1200;
                border-right: 1px solid rgba(255, 255, 255, 0.2);
                width: 220px;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                width: 100%;
            }

            .menu-toggle {
                display: block;
            }

            .header {
                padding: 10px 15px;
            }

            .content {
                padding: 15px;
            }

            th,
            td {
                font-size: 0.8rem;
                padding: 8px 10px;
            }

            .action-btn {
                padding: 4px 8px;
                font-size: 0.75rem;
                margin: 2px;
            }

            .modal-actions .modal-btn {
                padding: 6px 12px;
                font-size: 0.85rem;
            }

            .submit-btn {
                padding: 8px 16px;
                font-size: 0.9rem;
            }

            .export-btn {
                padding: 8px 12px;
                font-size: 0.85rem;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <aside class="sidebar">
            <div class="logo">
                <h1>AUXIN</h1>
            </div>
            <ul class="nav-menu">
                <li><a class="nav-link active" onclick="switchSection('dashboard', event)">🏠 Dashboard</a></li>
                <li><a class="nav-link" onclick="switchSection('reservations', event)">📅 Reservations</a></li>
                <li><a class="nav-link" onclick="switchSection('equipment', event)">⚙️ Facilities</a></li>
                <li><a class="nav-link" onclick="switchSection('maintenance', event)">🔧 Maintenance</a></li>
                <li><a class="nav-link" onclick="switchSection('personnel', event)">👷 Personnel</a></li>
                <li><a class="nav-link" onclick="switchSection('vehicle_requests', event)">🚌 Vehicle Requests</a></li>
                <li><a class="nav-link" onclick="switchSection('vehicles', event)">🚗 Vehicles</a></li>
                <li><a class="nav-link" onclick="switchSection('drivers', event)">👨‍✈️ Drivers</a></li>
                <li><a class="nav-link" onclick="switchSection('users', event)">👥 Users</a></li>
                <li><a class="nav-link" onclick="switchSection('reports', event)">📈 Reports</a></li>
            </ul>
        </aside>

        <div class="main-content">
            <header class="header">
                <h2 id="section-title">Dashboard</h2>
                <div class="user-profile">
                    <a href="notifications.php" style="text-decoration: none; color: inherit;" onclick="document.getElementById('notification-badge-main').style.display='none';">
                        <div id="notification-bell-container" style="position: relative; margin-right: 20px; cursor: pointer;">

                            <span style="font-size: 1.5rem;">🔔</span>

                            <?php if ($unread_count > 0): ?>
                                <span id="notification-badge-main"
                                    class="notification-badge"
                                    style="position: absolute; 
                         top: -5px; 
                         right: -8px; 
                         background-color: #ff3b59; 
                         color: white; 
                         border-radius: 50%; 
                         padding: 2px 6px; 
                         font-size: 0.75rem; 
                         font-weight: bold;
                         border: 2px solid #1a1f3c;">
                                    <?= $unread_count ?>
                                </span>
                            <?php endif; ?>

                        </div>
                    </a>
                    <div class="avatar">AD</div>
                    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <button id="openLogoutModalBtn" class="logout-btn" style="cursor: pointer;">Logout</button>
                </div>
            </header>
            <div id="logoutConfirmModal" class="modal-overlay">
                <div class="modal-content">
                    <h3>Confirm Logout</h3>
                    <p>Are you sure you want to log out of the administration dashboard?</p>
                    <div class="modal-actions">
                        <button id="cancelLogoutBtn" type="button" class="modal-btn cancel">Cancel</button>
                        <a id="confirmLogoutLink" href="login.php" class="modal-btn reject">Yes, Log Out</a>
                    </div>
                </div>
            </div>

            <div class="content">
                <section id="dashboard" class="section active">
                    <div class="stats-grid">
                        <div class="stat-card" onclick="switchSection('reservations', event)">
                            <h4>Reservations</h4>
                            <p><?= $report['reservations'] ?? 0 ?></p>
                        </div>
                        <div class="stat-card" onclick="switchSection('equipment', event)">
                            <h4>Facilities</h4>
                            <p><?= $report['equipment'] ?? 0 ?></p>
                        </div>
                        <div class="stat-card" onclick="switchSection('maintenance', event)">
                            <h4>Maintenance</h4>
                            <p><?= $report['maintenance'] ?? 0 ?></p>
                        </div>
                        <div class="stat-card" onclick="switchSection('users', event)">
                            <h4>Users</h4>
                            <p><?= $report['users'] ?? 0 ?></p>
                        </div>
                        <div class="stat-card" onclick="switchSection('vehicles', event)">
                            <h4>Vehicles</h4>
                            <p><?= $report['vehicles'] ?? 0 ?></p>
                        </div>
                        <div class="stat-card" onclick="switchSection('drivers', event)">
                            <h4>Drivers</h4>
                            <p><?= $report['drivers'] ?? 0 ?></p>
                        </div>
                    </div>
                </section>

                <section id="reservations" class="section">

                    <div class="filter-container form-group" style="max-width: 300px; margin-bottom: 20px;">
                        <label for="reservationStatusFilter" style="display:block; margin-bottom:5px; color:#b2dfdb;">Filter by Status:</label>
                        <select id="reservationStatusFilter" onchange="filterReservations()" style="width:100%; padding:10px; background:rgba(255,255,255,0.1); color:#fff; border:1px solid #444; border-radius:5px;">
                            <option value="all">Show All</option>
                            <option value="Pending">Pending</option>
                            <option value="Approved">Approved</option>
                            <option value="Rejected">Rejected</option>
                            <option value="Completed">Completed</option>
                        </select>
                    </div>

                    <?php
                    // --- CALENDAR DATA LOGIC ---
                    $c_month = date('m');
                    $c_year = date('Y');
                    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $c_month, $c_year);
                    $firstDayOfWeek = date('w', strtotime("$c_year-$c_month-01"));

                    // Fetch Reservations for Calendar
                    // We join with 'equipment' and 'users' to get names for the tooltip
                    $cal_sql = "SELECT r.*, e.name as equip_name, u.username 
                FROM reservations r
                JOIN equipment e ON r.equipment_id = e.id
                JOIN users u ON r.user_id = u.id
                WHERE r.status IN ('Approved', 'Pending') 
                AND (MONTH(r.date_needed) = ? OR MONTH(r.date_return) = ?) 
                AND YEAR(r.date_needed) = ?";

                    $cal_stmt = $mysqli->prepare($cal_sql);
                    $cal_stmt->bind_param("sss", $c_month, $c_month, $c_year);
                    $cal_stmt->execute();
                    $cal_res = $cal_stmt->get_result();

                    // Map reservations to days
                    $facility_calendar = [];
                    while ($row = $cal_res->fetch_assoc()) {
                        $start = strtotime($row['date_needed']);
                        $end = strtotime($row['date_return']);

                        // Loop through every day of the month to handle multi-day bookings
                        for ($day = 1; $day <= $daysInMonth; $day++) {
                            $current_date_str = "$c_year-$c_month-" . str_pad($day, 2, '0', STR_PAD_LEFT);
                            $current_time = strtotime($current_date_str);

                            if ($current_time >= $start && $current_time <= $end) {
                                $facility_calendar[$day][] = $row;
                            }
                        }
                    }
                    $cal_stmt->close();
                    ?>

                    <div class="calendar-wrapper">
                        <div class="calendar-header">📅 Facility Schedule - <?php echo date('F Y'); ?></div>

                        <div class="calendar-grid">
                            <div class="cal-cell-header">Sun</div>
                            <div class="cal-cell-header">Mon</div>
                            <div class="cal-cell-header">Tue</div>
                            <div class="cal-cell-header">Wed</div>
                            <div class="cal-cell-header">Thu</div>
                            <div class="cal-cell-header">Fri</div>
                            <div class="cal-cell-header">Sat</div>

                            <?php
                            // Empty cells for offset
                            for ($i = 0; $i < $firstDayOfWeek; $i++) {
                                echo '<div class="cal-cell" style="background:transparent; border:none;"></div>';
                            }

                            // Days
                            for ($day = 1; $day <= $daysInMonth; $day++) {
                                echo '<div class="cal-cell">';
                                echo '<span class="day-number">' . $day . '</span>';

                                if (isset($facility_calendar[$day])) {
                                    foreach ($facility_calendar[$day] as $evt) {

                                        // Tooltip Data Construction
                                        $who = htmlspecialchars($evt['username']);
                                        $dept = !empty($evt['department']) ? htmlspecialchars($evt['department']) : 'N/A';
                                        $purpose = htmlspecialchars($evt['purpose']);

                                        // "User: John (IT Dept) | Purpose: Meeting"
                                        $tooltip_text = "User: $who ($dept) | Purpose: $purpose";

                                        echo '<div class="cal-event-bar status-' . htmlspecialchars($evt['status']) . '" 
                                   data-tooltip="' . $tooltip_text . '">';
                                        echo htmlspecialchars($evt['equip_name']);
                                        echo '</div>';
                                    }
                                }
                                echo '</div>';
                            }
                            ?>
                        </div>
                    </div>

                    <div class="table-container">
                        <div class="table-header">Manage Reservations</div>

                        <div style="overflow-x: auto;">
                            <table id="reservationsTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>User & Dept</th>
                                        <th>Facility</th>
                                        <th>Schedule</th>
                                        <th>Urgency</th>
                                        <th>Purpose</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reservations as $r): ?>
                                        <tr class="res-row status-<?= htmlspecialchars($r['status']) ?>">
                                            <td><?= $r['id'] ?></td>

                                            <td>
                                                <strong style="color: #14ffec;"><?= htmlspecialchars($r['user_name']) ?></strong>
                                                <div style="font-size: 0.85em; color: #aaa;">
                                                    <?= htmlspecialchars($r['department'] ?? 'N/A') ?>
                                                </div>
                                            </td>

                                            <td><?= htmlspecialchars($r['equipment_name']) ?></td>

                                            <td>
                                                <div style="font-size: 0.9em;">
                                                    <span style="color: #4db6ac;">From:</span> <?= date('M d', strtotime($r['date_needed'])) ?>
                                                </div>
                                                <div style="font-size: 0.9em;">
                                                    <span style="color: #ff8a65;">To:</span> &nbsp;&nbsp;&nbsp;&nbsp;<?= date('M d', strtotime($r['date_return'])) ?>
                                                </div>
                                            </td>

                                            <td style="font-weight: 600;">
                                                <?php
                                                $urg = $r['urgency_level'] ?? 'Normal';
                                                $color = '#fff';
                                                if ($urg == 'Low') $color = '#81c784';
                                                if ($urg == 'High') $color = '#ffb74d';
                                                if ($urg == 'Urgent') $color = '#ff5252';
                                                ?>
                                                <span style="color: <?= $color ?>"><?= htmlspecialchars($urg) ?></span>
                                            </td>

                                            <td>
                                                <div style="max-width: 150px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($r['purpose']) ?>">
                                                    <?= htmlspecialchars($r['purpose']) ?>
                                                </div>
                                            </td>

                                            <td>
                                                <span class="status-badge status-<?= htmlspecialchars($r['status']) ?>">
                                                    <?= htmlspecialchars($r['status']) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?php if ($r['status'] == 'Pending'): ?>
                                                    <div style="display: flex; gap: 5px;">
                                                        <a href="actions/update_reservation_status.php?id=<?= $r['id'] ?>&action=approve"
                                                            class="action-btn approve"
                                                            style="padding: 5px 10px; font-size: 0.8em;">Approve</a>

                                                        <a href="actions/update_reservation_status.php?id=<?= $r['id'] ?>&action=reject"
                                                            class="action-btn reject"
                                                            style="padding: 5px 10px; font-size: 0.8em;"
                                                            onclick="return confirm('Reject this request?')">Reject</a>
                                                    </div>
                                                <?php elseif ($r['status'] == 'Approved'): ?>
                                                    <a href="actions/update_reservation_status.php?id=<?= $r['id'] ?>&action=complete"
                                                        class="action-btn finish"
                                                        style="padding: 5px 10px; font-size: 0.8em; background: #2196F3; color: white;"
                                                        onclick="return confirm('Mark as returned/completed?')">Complete</a>
                                                <?php else: ?>
                                                    <span style="color: #777;">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                    <?php if (empty($reservations)): ?>
                                        <tr>
                                            <td colspan="8" style="text-align: center;">No reservations found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <script>
                    function filterReservations() {
                        var input, filter, table, tr, i;
                        input = document.getElementById("reservationStatusFilter");
                        filter = input.value.toUpperCase();
                        table = document.getElementById("reservationsTable");
                        tr = table.getElementsByTagName("tr");

                        for (i = 1; i < tr.length; i++) {
                            // If filter is "ALL", show everything
                            if (filter === "ALL") {
                                tr[i].style.display = "";
                            } else {
                                // Check if the row has the class corresponding to the status
                                if (tr[i].classList.contains('status-' + input.value)) {
                                    tr[i].style.display = "";
                                } else {
                                    tr[i].style.display = "none";
                                }
                            }
                        }
                    }
                </script>

                <section id="equipment" class="section">



                    <div id="addFacilityFormContainer" class="form-container" style="display: none;">
                        <div class="form-header">
                            Add New Facility
                            <a id="closeAddFormBtn" class="close-btn" href="#">&times;</a>
                        </div>
                        <form action="actions/add_equipment.php" method="POST">
                            <div class="form-group">
                                <label for="eq-name">Facility Name</label>
                                <input type="text" id="eq-name" name="name" required>
                            </div>
                            <div class="form-group">
                                <label for="eq-location">Location</label>
                                <input type="text" id="eq-location" name="location" required>
                            </div>
                            <div class="form-group">
                                <label for="eq-status">Status</label>
                                <select id="eq-status" name="status">
                                    <option value="Available">Available</option>
                                    <option value="In Use">In Use</option>
                                    <option value="Under Maintenance">Under Maintenance</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="eq-condition">Condition</label>
                                <select id="eq-condition" name="condition_status">
                                    <option value="Good">Good</option>
                                    <option value="Fair">Fair</option>
                                    <option value="Needs Repair">Needs Repair</option>
                                </select>
                            </div>
                            <button type="submit" class="submit-btn">Add Facility</button>
                        </form>
                    </div>

                    <div class="add-btn-container">
                        <button id="showAddFormBtn" class="submit-btn">Add New Facility</button>
                    </div>

                    <div class="table-container">
                        <div class="table-header">Facility List</div>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Location</th>
                                    <th>Status</th>
                                    <th>Condition</th>
                                    <th>Description</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($equipment as $eq): ?>
                                    <tr>
                                        <td><?= $eq['id'] ?></td>
                                        <td><?= htmlspecialchars($eq['name']) ?></td>
                                        <td><?= htmlspecialchars($eq['location']) ?></td>
                                        <td>
                                            <span class="status-badge status-<?= str_replace(' ', '', $eq['status']) ?>">
                                                <?= htmlspecialchars($eq['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($eq['condition_status']) ?></td>
                                        <td><?= htmlspecialchars($eq['description'] ?? '-') ?></td>
                                        <td>
                                            <button class="action-btn approve open-update-modal-btn"
                                                data-id="<?= $eq['id'] ?>"
                                                data-name="<?= htmlspecialchars($eq['name']) ?>"
                                                data-location="<?= htmlspecialchars($eq['location']) ?>"
                                                data-status="<?= htmlspecialchars($eq['status']) ?>"
                                                data-condition="<?= htmlspecialchars($eq['condition_status']) ?>">
                                                Update
                                            </button>
                                            <a href="actions/delete_facility.php?id=<?= $eq['id'] ?>"
                                                class="action-btn reject"
                                                onclick="return confirm('Deactivate this facility?');">
                                                Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($equipment)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center;">No facilities found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="maintenance" class="section">
                    <div class="table-container">
                        <div class="table-header">Maintenance Tickets</div>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Submitted By</th>
                                    <th>Issue</th>
                                    <th>Facility</th>
                                    <th>Assigned To</th>
                                    <th>Status</th>
                                    <th>User Feedback</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($maintenance as $m): ?>
                                    <tr>
                                        <td><?= $m['id'] ?></td>
                                        <td><?= htmlspecialchars($m['submitted_by'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($m['issue']) ?></td>
                                        <td><?= htmlspecialchars($m['equipment_name'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($m['assigned_to_name'] ?? 'N/A') ?></td>
                                        <td>
                                            <span class="status-badge status-<?= htmlspecialchars($m['status']) ?>">
                                                <?= htmlspecialchars($m['status']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?php
                                            $job_status = $m['status'];
                                            // Ensure user_confirmed key exists, default to 0
                                            $feedback_status = $m['user_confirmed'] ?? 0;

                                            if ($job_status == 'Finished') {
                                                if ($feedback_status == 0) {
                                                    echo "<span class='status-badge status-Awaiting'>Awaiting User</span>";
                                                } elseif ($feedback_status == 1) {
                                                    echo "<span class='status-badge status-Confirmed'>Confirmed</span>";
                                                } elseif ($feedback_status == 2) {
                                                    echo "<span class='status-badge status-Rejected'>Rejected</span>";
                                                }
                                            } else {
                                                echo "N/A"; // Job is not finished
                                            }
                                            ?>
                                        </td>

                                        <td><?= htmlspecialchars($m['created_at']) ?></td>
                                        <td>
                                            <?php if ($m['status'] == 'Pending'): ?>
                                                <a href="actions/update_maintenance_status.php?id=<?= $m['id'] ?>&action=ongoing" class="action-btn ongoing">Mark Ongoing</a>
                                                <a href="actions/update_maintenance_status.php?id=<?= $m['id'] ?>&action=finish" class="action-btn finish">Mark Finished</a>
                                            <?php elseif ($m['status'] == 'Ongoing'): ?>
                                                <a href="actions/update_maintenance_status.php?id=<?= $m['id'] ?>&action=finish" class="action-btn finish">Mark Finished</a>
                                            <?php else: ?>
                                                Finished
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($maintenance)): ?>
                                    <tr>
                                        <td colspan="9" style="text-align: center;">No maintenance tickets found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
                <section id="personnel" class="section">
                    <div id="addPersonnelFormContainer" class="form-container" style="display: none;">
                        <div class="form-header">
                            Add New Personnel
                            <a id="closeAddPersonnelBtn" class="close-btn" href="#">&times;</a>
                        </div>

                        <form action="actions/add_personnel.php" method="POST">
                            <div class="row-group" style="display: flex; gap: 15px;">
                                <div class="form-group" style="flex: 1;">
                                    <label for="employee_id">Employee ID No.</label>
                                    <input type="text" id="employee_id" name="employee_id" placeholder="e.g., EMP-001" required>
                                </div>
                                <div class="form-group" style="flex: 2;">
                                    <label for="personnel-name">Full Name</label>
                                    <input type="text" id="personnel-name" name="name" placeholder="e.g., Juan Dela Cruz" required>
                                </div>
                            </div>

                            <div class="row-group" style="display: flex; gap: 15px;">
                                <div class="form-group" style="flex: 1;">
                                    <label for="sector">Sector / Department</label>
                                    <select id="sector" name="sector">
                                        <option value="Maintenance">Maintenance</option>
                                        <option value="Operations">Operations</option>
                                        <option value="IT & Tech">IT & Tech</option>
                                        <option value="Admin">Administration</option>
                                        <option value="Logistics">Logistics</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="form-group" style="flex: 1;">
                                    <label for="personnel-specialty">Specialty / Position</label>
                                    <input type="text" id="personnel-specialty" name="specialty" placeholder="e.g., Senior Mechanic" required>
                                </div>
                            </div>

                            <div class="row-group" style="display: flex; gap: 15px;">
                                <div class="form-group" style="flex: 1;">
                                    <label for="employment_status">Employment Status</label>
                                    <select id="employment_status" name="employment_status">
                                        <option value="Regular">Regular</option>
                                        <option value="Probationary">Probationary</option>
                                        <option value="Contractual">Contractual</option>
                                    </select>
                                </div>
                                <div class="form-group" style="flex: 1;">
                                    <label for="contact_number">Contact Number</label>
                                    <input type="text" id="contact_number" name="contact_number" placeholder="0912 345 6789" required>
                                </div>
                            </div>

                            <div class="row-group" style="display: flex; gap: 15px;">
                                <div class="form-group" style="flex: 2;">
                                    <label for="address">Home Address</label>
                                    <input type="text" id="address" name="address" placeholder="Complete address..." required>
                                </div>
                                <div class="form-group" style="flex: 1;">
                                    <label for="personnel-availability">Availability</label>
                                    <select id="personnel-availability" name="availability">
                                        <option value="Available">Available</option>
                                        <option value="Offline">Offline</option>
                                        <option value="On Job">On Job</option>
                                    </select>
                                </div>
                            </div>

                            <button type="submit" class="submit-btn">Add Personnel</button>
                        </form>
                    </div>

                    <div class="add-btn-container">
                        <button id="showAddPersonnelBtn" class="submit-btn">Add New Personnel</button>
                    </div>

                    <div class="table-container">
                        <div class="table-header">Personnel List</div>
                        <div style="overflow-x: auto;">
                            <div id="editPersonnelModal" class="form-container" style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 1000; width: 90%; max-width: 700px; background: #0b1623; border: 1px solid #14ffec; box-shadow: 0 0 20px rgba(20, 255, 236, 0.2);">

                                <div class="form-header" style="border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 10px; margin-bottom: 20px;">
                                    <h3 style="color: #14ffec; margin: 0;">Edit Personnel</h3>
                                    <button onclick="closeEditModal()" style="background: none; border: none; color: #fff; font-size: 1.5rem; cursor: pointer; float: right;">&times;</button>
                                </div>

                                <form action="actions/update_personnel.php" method="POST">
                                    <input type="hidden" id="edit_id" name="id">

                                    <div class="row-group" style="display: flex; gap: 15px;">
                                        <div class="form-group" style="flex: 1;">
                                            <label style="color: #b2dfdb;">Employee ID</label>
                                            <input type="text" id="edit_employee_id" name="employee_id" required style="width: 100%; padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid #444; color: #fff;">
                                        </div>
                                        <div class="form-group" style="flex: 2;">
                                            <label style="color: #b2dfdb;">Full Name</label>
                                            <input type="text" id="edit_name" name="name" required style="width: 100%; padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid #444; color: #fff;">
                                        </div>
                                    </div>

                                    <div class="row-group" style="display: flex; gap: 15px; margin-top: 10px;">
                                        <div class="form-group" style="flex: 1;">
                                            <label style="color: #b2dfdb;">Sector</label>
                                            <select id="edit_sector" name="sector" style="width: 100%; padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid #444; color: #fff;">
                                                <option value="Maintenance">Maintenance</option>
                                                <option value="Operations">Operations</option>
                                                <option value="IT & Tech">IT & Tech</option>
                                                <option value="Admin">Administration</option>
                                                <option value="Logistics">Logistics</option>
                                                <option value="Other">Other</option>
                                            </select>
                                        </div>
                                        <div class="form-group" style="flex: 1;">
                                            <label style="color: #b2dfdb;">Specialty</label>
                                            <input type="text" id="edit_specialty" name="specialty" required style="width: 100%; padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid #444; color: #fff;">
                                        </div>
                                    </div>

                                    <div class="row-group" style="display: flex; gap: 15px; margin-top: 10px;">
                                        <div class="form-group" style="flex: 1;">
                                            <label style="color: #b2dfdb;">Status</label>
                                            <select id="edit_employment_status" name="employment_status" style="width: 100%; padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid #444; color: #fff;">
                                                <option value="Regular">Regular</option>
                                                <option value="Probationary">Probationary</option>
                                                <option value="Contractual">Contractual</option>
                                            </select>
                                        </div>
                                        <div class="form-group" style="flex: 1;">
                                            <label style="color: #b2dfdb;">Contact</label>
                                            <input type="text" id="edit_contact_number" name="contact_number" required style="width: 100%; padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid #444; color: #fff;">
                                        </div>
                                    </div>

                                    <div class="row-group" style="display: flex; gap: 15px; margin-top: 10px;">
                                        <div class="form-group" style="flex: 2;">
                                            <label style="color: #b2dfdb;">Address</label>
                                            <input type="text" id="edit_address" name="address" required style="width: 100%; padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid #444; color: #fff;">
                                        </div>
                                        <div class="form-group" style="flex: 1;">
                                            <label style="color: #b2dfdb;">Availability</label>
                                            <select id="edit_availability" name="availability" style="width: 100%; padding: 8px; background: rgba(255,255,255,0.1); border: 1px solid #444; color: #fff;">
                                                <option value="Available">Available</option>
                                                <option value="Offline">Offline</option>
                                                <option value="On Job">On Job</option>
                                            </select>
                                        </div>
                                    </div>

                                    <button type="submit" class="submit-btn" style="margin-top: 20px; width: 100%; background: #14ffec; color: #000; font-weight: bold; border: none; padding: 10px; cursor: pointer;">Save Changes</button>
                                </form>
                            </div>

                            <div id="modalOverlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 999;" onclick="closeEditModal()"></div>
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Sector & Role</th>
                                        <th>Contact & Status</th>
                                        <th>Address</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($personnel as $p): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($p['employee_id'] ?? '-') ?></strong></td>

                                            <td><?= htmlspecialchars($p['name']) ?></td>

                                            <td>
                                                <div style="color: #14ffec; font-weight:600;"><?= htmlspecialchars($p['sector'] ?? 'General') ?></div>
                                                <div style="font-size: 0.9em;"><?= htmlspecialchars($p['specialty']) ?></div>
                                            </td>

                                            <td>
                                                <div>📞 <?= htmlspecialchars($p['contact_number'] ?? 'N/A') ?></div>
                                                <small style="color: #ccc;"><?= htmlspecialchars($p['employment_status'] ?? 'Regular') ?></small>
                                            </td>

                                            <td style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($p['address'] ?? '') ?>">
                                                <?= htmlspecialchars($p['address'] ?? 'N/A') ?>
                                            </td>

                                            <td>
                                                <button type="button"
                                                    class="action-btn"
                                                    style="background: #17a2b8; border: none; color: white; padding: 5px 10px; margin-right: 5px; cursor: pointer; border-radius: 4px;"
                                                    onclick='openEditModal(<?php echo json_encode($p); ?>)'>
                                                    Edit
                                                </button>
                                                <a href="actions/delete_personnel.php?id=<?= $p['id'] ?>"
                                                    class="action-btn reject"
                                                    onclick="return confirm('Deactivate this person?');">
                                                    Delete
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($personnel)): ?>
                                        <tr>
                                            <td colspan="6" style="text-align: center;">No personnel found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <section id="vehicle_requests" class="section">

                    <?php
                    // --- CALENDAR LOGIC START ---
                    // 1. Get current month details
                    $c_month = date('m');
                    $c_year = date('Y');
                    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $c_month, $c_year);
                    // 0 = Sun, 6 = Sat. We need to know which day the 1st falls on.
                    $firstDayOfWeek = date('w', strtotime("$c_year-$c_month-01"));

                    // 2. Group Requests by Day
                    $calendar_data = [];
                    if (!empty($vehicle_reservations)) {
                        foreach ($vehicle_reservations as $req) {
                            // Check if request is in current month
                            $r_time = strtotime($req['date_needed']);
                            if (date('m', $r_time) == $c_month && date('Y', $r_time) == $c_year) {
                                $day = intval(date('d', $r_time));
                                $calendar_data[$day][] = $req;
                            }
                        }
                    }
                    // --- CALENDAR LOGIC END ---
                    ?>

                    <div class="calendar-wrapper">
                        <div class="calendar-header">
                            📅 Schedule for <?php echo date('F Y'); ?>
                        </div>

                        <div class="calendar-grid">
                            <div class="cal-cell-header">Sun</div>
                            <div class="cal-cell-header">Mon</div>
                            <div class="cal-cell-header">Tue</div>
                            <div class="cal-cell-header">Wed</div>
                            <div class="cal-cell-header">Thu</div>
                            <div class="cal-cell-header">Fri</div>
                            <div class="cal-cell-header">Sat</div>

                            <?php
                            // 1. Empty cells before the 1st of the month
                            for ($i = 0; $i < $firstDayOfWeek; $i++) {
                                echo '<div class="cal-cell" style="background:transparent; border:none;"></div>';
                            }

                            // 2. Days of the month
                            for ($day = 1; $day <= $daysInMonth; $day++) {
                                $hasEvents = isset($calendar_data[$day]);
                                echo '<div class="cal-cell">';
                                echo '<span class="day-number">' . $day . '</span>';

                                // If events exist for this day
                                if ($hasEvents) {
                                    echo '<div class="tooltip">';
                                    foreach ($calendar_data[$day] as $evt) {
                                        // Small colored dot/bar for the calendar view
                                        echo '<div class="cal-event-dot event-' . htmlspecialchars($evt['status']) . '">';
                                        echo date('H:i', strtotime($evt['date_needed'])) . ' - ' . htmlspecialchars($evt['destination']);
                                        echo '</div>';

                                        // Full details inside the tooltip
                                        echo '<div class="tooltip-item">';
                                        echo '<strong style="color:#14ffec">' . date('H:i', strtotime($evt['date_needed'])) . '</strong><br>';
                                        echo 'To: ' . htmlspecialchars($evt['destination']) . '<br>';
                                        echo 'Driver: ' . ($evt['driver_name'] ? htmlspecialchars($evt['driver_name']) : 'Unassigned') . '<br>';
                                        echo 'Status: ' . htmlspecialchars($evt['status']);
                                        echo '</div>';
                                    }
                                    echo '</div>'; // End Tooltip

                                    // Visual dots for the grid (Show max 3 to prevent overflow)
                                    $count = 0;
                                    foreach ($calendar_data[$day] as $evt) {
                                        if ($count < 3) {
                                            echo '<span class="cal-event-dot event-' . htmlspecialchars($evt['status']) . '">';
                                            echo date('H:i', strtotime($evt['date_needed']));
                                            echo '</span>';
                                        }
                                        $count++;
                                    }
                                    if ($count > 3) echo '<small style="color:#aaa">+ ' . ($count - 3) . ' more</small>';
                                }
                                echo '</div>'; // End Cell
                            }
                            ?>
                        </div>
                    </div>
                    <div class="table-container">
                        <div class="table-header">Vehicle Requests List</div>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>User</th>
                                    <th>Destination & Purpose</th>
                                    <th>Schedule</th>
                                    <th>Pax</th>
                                    <th>Status</th>
                                    <th>Assigned To</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vehicle_reservations as $vr): ?>
                                    <tr>
                                        <td><?= $vr['id'] ?></td>
                                        <td><strong><?= htmlspecialchars($vr['user_name']) ?></strong></td>
                                        <td>
                                            <?= htmlspecialchars($vr['destination']) ?>
                                            <div style="font-size: 0.8em; color: #ccc; margin-top: 4px;">
                                                <em><?= htmlspecialchars($vr['purpose']) ?></em>
                                            </div>
                                        </td>
                                        <td style="min-width: 140px;">
                                            <div style="font-size: 0.9em; color: #14ffec;">
                                                Out: <?= date('M d, H:i', strtotime($vr['date_needed'])) ?>
                                            </div>
                                            <?php if (!empty($vr['date_return'])): ?>
                                                <div style="font-size: 0.9em; color: #ff9f43;">
                                                    Ret: <?= date('M d, H:i', strtotime($vr['date_return'])) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td title="<?= htmlspecialchars($vr['passenger_names'] ?? 'No names listed') ?>" style="cursor: help; text-align: center;">
                                            <span style="font-weight: bold; font-size: 1.1em;">
                                                <?= htmlspecialchars($vr['passengers_count'] ?? '1') ?>
                                            </span> 👤
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?= htmlspecialchars($vr['status']) ?>">
                                                <?= htmlspecialchars($vr['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($vr['vehicle_name']): ?>
                                                <div>🚗 <?= htmlspecialchars($vr['vehicle_name']) ?></div>
                                                <div style="font-size: 0.85em; color: #aaa;">
                                                    👮 <?= htmlspecialchars($vr['driver_name']) ?>
                                                </div>
                                            <?php else: ?>
                                                <span style="color: #aaa;">--</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($vr['status'] == 'Pending'): ?>
                                                <button class="action-btn approve open-approve-vehicle-modal-btn" data-requestid="<?= $vr['id'] ?>">Approve</button>
                                                <a href="actions/update_vehicle_request_status.php?id=<?= $vr['id'] ?>&action=reject" class="action-btn reject" onclick="return confirm('Reject this request?');">Reject</a>
                                            <?php elseif ($vr['status'] == 'Approved'): ?>
                                                <a href="actions/update_vehicle_request_status.php?id=<?= $vr['id'] ?>&action=complete" class="action-btn finish" onclick="return confirm('Mark this trip as completed?');">Complete</a>
                                            <?php else: ?>
                                                <?= htmlspecialchars($vr['status']) ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($vehicle_reservations)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 20px;">No vehicle requests found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="vehicles" class="section">
                    <div id="addVehicleFormContainer" class="form-container" style="display: none;">
                        <div class="form-header">
                            Add New Vehicle
                            <a id="closeAddVehicleBtn" class="close-btn" href="#">&times;</a>
                        </div>
                        <form action="actions/add_vehicle.php" method="POST">
                            <div class="form-group">
                                <label for="vehicle-name">Name/Model</label>
                                <input type="text" id="vehicle-name" name="name" required>
                            </div>
                            <div class="form-group">
                                <label for="vehicle-plate">Plate Number</label>
                                <input type="text" id="vehicle-plate" name="plate_number" required>
                            </div>
                            <div class="form-group">
                                <label for="vehicle-status">Status</label>
                                <select id="vehicle-status" name="status">
                                    <option value="Available">Available</option>
                                    <option value="In Use">In Use</option>
                                    <option value="Under Maintenance">Under Maintenance</option>
                                </select>
                            </div>
                            <button type="submit" class="submit-btn">Add Vehicle</button>
                        </form>
                    </div>
                    <div class="add-btn-container">
                        <button id="showAddVehicleBtn" class="submit-btn">Add New Vehicle</button>
                    </div>
                    <div class="table-container">
                        <div class="table-header">Vehicle Fleet</div>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Plate Number</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vehicles as $v): ?>
                                    <tr>
                                        <td><?= $v['id'] ?></td>
                                        <td><?= htmlspecialchars($v['name']) ?></td>
                                        <td><?= htmlspecialchars($v['plate_number']) ?></td>
                                        <td><?= htmlspecialchars($v['status']) ?></td>
                                        <td>
                                            <a href="actions/delete_vehicle.php?id=<?= $v['id'] ?>"
                                                class="action-btn reject"
                                                onclick="return confirm('Deactivate this vehicle?');">
                                                Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($vehicles)): ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center;">No vehicles found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="drivers" class="section">
                    <div id="addDriverFormContainer" class="form-container" style="display: none;">
                        <div class="form-header">
                            Add New Driver
                            <a id="closeAddDriverBtn" class="close-btn" href="#">&times;</a>
                        </div>
                        <form action="actions/add_driver.php" method="POST">
                            <div class="form-group">
                                <label for="driver-name">Full Name</label>
                                <input type="text" id="driver-name" name="name" required>
                            </div>
                            <div class="form-group">
                                <label for="driver-license">License No.</label>
                                <input type="text" id="driver-license" name="license_number" required>
                            </div>
                            <div class="form-group">
                                <label for="driver-availability">Availability</label>
                                <select id="driver-availability" name="availability">
                                    <option value="Available">Available</option>
                                    <option value="On Trip">On Trip</option>
                                    <option value="Offline">Offline</option>
                                </select>
                            </div>
                            <button type="submit" class="submit-btn">Add Driver</button>
                        </form>
                    </div>
                    <div class="add-btn-container">
                        <button id="showAddDriverBtn" class="submit-btn">Add New Driver</button>
                    </div>
                    <div class="table-container">
                        <div class="table-header">Driver List</div>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>License No.</th>
                                    <th>Availability</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($drivers as $d): ?>
                                    <tr>
                                        <td><?= $d['id'] ?></td>
                                        <td><?= htmlspecialchars($d['name']) ?></td>
                                        <td><?= htmlspecialchars($d['license_number']) ?></td>
                                        <td><?= htmlspecialchars($d['availability']) ?></td>
                                        <td>
                                            <a href="actions/delete_driver.php?id=<?= $d['id'] ?>"
                                                class="action-btn reject"
                                                onclick="return confirm('Deactivate this driver?');">
                                                Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($drivers)): ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center;">No drivers found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="users" class="section">
                    <div class="table-container">
                        <div class="table-header">Manage Users</div>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td><?= $u['id'] ?></td>
                                        <td><?= htmlspecialchars($u['username']) ?></td>
                                        <td><?= htmlspecialchars($u['role']) ?></td>
                                        <td><?= htmlspecialchars($u['created_at']) ?></td>
                                        <td>
                                            <button class="action-btn reject open-delete-modal-btn"
                                                data-userid="<?= $u['id'] ?>"
                                                data-username="<?= htmlspecialchars($u['username']) ?>">
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center;">No users found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
                <section id="reports" class="section">
                    <h3 style="color:#00bcd4; margin-bottom: 10px;">Reports & Analytics</h3>

                    <div class="filter-controls" style="margin-bottom: 20px; display: flex; gap: 20px; align-items: center;">
                        <label for="reportFilterStatus">Filter by Status:</label>
                        <select id="reportFilterStatus" onchange="fetchAndRenderCharts()">
                            <option value="all">All Statuses</option>
                            <option value="Available">Available</option>
                            <option value="Reserved">Reserved</option>
                            <option value="In Use">In Use</option>
                            <option value="Under Maintenance">Under Maintenance</option>
                            <option value="Approved">Approved</option>
                            <option value="Pending">Pending</option>
                            <option value="Rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="export-container">
                        <a href="actions/export_equipment.php" class="export-btn">Export Equipment (CSV)</a>
                        <a href="actions/export_reservations.php" class="export-btn">Export Reservations (CSV)</a>
                        <a href="actions/export_tickets.php" class="export-btn">Export Tickets (CSV)</a>
                    </div>
                    <div class="chart-grid">
                        <div class="chart-container">
                            <h4>Facility Status</h4>
                            <canvas id="equipmentChart"></canvas>
                        </div>
                        <div class="chart-container">
                            <h4>Reservation Status</h4>
                            <canvas id="reservationChart"></canvas>
                        </div>
                        <div class="chart-container">
                            <h4>Maintenance Tickets</h4>
                            <canvas id="ticketChart"></canvas>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <div id="deleteUserModal" class="modal-overlay">
        <div class="modal-content">
            <h3>Deactivate User</h3>
            <p id="modal-username-text">Are you sure you want to deactivate this user?</p>
            <div class="modal-actions">
                <button id="modal-cancel-btn" class="modal-btn cancel">Cancel</button>
                <a id="modal-confirm-delete-btn" href="#" class="modal-btn reject">Deactivate</a>
            </div>
        </div>
    </div>

    <div id="updateFacilityModal" class="modal-overlay">
        <div class="modal-content">
            <h3>Update Facility</h3>
            <form id="updateFacilityForm" action="actions/update_facility.php" method="POST">
                <input type="hidden" id="update-facility-id" name="equipment_id">
                <div class="form-group">
                    <label for="update-facility-name">Facility Name</label>
                    <input type="text" id="update-facility-name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="update-facility-location">Location</label>
                    <input type="text" id="update-facility-location" name="location" required>
                </div>
                <div class="form-group">
                    <label for="update-facility-status">Status</label>
                    <select id="update-facility-status" name="status">
                        <option value="Available">Available</option>
                        <option value="In Use">In Use</option>
                        <option value="Under Maintenance">Under Maintenance</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="update-facility-condition">Condition</label>
                    <select id="update-facility-condition" name="condition_status">
                        <option value="Good">Good</option>
                        <option value="Fair">Fair</option>
                        <option value="Needs Repair">Needs Repair</option>
                    </select>
                </div>
                <div class="modal-actions">
                    <button type="button" id="update-modal-cancel-btn" class="modal-btn cancel">Cancel</button>
                    <button type="submit" class="modal-btn approve" style="background: #00bcd4;">Update Facility</button>
                </div>
            </form>
        </div>
    </div>

    <div id="approveVehicleModal" class="modal-overlay">
        <div class="modal-content">
            <h3>Approve Vehicle Request</h3>
            <form id="approveVehicleForm" action="actions/approve_vehicle_request.php" method="POST">
                <input type="hidden" id="approve-request-id" name="request_id">

                <div class="form-group">
                    <label for="assign-vehicle">Assign Vehicle (Available Only)</label>
                    <select id="assign-vehicle" name="vehicle_id" required>
                        <option value="">-- Select Vehicle --</option>
                        <?php
                        $available_vehicles = $mysqli->query("SELECT id, name, plate_number FROM vehicles WHERE status = 'Available' AND is_active = 1");
                        if ($available_vehicles) {
                            while ($veh = $available_vehicles->fetch_assoc()) {
                                echo "<option value='{$veh['id']}'>" . htmlspecialchars($veh['name'] . ' (' . $veh['plate_number'] . ')') . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="assign-driver">Assign Driver (Available Only)</label>
                    <select id="assign-driver" name="driver_id" required>
                        <option value="">-- Select Driver --</option>
                        <?php
                        $available_drivers = $mysqli->query("SELECT id, name FROM drivers WHERE availability = 'Available' AND is_active = 1");
                        if ($available_drivers) {
                            while ($drv = $available_drivers->fetch_assoc()) {
                                echo "<option value='{$drv['id']}'>" . htmlspecialchars($drv['name']) . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>

                <div class="modal-actions">
                    <button type="button" class="modal-btn cancel" onclick="closeApproveVehicleModal()">Cancel</button>
                    <button type="submit" class="modal-btn approve">Approve & Assign</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Global chart instances to allow updating
        let equipmentChartInstance = null;
        let reservationChartInstance = null;
        let ticketChartInstance = null;

        // Consolidated DOMContentLoaded listener
        document.addEventListener('DOMContentLoaded', (event) => {

            // ... (Your existing Initial Section Loading logic remains the same) ...
            if (window.location.hash) {
                const sectionId = window.location.hash.substring(1);
                const sectionElement = document.getElementById(sectionId);
                const navLink = document.querySelector(`.nav-link[onclick*="switchSection('${sectionId}'"]`);

                if (sectionElement && navLink) {
                    // Deactivate all sections and links first
                    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
                    document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
                    // Activate the target section and link
                    sectionElement.classList.add('active');
                    navLink.classList.add('active');
                    // Update header title
                    document.getElementById('section-title').textContent = sectionId.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());

                    // Trigger mark as read if applicable
                    if (sectionId === 'reservations' || sectionId === 'vehicle_requests') {
                        markNotificationsRead(sectionId);
                    }
                } else {
                    // Default to dashboard if hash is invalid
                    document.getElementById('dashboard').classList.add('active');
                    document.querySelector('.nav-link[onclick*="dashboard"]').classList.add('active');
                    document.getElementById('section-title').textContent = 'Dashboard';
                }
            } else {
                // Default to dashboard if no hash
                document.getElementById('dashboard').classList.add('active');
                document.querySelector('.nav-link[onclick*="dashboard"]').classList.add('active');
                document.getElementById('section-title').textContent = 'Dashboard';
            }


            // --- Delete User Modal Logic ---
            // ... (Your existing Delete User Modal Logic remains the same) ...
            const deleteModal = document.getElementById('deleteUserModal');
            const modalUserText = document.getElementById('modal-username-text');
            const confirmDeleteBtn = document.getElementById('modal-confirm-delete-btn');
            const cancelDeleteBtn = document.getElementById('modal-cancel-btn');
            const usersSection = document.getElementById('users');

            function openDeleteModal(id, username) {
                if (!deleteModal || !modalUserText || !confirmDeleteBtn) return;
                modalUserText.textContent = `Deactivate user: ${username}? Records kept, login disabled.`;
                confirmDeleteBtn.href = `actions/delete_user.php?id=${id}`;
                deleteModal.style.display = 'flex';
            }

            function closeDeleteModal() {
                if (deleteModal) deleteModal.style.display = 'none';
            }

            if (cancelDeleteBtn) cancelDeleteBtn.addEventListener('click', closeDeleteModal);
            if (deleteModal) deleteModal.addEventListener('click', (e) => {
                if (e.target === deleteModal) closeDeleteModal();
            });
            if (usersSection) usersSection.addEventListener('click', (e) => {
                if (e.target.classList.contains('open-delete-modal-btn')) {
                    openDeleteModal(e.target.dataset.userid, e.target.dataset.username);
                }
            });


            // --- Update Facility Modal Logic ---
            // ... (Your existing Update Facility Modal Logic remains the same) ...
            const updateFacilityModal = document.getElementById('updateFacilityModal');
            const cancelUpdateFacilityBtn = document.getElementById('update-modal-cancel-btn');
            const equipmentSection = document.getElementById('equipment');

            function openUpdateFacilityModal(data) {
                if (!updateFacilityModal) return;
                document.getElementById('update-facility-id').value = data.id;
                document.getElementById('update-facility-name').value = data.name;
                document.getElementById('update-facility-location').value = data.location;
                document.getElementById('update-facility-status').value = data.status;
                document.getElementById('update-facility-condition').value = data.condition;
                updateFacilityModal.style.display = 'flex';
            }

            function closeUpdateFacilityModal() {
                if (updateFacilityModal) updateFacilityModal.style.display = 'none';
            }

            if (cancelUpdateFacilityBtn) cancelUpdateFacilityBtn.addEventListener('click', closeUpdateFacilityModal);
            if (updateFacilityModal) updateFacilityModal.addEventListener('click', (e) => {
                if (e.target === updateFacilityModal) closeUpdateFacilityModal();
            });
            if (equipmentSection) equipmentSection.addEventListener('click', (e) => {
                if (e.target.classList.contains('open-update-modal-btn')) {
                    openUpdateFacilityModal(e.target.dataset);
                }
            });

            // --- Approve Vehicle Request Modal Logic ---
            // ... (Your existing Approve Vehicle Request Modal Logic remains the same) ...
            const approveVehicleModal = document.getElementById('approveVehicleModal');
            const vehicleRequestsSection = document.getElementById('vehicle_requests');
            const approveRequestIdInput = document.getElementById('approve-request-id');

            function openApproveVehicleModal(requestId) {
                if (!approveVehicleModal || !approveRequestIdInput) return;
                approveRequestIdInput.value = requestId;
                approveVehicleModal.style.display = 'flex';
            }
            window.closeApproveVehicleModal = function() {
                if (approveVehicleModal) approveVehicleModal.style.display = 'none';
            }

            if (approveVehicleModal) approveVehicleModal.addEventListener('click', (e) => {
                if (e.target === approveVehicleModal) closeApproveVehicleModal();
            });
            if (vehicleRequestsSection) vehicleRequestsSection.addEventListener('click', (e) => {
                if (e.target.classList.contains('open-approve-vehicle-modal-btn')) {
                    openApproveVehicleModal(e.target.dataset.requestid);
                }
            });


            // --- Toggle Add Forms Logic ---
            // ... (Your existing Toggle Add Forms Logic remains the same) ...
            setupFormToggle('showAddFormBtn', 'closeAddFormBtn', 'addFacilityFormContainer');
            setupFormToggle('showAddPersonnelBtn', 'closeAddPersonnelBtn', 'addPersonnelFormContainer');
            setupFormToggle('showAddVehicleBtn', 'closeAddVehicleBtn', 'addVehicleFormContainer');
            setupFormToggle('showAddDriverBtn', 'closeAddDriverBtn', 'addDriverFormContainer');

            function setupFormToggle(openBtnId, closeBtnId, formContainerId) {
                const openBtn = document.getElementById(openBtnId);
                const closeBtn = document.getElementById(closeBtnId);
                const formContainer = document.getElementById(formContainerId);
                if (openBtn && closeBtn && formContainer) {
                    openBtn.addEventListener('click', () => formContainer.style.display = 'block');
                    closeBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        formContainer.style.display = 'none';
                    });
                }
            }


            // --- Reservation Status Filter Logic (Existing Table Filter) ---
            const statusFilter = document.getElementById('reservationStatusFilter');
            const reservationsTableBody = document.querySelector('#reservations table tbody');

            if (statusFilter && reservationsTableBody) {
                statusFilter.addEventListener('change', function() {
                    const selectedStatus = this.value;
                    const tableRows = reservationsTableBody.querySelectorAll('tr');

                    tableRows.forEach(row => {
                        if (row.cells.length > 1) {
                            const statusBadge = row.querySelector('.status-badge');
                            if (statusBadge) {
                                const rowStatus = statusBadge.textContent.trim();
                                if (selectedStatus === 'all' || rowStatus === selectedStatus) {
                                    row.style.display = '';
                                } else {
                                    row.style.display = 'none';
                                }
                            }
                        }
                    });
                });
            }


            // --- Notification Polling Logic ---
            // ... (Your existing Notification Polling Logic remains the same) ...
            const reservationLink = document.querySelector('.nav-link[onclick*="reservations"]');
            const vehicleReqLink = document.querySelector('.nav-link[onclick*="vehicle_requests"]');
            const mainBadge = document.getElementById('notification-badge-main');
            let resBadge = null;
            let vehBadge = null;

            if (reservationLink) {
                resBadge = createBadgeElement();
                reservationLink.appendChild(resBadge);
            }
            if (vehicleReqLink) {
                vehBadge = createBadgeElement();
                vehicleReqLink.appendChild(vehBadge);
            }


            function createBadgeElement() {
                const badge = document.createElement('span');
                badge.className = 'notification-badge';
                badge.style.display = 'none';
                badge.style.backgroundColor = '#dc3545';
                badge.style.color = '#fff';
                badge.style.padding = '2px 6px';
                badge.style.marginLeft = '8px';
                badge.style.borderRadius = '10px';
                badge.style.fontSize = '0.75em';
                badge.style.fontWeight = 'bold';
                badge.style.verticalAlign = 'middle';
                badge.style.minWidth = '18px';
                badge.style.textAlign = 'center';
                return badge;
            }

            async function checkNotifications() {
                try {
                    const response = await fetch('actions/check_new_requests.php');
                    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                    const data = await response.json();

                    const totalNew = (data.new_reservations || 0) + (data.new_vehicle_requests || 0);
                    updateBadge(mainBadge, totalNew);
                    updateBadge(resBadge, data.new_reservations);
                    updateBadge(vehBadge, data.new_vehicle_requests);

                } catch (error) {
                    console.error("Failed to check notifications:", error);
                }
            }

            function updateBadge(badgeElement, count) {
                if (!badgeElement) return;
                const newCount = count || 0;
                if (newCount > 0) {
                    badgeElement.textContent = newCount;
                    badgeElement.style.display = 'inline-block';
                } else {
                    badgeElement.textContent = '';
                    badgeElement.style.display = 'none';
                }
            }

            checkNotifications();
            setInterval(checkNotifications, 20000);
            window.checkNotifications = checkNotifications;

        }); // --- END OF DOMContentLoaded ---


        // --- Global switchSection Function (modified for markAsRead) ---
        function switchSection(id, event) {
            document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
            const targetSection = document.getElementById(id);
            if (targetSection) targetSection.classList.add('active');

            document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));

            // Find the correct nav-link in the sidebar to activate
            const navLink = document.querySelector(`.nav-link[onclick*="switchSection('${id}'"]`);
            if (navLink) {
                navLink.classList.add('active');
            }

            const titleElement = document.getElementById('section-title');
            if (titleElement) titleElement.textContent = id.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());

            if (id === 'reservations' || id === 'vehicle_requests') {
                markNotificationsRead(id);
            }
        }

        // --- Separate function for marking as read ---
        function markNotificationsRead(type) {
            const endpoint = type === 'reservations' ? 'actions/mark_requests_read.php?type=reservations' : 'actions/mark_requests_read.php?type=vehicle_requests';
            fetch(endpoint)
                .then(response => {
                    if (response.ok) {
                        if (window.checkNotifications) {
                            window.checkNotifications();
                        }
                    } else {
                        console.error(`Error marking ${type} read:`, response.statusText);
                    }
                })
                .catch(error => console.error(`Fetch error marking ${type} read:`, error));
        }


        // =========================================================================
        // --- NEW FILTERING LOGIC FOR CHARTS ---
        // =========================================================================

        // Function to fetch data based on filters and re-render charts
        async function fetchAndRenderCharts() {
            const filterStatus = document.getElementById('reportFilterStatus')?.value || 'all';

            // NOTE: You must create this PHP file to handle the query filtering
            const url = `actions/fetch_report_data.php?status=${filterStatus}`;

            try {
                const response = await fetch(url);
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                const data = await response.json(); // Expected: {equipmentData: [], reservationData: [], ticketData: []}

                // 1. Update Equipment Chart
                if (equipmentChartInstance && data.equipmentData) {
                    equipmentChartInstance.data = prepareChartData(data.equipmentData);
                    equipmentChartInstance.update();
                }

                // 2. Update Reservation Chart
                if (reservationChartInstance && data.reservationData) {
                    reservationChartInstance.data = prepareChartData(data.reservationData);
                    reservationChartInstance.update();
                }

                // 3. Update Ticket Chart
                if (ticketChartInstance && data.ticketData) {
                    ticketChartInstance.data = prepareChartData(data.ticketData);
                    ticketChartInstance.update();
                }

            } catch (error) {
                console.error("Failed to fetch filtered report data:", error);
            }
        }


        // --- Chart.js Setup ---
        function prepareChartData(data) {
            const labels = data.map(item => item.status);
            const counts = data.map(item => item.count);
            const backgroundColors = [
                'rgba(0, 188, 212, 0.7)', // Cyan
                'rgba(255, 193, 7, 0.7)', // Yellow
                'rgba(220, 53, 69, 0.7)', // Red
                'rgba(40, 167, 69, 0.7)', // Green
                'rgba(0, 123, 255, 0.7)', // Blue
                'rgba(108, 117, 125, 0.7)' // Gray
            ];
            return {
                labels: labels,
                datasets: [{
                    label: 'Count',
                    data: counts,
                    backgroundColor: backgroundColors.slice(0, labels.length),
                    borderColor: 'rgba(255, 255, 255, 0.2)',
                    borderWidth: 1
                }]
            };
        }

        function initializeCharts() {
            const commonOptions = {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            color: '#fff'
                        }
                    }
                }
            };

            const eqCtx = document.getElementById('equipmentChart')?.getContext('2d');
            if (eqCtx) {
                const eqData = <?php echo $jsonEquipmentData ?? '[]'; ?>;
                // Check if an instance already exists, destroy it before creating a new one
                if (equipmentChartInstance) equipmentChartInstance.destroy();

                equipmentChartInstance = new Chart(eqCtx, { // Store the instance
                    type: 'doughnut',
                    data: prepareChartData(eqData),
                    options: commonOptions
                });
            }

            const resCtx = document.getElementById('reservationChart')?.getContext('2d');
            if (resCtx) {
                const resData = <?php echo $jsonReservationData ?? '[]'; ?>;
                if (reservationChartInstance) reservationChartInstance.destroy();

                reservationChartInstance = new Chart(resCtx, { // Store the instance
                    type: 'doughnut',
                    data: prepareChartData(resData),
                    options: commonOptions
                });
            }

            const ticketCtx = document.getElementById('ticketChart')?.getContext('2d');
            if (ticketCtx) {
                const ticketData = <?php echo $jsonTicketData ?? '[]'; ?>;
                if (ticketChartInstance) ticketChartInstance.destroy();

                ticketChartInstance = new Chart(ticketCtx, { // Store the instance
                    type: 'doughnut',
                    data: prepareChartData(ticketData),
                    options: commonOptions
                });
            }
        }

        document.addEventListener('DOMContentLoaded', initializeCharts);

        // --- Logout Confirmation Modal Logic ---
        const logoutModal = document.getElementById('logoutConfirmModal');
        const openLogoutBtn = document.getElementById('openLogoutModalBtn');
        const cancelLogoutBtn = document.getElementById('cancelLogoutBtn');

        if (openLogoutBtn && logoutModal) {
            // Function to open the modal
            openLogoutBtn.addEventListener('click', () => {
                logoutModal.style.display = 'flex';
            });

            // Function to close the modal
            function closeLogoutModal() {
                if (logoutModal) logoutModal.style.display = 'none';
            }

            // Close when clicking Cancel button
            cancelLogoutBtn?.addEventListener('click', closeLogoutModal);

            // Close when clicking outside the modal content
            logoutModal.addEventListener('click', (e) => {
                if (e.target === logoutModal) closeLogoutModal();
            });
        }
    </script>
    <script>
        function openEditModal(data) {
            // 1. Show the modal
            document.getElementById('editPersonnelModal').style.display = 'block';
            document.getElementById('modalOverlay').style.display = 'block';

            // 2. Fill the inputs with the data passed from the button
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_employee_id').value = data.employee_id;
            document.getElementById('edit_name').value = data.name;
            document.getElementById('edit_sector').value = data.sector;
            document.getElementById('edit_specialty').value = data.specialty;
            document.getElementById('edit_employment_status').value = data.employment_status;
            document.getElementById('edit_contact_number').value = data.contact_number;
            document.getElementById('edit_address').value = data.address;
            document.getElementById('edit_availability').value = data.availability;
        }

        function closeEditModal() {
            document.getElementById('editPersonnelModal').style.display = 'none';
            document.getElementById('modalOverlay').style.display = 'none';
        }
    </script>
    <?php include 'auxinbot_widget.php'; ?>
</body>

</html>