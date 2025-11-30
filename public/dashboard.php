<?php
session_start();
require_once(__DIR__ . '/../functions/auth.php');
checkAuth(); // Makes sure user is logged in

// --- FIXED ---
// If the user is an 'Admin', send them to the ADMIN dashboard,
// not this user dashboard. Do this check *before* any DB queries.
if ($_SESSION['role'] === 'Admin') {
    header("Location: admin_dashboard.php");
    exit();
}

// --- MOVED UP: Must connect to DB and get user ID *first* ---
require_once(__DIR__ . '/../config/db.php'); // This defines $mysqli
$user_id = $_SESSION['user_id']; // This defines $user_id

// --- Get user info for header ---
// We can now safely use $mysqli and $user_id
$stmt = $mysqli->prepare("SELECT username, profile_image_path FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close(); // This close() belongs to the query above

// Set session variable for a default
$_SESSION['profile_image_path'] = $user['profile_image_path'] ?? 'uploads/default_avatar.png';


// --- NOW we can fetch notification counts ---
$total_notifications = 0;

// 1. Count Facility Reservations
$stmt_facility = $mysqli->prepare("SELECT COUNT(*) FROM reservations WHERE user_id = ? AND is_read = 0 AND (status = 'Approved' OR status = 'Rejected')");
$stmt_facility->bind_param("i", $user_id);
$stmt_facility->execute();
$facility_count = $stmt_facility->get_result()->fetch_row()[0];
$stmt_facility->close();
$total_notifications += $facility_count;

// 2. Count Maintenance Tickets
$stmt_maint = $mysqli->prepare("SELECT COUNT(*) FROM maintenance_tickets WHERE user_id = ? AND is_read = 0 AND (status = 'Resolved' OR status = 'Rejected')");
$stmt_maint->bind_param("i", $user_id);
$stmt_maint->execute();
$maint_count = $stmt_maint->get_result()->fetch_row()[0];
$stmt_maint->close();
$total_notifications += $maint_count;

// 3. Count Vehicle Reservations
$stmt_vehicle = $mysqli->prepare("SELECT COUNT(*) FROM vehicle_reservations WHERE user_id = ? AND is_read = 0 AND (status = 'Approved' OR status = 'Rejected')");
$stmt_vehicle->bind_param("i", $user_id);
$stmt_vehicle->execute();
$vehicle_count = $stmt_vehicle->get_result()->fetch_row()[0];
$stmt_vehicle->close();
$total_notifications += $vehicle_count;

// Now $total_notifications is ready for the HTML
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard | AUXIN</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        /* Your CSS remains the same... */
        /* ---------- RESET ---------- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        /* ---------- BODY ---------- */
        body {
            background: linear-gradient(135deg, #1a1f3c, #0d7377, #14ffec);
            color: #fff;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            animation: gradientBG 10s ease infinite alternate;
            background-size: 200% 200%;
        }

        @keyframes gradientBG {
            0% {
                background-position: left top;
            }

            100% {
                background-position: right bottom;
            }
        }

        /* ---------- HEADER ---------- */
        header {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            padding: 18px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }

        header h1 {
            color: #14ffec;
            letter-spacing: 1px;
            font-weight: 600;
            font-size: 1.5rem;
        }

        .user-info span {
            font-weight: 500;
            color: #e0f7fa;
        }

        .user-info a {
            text-decoration: none;
            color: #fff;
            background: #14ffec;
            padding: 8px 18px;
            border-radius: 30px;
            margin-left: 15px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .user-info a:hover {
            background: #0d7377;
            transform: scale(1.05);
        }

        /* ---------- MAIN ---------- */
        main {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 60px 20px;
        }

        main h2 {
            margin-bottom: 40px;
            color: #14ffec;
            font-weight: 600;
            text-align: center;
            text-shadow: 0 0 10px rgba(20, 255, 236, 0.3);
        }

        /* ---------- DASHBOARD CARDS ---------- */
        .dashboard-container {
            display: grid;
            /* --- MODIFIED: Changed to 3 columns for a 2x3 grid --- */
            grid-template-columns: repeat(3, 1fr);
            gap: 35px;
            width: 100%;
            max-width: 1100px;
        }

        .card {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(20, 255, 236, 0.15) 0%, transparent 70%);
            transform: scale(0);
            transition: transform 0.5s ease;
            z-index: 0;
        }

        .card:hover::before {
            transform: scale(1);
        }

        .card h2 {
            color: #14ffec;
            margin-bottom: 12px;
            position: relative;
            z-index: 1;
        }

        .card p {
            color: #dcdcdc;
            margin-bottom: 25px;
            position: relative;
            z-index: 1;
        }

        .card a {
            display: inline-block;
            text-decoration: none;
            background: #14ffec;
            color: #0a192f;
            padding: 12px 25px;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            z-index: 1;
        }

        .card a:hover {
            background: #0d7377;
            color: #fff;
            transform: translateY(-3px);
            box-shadow: 0 0 10px #14ffec;
        }

        /* ---------- FOOTER ---------- */
        footer {
            text-align: center;
            padding: 20px;
            background: rgba(255, 255, 255, 0.1);
            color: #b2dfdb;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(255, 255, 255, 0.15);
        }

        footer span {
            color: #14ffec;
        }

        /* --- ADDED: Responsive Grid --- */
        @media (max-width: 992px) {
            .dashboard-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .dashboard-container {
                grid-template-columns: 1fr;
            }
        }

        .header-profile-pic {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 5px;
            vertical-align: middle;
        }

        .user-info-greeting {
            display: inline-block;
            vertical-align: middle;
            font-weight: 500;
            color: #e0f7fa;
        }
        /* ... (Your existing CSS) ... */

        .user-info {
            /* --- MODIFIED --- */
            /* Use flexbox for easy alignment */
            display: flex;
            align-items: center;
            gap: 15px; /* Creates space between all items */
        }

        .user-info a {
            /* --- MODIFIED --- */
            margin-left: 0; /* Let 'gap' handle spacing */
            text-decoration: none; /* Already in your code, but good to keep */
            color: #fff;
            background: #14ffec;
            padding: 8px 18px;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        /* --- NEW STYLES FOR NOTIFICATION ICON --- */
        .notification-icon {
            position: relative;
            cursor: pointer;
            color: #e0f7fa; /* Match other user text */
            padding: 5px; /* Make it easier to click */
            background: none; /* Remove button styles */
            border: none;
        }

        .notification-icon svg {
            width: 26px;
            height: 26px;
            stroke: #e0f7fa;
            transition: stroke 0.3s ease;
        }

        .notification-icon:hover svg {
            stroke: #14ffec; /* Highlight on hover */
        }

        .notification-badge {
            position: absolute;
            top: 0px;
            right: 0px;
            background-color: #ff3b59; /* Bright red */
            color: #ffffff;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 11px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #1a1f3c; /* Match dark background */
        }
        /* --- END NEW STYLES --- */

        /* ... (Rest of your CSS) ... */

        /* ... and the .nav-link styles ... */
    </style>
</head>

<body>
    <header>
        <h1>AUXIN Equipment Portal</h1>
        <div class="user-info">

            <a href="notifications.php" class="notification-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                
                <?php if ($total_notifications > 0): ?>
                    <span class="notification-badge"><?= $total_notifications ?></span>
                <?php endif; ?>
            </a>
            <img src="<?= htmlspecialchars($_SESSION['profile_image_path']) ?>" alt="Profile" class="header-profile-pic">
            <span class="user-info-greeting"><?= htmlspecialchars($user['username']); ?></span>

            <a href="profile.php" class="nav-link">My Profile</a>
            <a href="login.php" class="nav-link logout">Logout</a>
        </div>
    </header>

    <main>
        <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
        <div class="dashboard-container">

            <div class="card">
                <h2>Facility Reservation </h2>
                <p>Quickly request and borrow laboratory or technical equipment with ease.</p>
                <a href="borrow_equipment.php">Borrow Now</a>
            </div>

            <div class="card">
                <h2>Reservation Status</h2>
                <p>Track your equipment requests — check if they’re pending, approved, or rejected.</p>
                <a href="reservation_status.php">View Status</a>
            </div>

            <div class="card">
                <h2>Maintenance Ticket</h2>
                <p>Submit a maintenance or repair ticket if you encounter equipment issues.</p>
                <a href="maintenance_ticket.php">Send Ticket</a>
            </div>

            <div class="card">
                <h2>Maintenance Status</h2>
                <p>Check maintenance status or repair ticket if you encounter equipment issues.</p>
                <a href="maintenance_status.php">View Status</a>
            </div>

            <div class="card">
                <h2>Request Vehicle</h2>
                <p>Book a vehicle and driver for official business trips and transportation needs.</p>
                <a href="request_vehicle.php">Request Now</a>
            </div>

            <div class="card">
                <h2>Vehicle Request Status</h2>
                <p>Track your vehicle requests and see if they have been approved and assigned.</p>
                <a href="vehicle_status.php">View Status</a>
            </div>

        </div>
    </main>

    <footer>
        © <span><?php echo date('Y'); ?></span> AUXIN Equipment Management System | All Rights Reserved
    </footer>
</body>

</html>     