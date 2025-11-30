<?php
session_start();
require_once(__DIR__ . '/../functions/auth.php');
checkAuth(); // Makes sure user is logged in

// Redirect if 'Admin'
if ($_SESSION['role'] === 'Admin') {
    header("Location: admin_dashboard.php");
    exit();
}

// --- 1. CONNECT TO DB & GET USER ID ---
require_once(__DIR__ . '/../config/db.php'); // This defines $mysqli
$user_id = $_SESSION['user_id']; // This defines $user_id

// --- 2. MARK ALL NOTIFICATIONS AS READ ---
// Switched to prepared statements for safety
$stmt_update_res = $mysqli->prepare("UPDATE reservations SET is_read = 1 WHERE user_id = ? AND is_read = 0");
$stmt_update_res->bind_param("i", $user_id);
$stmt_update_res->execute();
$stmt_update_res->close();

$stmt_update_main = $mysqli->prepare("UPDATE maintenance_tickets SET is_read = 1 WHERE user_id = ? AND is_read = 0");
$stmt_update_main->bind_param("i", $user_id);
$stmt_update_main->execute();
$stmt_update_main->close();

$stmt_update_veh = $mysqli->prepare("UPDATE vehicle_reservations SET is_read = 1 WHERE user_id = ? AND is_read = 0");
$stmt_update_veh->bind_param("i", $user_id);
$stmt_update_veh->execute();
$stmt_update_veh->close();


// --- 3. GET HEADER INFO & SET NOTIFICATION COUNT ---
$stmt = $mysqli->prepare("SELECT username, profile_image_path FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$_SESSION['profile_image_path'] = $user['profile_image_path'] ?? 'uploads/default_avatar.png';

// Since we just marked all as read, set count to 0 for this page's header
$total_notifications = 0;


// --- 4. FETCH ALL NOTIFICATIONS FOR DISPLAY ---

// Fetch Vehicle Requests
$vehicle_requests = [];
$stmt_vehicle = $mysqli->prepare("SELECT status, destination, date_needed FROM vehicle_reservations WHERE user_id = ? AND status != 'Pending' ORDER BY id DESC");
$stmt_vehicle->bind_param("i", $user_id);
$stmt_vehicle->execute();
$result_vehicle = $stmt_vehicle->get_result();
while ($row = $result_vehicle->fetch_assoc()) {
    $vehicle_requests[] = $row;
}
$stmt_vehicle->close();

// --- 
// --- THIS ENTIRE BLOCK IS FIXED ---
// --- 
// Fetch Facility Reservations
$facility_requests = [];

// This query now:
// 1. JOINS with the `equipment` table (assumed name)
// 2. Selects `e.name` and aliases it as `equipment_name`
// 3. Selects the correct `r.date_needed` column
$sql_facility = "
    SELECT r.status, r.date_needed, e.name AS equipment_name 
    FROM reservations AS r
    LEFT JOIN equipment AS e ON r.equipment_id = e.id
    WHERE r.user_id = ? AND r.status != 'Pending' 
    ORDER BY r.id DESC
";

$stmt_facility = $mysqli->prepare($sql_facility);
$stmt_facility->bind_param("i", $user_id);
$stmt_facility->execute();
$result_facility = $stmt_facility->get_result();
while ($row = $result_facility->fetch_assoc()) {
    $facility_requests[] = $row;
}
$stmt_facility->close();
// --- 
// --- END OF FIXED BLOCK ---
// --- 

// Fetch Maintenance Tickets
$maintenance_tickets = [];
$stmt_maint = $mysqli->prepare("SELECT status, equipment_name, date_submitted FROM maintenance_tickets WHERE user_id = ? AND status != 'Pending' ORDER BY id DESC");
$stmt_maint->bind_param("i", $user_id);
$stmt_maint->execute();
$result_maint = $stmt_maint->get_result();
while ($row = $result_maint->fetch_assoc()) {
    $maintenance_tickets[] = $row;
}
$stmt_maint->close();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Notifications | AUXIN</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        /* (Your CSS is unchanged, so I've hidden it for brevity) */
        /* ... Your full CSS from the previous step goes here ... */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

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

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-info a {
            margin-left: 0;
            text-decoration: none;
            color: #fff;
            background: #14ffec;
            padding: 8px 18px;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .user-info a:hover {
            background: #0d7377;
            transform: scale(1.05);
        }

        .header-profile-pic {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
            vertical-align: middle;
        }

        .user-info-greeting {
            display: inline-block;
            vertical-align: middle;
            font-weight: 500;
            color: #e0f7fa;
        }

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

        .notification-icon {
            position: relative;
            cursor: pointer;
            color: #e0f7fa;
            padding: 5px;
            background: none;
            border: none;
        }

        .notification-icon svg {
            width: 26px;
            height: 26px;
            stroke: #e0f7fa;
            transition: stroke 0.3s ease;
        }

        .notification-icon:hover svg {
            stroke: #14ffec;
        }

        .notification-badge {
            position: absolute;
            top: 0px;
            right: 0px;
            background-color: #ff3b59;
            color: #ffffff;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 11px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #1a1f3c;
        }

        main {
            flex: 1;
            padding: 40px 20px;
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
        }

        main>h2 {
            margin-bottom: 30px;
            color: #14ffec;
            font-weight: 600;
            text-align: center;
            text-shadow: 0 0 10px rgba(20, 255, 236, 0.3);
        }

        .notification-section {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            margin-bottom: 30px;
        }

        .notification-section h3 {
            color: #14ffec;
            margin-bottom: 20px;
            border-bottom: 1px solid rgba(20, 255, 236, 0.3);
            padding-bottom: 10px;
        }

        .notification-list {
            list-style: none;
        }

        .notification-item {
            display: flex;
            align-items: center;
            padding: 15px 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-item .icon {
            margin-right: 15px;
            font-size: 1.5rem;
        }
        
        .notification-item.status-approved .icon {
            color: #14ffec; 
        }
        .notification-item.status-rejected .icon {
            color: #ff3b59;
        }
        .notification-item.status-resolved .icon {
            color: #14ffec; 
        }

        .notification-item .message {
            font-size: 0.95rem;
            color: #e0f7fa;
        }
        
        .notification-item .message strong {
            color: #ffffff;
            font-weight: 600;
        }

        .notification-item .date {
            margin-left: auto;
            font-size: 0.85rem;
            color: #b2dfdb;
            white-space: nowrap;
        }

        .no-notifications {
            text-align: center;
            color: #b2dfdb;
            padding: 20px 0;
        }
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

            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <a href="login.php" class="nav-link logout">Logout</a>
        </div>
    </header>

    <main>
        <h2>My Notifications</h2>

        <section class="notification-section">
            <h3>Vehicle Requests</h3>
            <ul class="notification-list">
                <?php if (empty($vehicle_requests)): ?>
                    <li class="no-notifications">No vehicle notifications.</li>
                <?php else: ?>
                    <?php foreach ($vehicle_requests as $req): 
                        $status_class = strtolower($req['status']);
                        $icon = $status_class == 'approved' ? '✓' : '✗';
                    ?>
                        <li class="notification-item status-<?= $status_class ?>">
                            <span class="icon"><?= $icon ?></span>
                            <span class="message">
                                Your vehicle request for <strong><?= htmlspecialchars($req['destination']) ?></strong> has been <strong><?= htmlspecialchars($req['status']) ?></strong>.
                            </span>
                            <span class="date"><?= htmlspecialchars($req['date_needed']) ?></span>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </section>

        <section class="notification-section">
            <h3>Facility Reservations</h3>
            <ul class="notification-list">
                <?php if (empty($facility_requests)): ?>
                    <li class="no-notifications">No facility notifications.</li>
                <?php else: ?>
                    <?php foreach ($facility_requests as $req): 
                        $status_class = strtolower($req['status']);
                        $icon = $status_class == 'approved' ? '✓' : '✗';
                    ?>
                        <li class="notification-item status-<?= $status_class ?>">
                            <span class="icon"><?= $icon ?></span>
                            <span class="message">
                                Your request for <strong><?= htmlspecialchars($req['equipment_name'] ?? 'Unknown Equipment') ?></strong> has been <strong><?= htmlspecialchars($req['status']) ?></strong>.
                            </span>
                            <span class="date"><?= htmlspecialchars($req['date_needed']) ?></span>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </section>

        <section class="notification-section">
            <h3>Maintenance Tickets</h3>
            <ul class="notification-list">
                <?php if (empty($maintenance_tickets)): ?>
                    <li class="no-notifications">No maintenance notifications.</li>
                <?php else: ?>
                    <?php foreach ($maintenance_tickets as $req): 
                        $status_class = strtolower($req['status']);
                        $icon = ($status_class == 'resolved' || $status_class == 'approved') ? '✓' : '✗';
                    ?>
                        <li class="notification-item status-<?= $status_class ?>">
                            <span class="icon"><?= $icon ?></span>
                            <span class="message">
                                Your ticket for <strong><?= htmlspecialchars($req['equipment_name']) ?></strong> has been <strong><?= htmlspecialchars($req['status']) ?></strong>.
                            </span>
                            <span class="date"><?= htmlspecialchars($req['date_submitted']) ?></span>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </section>

    </main>

    <footer>
        © <span><?php echo date('Y'); ?></span> AUXIN Equipment Management System | All Rights Reserved
    </footer>
</body>

</html>