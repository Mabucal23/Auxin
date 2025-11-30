<?php
// --- CONFIG & FUNCTIONS ---
// Start session if not already started (important for notifications)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- 🔒 SECURITY CHECK ---
// 1. Include your authentication functions first
include_once(__DIR__ . "/../functions/auth.php");

// 2. Check if user is logged in (redirects to login.php if not)
checkAuth();

// 3. Check if user is an 'Admin'
// This protects the page from regular 'User' roles
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    // Redirect non-admins to the regular user dashboard
    header("Location: dashboard.php");
    exit();
}
// --- END OF SECURITY BLOCK ---


// Database connection
include_once(__DIR__ . "/../config/db.php"); // Using __DIR__

// Function files
// *** IMPORTANT: Make sure your getMaintenance() function in maintenance.php
// *** is now selecting the 'user_confirmed' column!
include_once(__DIR__ . "/../functions/reservations.php");
include_once(__DIR__ . "/../functions/equipment.php");
include_once(__DIR__ . "/../functions/maintenance.php");
include_once(__DIR__ . "/../functions/users.php");
include_once(__DIR__ . "/../functions/reports.php");
include_once(__DIR__ . "/../functions/personnel.php");
include_once(__DIR__ . "/../functions/vehicles.php");
include_once(__DIR__ . "/../functions/drivers.php");
include_once(__DIR__ . "/../functions/vehicle_reservations.php");


// --- DATA FETCHING FOR TABLES & STATS ---
$reservations = getReservations($mysqli);
$equipment = getEquipment($mysqli);
$maintenance = getMaintenance($mysqli); // This must now return 'user_confirmed'
$users = getUsers($mysqli);
$personnel = getPersonnel($mysqli);
$vehicles = getVehicles($mysqli);
$drivers = getDrivers($mysqli);
$vehicle_reservations = getVehicleReservations($mysqli);

// Get data for the dashboard summary cards (ensure this function is updated)
$report = getReportSummary($mysqli);


// --- DATA FETCHING FOR CHARTS (REPORTS TAB) ---
$equipmentStatusData = getEquipmentStatusReport($mysqli);
$reservationStatusData = getReservationStatusReport($mysqli);
$ticketStatusData = getTicketStatusReport($mysqli);

// Encode the data as JSON for JavaScript to use
$jsonEquipmentData = json_encode($equipmentStatusData);
$jsonReservationData = json_encode($reservationStatusData);
$jsonTicketData = json_encode($ticketStatusData);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>AUXIN Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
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
                    <div id="notification-bell-container" style="position: relative; margin-right: 20px; cursor: pointer;">
                        <span style="font-size: 1.5rem;">🔔</span>
                        <span id="notification-badge-main" class="notification-badge" style="position: absolute; top: -5px; right: -8px;"></span>
                    </div>
                    <div class="avatar">AD</div>
                    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <button id="openLogoutModalBtn" class="logout-btn" style="cursor: pointer;">Logout</button>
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
                </div>
            </header>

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
                    <div class="filter-container form-group">
                        <label for="reservationStatusFilter">Filter by Status:</label>
                        <select id="reservationStatusFilter">
                            <option value="all">Show All</option>
                            <option value="Pending">Pending</option>
                            <option value="Approved">Approved</option>
                            <option value="Rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="table-container">
                        <div class="table-header">Manage Reservations</div>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>User</th>
                                    <th>Facility</th>
                                    <th>Date Needed</th>
                                    <th>Department</th>
                                    <th>Purpose</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservations as $r): ?>
                                    <tr>
                                        <td><?= $r['id'] ?></td>
                                        <td><?= htmlspecialchars($r['user_name']) ?></td>
                                        <td><?= htmlspecialchars($r['equipment_name']) ?></td>
                                        <td><?= htmlspecialchars($r['date_needed']) ?></td>
                                        <td><?= htmlspecialchars($r['department'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($r['purpose']) ?></td>
                                        <td>
                                            <span class="status-badge status-<?= htmlspecialchars($r['status']) ?>">
                                                <?= htmlspecialchars($r['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($r['status'] == 'Pending'): ?>
                                                <a href="actions/update_reservation_status.php?id=<?= $r['id'] ?>&action=approve" class="action-btn approve">Approve</a>
                                                <a href="actions/update_reservation_status.php?id=<?= $r['id'] ?>&action=reject" class="action-btn reject">Reject</a>
                                            <?php else: ?>
                                                N/A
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
                </section>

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
                                        <td><?= htmlspecialchars($eq['status']) ?></td>
                                        <td><?= htmlspecialchars($eq['condition_status']) ?></td>
                                        <td><?= htmlspecialchars($eq['description'] ?? '') ?></td>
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
                            <div class="form-group">
                                <label for="personnel-name">Full Name</label>
                                <input type="text" id="personnel-name" name="name" required>
                            </div>
                            <div class="form-group">
                                <label for="personnel-specialty">Specialty</label>
                                <input type="text" id="personnel-specialty" name="specialty" required>
                            </div>
                            <div class="form-group">
                                <label for="personnel-availability">Availability</label>
                                <select id="personnel-availability" name="availability">
                                    <option value="Available">Available</option>
                                    <option value="Offline">Offline</option>
                                    <option value="On Job">On Job</option>
                                </select>
                            </div>
                            <button type="submit" class="submit-btn">Add Personnel</button>
                        </form>
                    </div>
                    <div class="add-btn-container">
                        <button id="showAddPersonnelBtn" class="submit-btn">Add New Personnel</button>
                    </div>
                    <div class="table-container">
                        <div class="table-header">Personnel List</div>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Specialty</th>
                                    <th>Availability</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($personnel as $p): ?>
                                    <tr>
                                        <td><?= $p['id'] ?></td>
                                        <td><?= htmlspecialchars($p['name']) ?></td>
                                        <td><?= htmlspecialchars($p['specialty']) ?></td>
                                        <td><?= htmlspecialchars($p['availability']) ?></td>
                                        <td>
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
                                        <td colspan="5" style="text-align: center;">No personnel found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="vehicle_requests" class="section">
                    <div class="table-container">
                        <div class="table-header">Vehicle Requests</div>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>User</th>
                                    <th>Destination</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Vehicle</th>
                                    <th>Driver</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vehicle_reservations as $vr): ?>
                                    <tr>
                                        <td><?= $vr['id'] ?></td>
                                        <td><?= htmlspecialchars($vr['user_name']) ?></td>
                                        <td><?= htmlspecialchars($vr['destination']) ?></td>
                                        <td><?= htmlspecialchars($vr['date_needed']) ?></td>
                                        <td>
                                            <span class="status-badge status-<?= htmlspecialchars($vr['status']) ?>">
                                                <?= htmlspecialchars($vr['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($vr['vehicle_name'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($vr['driver_name'] ?? 'N/A') ?></td>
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
                                        <td colspan="8" style="text-align: center;">No vehicle requests found.</td>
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

</body>

</html>