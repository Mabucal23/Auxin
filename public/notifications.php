<?php
session_start();
require_once(__DIR__ . '/../functions/auth.php');
checkAuth(); 

// Redirect if 'Admin'
if ($_SESSION['role'] === 'Admin') {
    header("Location: admin_dashboard.php");
    exit();
}

// --- 1. CONNECT TO DB & GET USER ID ---
require_once(__DIR__ . '/../config/db.php'); 
$user_id = $_SESSION['user_id']; 

// --- 2. MARK ALL AS READ ---
$tables = ['reservations', 'maintenance_tickets', 'vehicle_reservations'];
foreach ($tables as $table) {
    // We use try-catch or simple execute to ignore errors if a table is missing,
    // but assuming tables exist, this works to clear the red badge.
    $stmt = $mysqli->prepare("UPDATE $table SET is_read = 1 WHERE user_id = ? AND is_read = 0");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
    }
}

// --- 3. GET HEADER INFO ---
$stmt = $mysqli->prepare("SELECT username, profile_image_path FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$_SESSION['profile_image_path'] = $user['profile_image_path'] ?? 'uploads/default_avatar.png';
$total_notifications = 0; 


// --- 4. FETCH AND MERGE ALL NOTIFICATIONS ---
$all_notifications = [];

// A. Fetch Vehicle Requests
$stmt = $mysqli->prepare("SELECT id, status, destination, date_needed FROM vehicle_reservations WHERE user_id = ? AND status != 'Pending' ORDER BY id DESC");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $all_notifications[] = [
            'type' => 'Vehicle',
            'message' => "Vehicle request for <strong>" . htmlspecialchars($row['destination']) . "</strong>",
            'status' => $row['status'],
            'display_date' => $row['date_needed'],
            'sort_date' => strtotime($row['date_needed']) 
        ];
    }
    $stmt->close();
}

// B. Fetch Facility Reservations
$sql_facility = "
    SELECT r.id, r.status, r.date_needed, e.name AS equipment_name 
    FROM reservations AS r
    LEFT JOIN equipment AS e ON r.equipment_id = e.id
    WHERE r.user_id = ? AND r.status != 'Pending' 
    ORDER BY r.id DESC
";
$stmt = $mysqli->prepare($sql_facility);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $all_notifications[] = [
            'type' => 'Facility',
            'message' => "Facility request for <strong>" . htmlspecialchars($row['equipment_name'] ?? 'Unknown') . "</strong>",
            'status' => $row['status'],
            'display_date' => $row['date_needed'],
            'sort_date' => strtotime($row['date_needed'])
        ];
    }
    $stmt->close();
}

// C. Fetch Maintenance Tickets (SAFE MODE: Date column removed)
// We are NOT selecting a date column here to prevent crashes.
$sql_maint = "
    SELECT m.id, m.status, e.name AS equipment_name 
    FROM maintenance_tickets AS m
    LEFT JOIN equipment AS e ON m.equipment_id = e.id
    WHERE m.user_id = ? AND m.status != 'Pending' 
    ORDER BY m.id DESC
";
$stmt = $mysqli->prepare($sql_maint);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $all_notifications[] = [
            'type' => 'Maintenance',
            'message' => "Maintenance ticket for <strong>" . htmlspecialchars($row['equipment_name'] ?? 'Equipment') . "</strong>",
            'status' => $row['status'],
            // Since we don't have the date column, we put a placeholder
            'display_date' => 'Check Status Page', 
            // We set sort_date to 'now' so they appear at the top, ensuring you see them
            'sort_date' => time() 
        ];
    }
    $stmt->close();
}

// --- 5. SORT THE MERGED LIST ---
// Sort by 'sort_date' in Descending order
usort($all_notifications, function ($a, $b) {
    return $b['sort_date'] <=> $a['sort_date'];
});

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | AUXIN</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        /* CSS Unchanged */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background: linear-gradient(135deg, #1a1f3c, #0d7377, #14ffec); color: #fff; min-height: 100vh; display: flex; flex-direction: column; animation: gradientBG 10s ease infinite alternate; background-size: 200% 200%; }
        @keyframes gradientBG { 0% { background-position: left top; } 100% { background-position: right bottom; } }
        header { background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255, 255, 255, 0.2); padding: 18px 40px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2); }
        header h1 { color: #14ffec; letter-spacing: 1px; font-weight: 600; font-size: 1.5rem; }
        .user-info { display: flex; align-items: center; gap: 15px; }
        .user-info a.nav-link { margin-left: 0; text-decoration: none; color: #fff; background: #14ffec; padding: 8px 18px; border-radius: 30px; font-weight: 600; transition: all 0.3s ease; }
        .user-info a.nav-link:hover { background: #0d7377; transform: scale(1.05); }
        .header-profile-pic { width: 35px; height: 35px; border-radius: 50%; object-fit: cover; vertical-align: middle; }
        .user-info-greeting { display: inline-block; vertical-align: middle; font-weight: 500; color: #e0f7fa; }
        footer { text-align: center; padding: 20px; background: rgba(255, 255, 255, 0.1); color: #b2dfdb; font-size: 0.9rem; letter-spacing: 0.5px; backdrop-filter: blur(10px); border-top: 1px solid rgba(255, 255, 255, 0.15); }
        footer span { color: #14ffec; }
        
        .notification-icon { position: relative; cursor: pointer; color: #e0f7fa; padding: 5px; background: none; border: none; }
        .notification-icon svg { width: 26px; height: 26px; stroke: #e0f7fa; transition: stroke 0.3s ease; }
        .notification-icon:hover svg { stroke: #14ffec; }
        .notification-badge { position: absolute; top: 0px; right: 0px; background-color: #ff3b59; color: #ffffff; border-radius: 50%; width: 18px; height: 18px; font-size: 11px; font-weight: 600; display: flex; align-items: center; justify-content: center; border: 2px solid #1a1f3c; }
        
        main { flex: 1; padding: 40px 20px; width: 100%; max-width: 900px; margin: 0 auto; }
        main>h2 { margin-bottom: 30px; color: #14ffec; font-weight: 600; text-align: center; text-shadow: 0 0 10px rgba(20, 255, 236, 0.3); }
        
        .notification-section {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            margin-bottom: 30px;
        }

        .notification-list { list-style: none; }
        
        .notification-item {
            display: flex;
            align-items: center;
            padding: 18px 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .notification-item:last-child { border-bottom: none; }

        .notification-item .icon {
            margin-right: 15px;
            font-size: 1.4rem;
            min-width: 30px;
            text-align: center;
        }
        
        .notification-item.status-approved .icon { color: #14ffec; }
        .notification-item.status-rejected .icon { color: #ff3b59; }
        .notification-item.status-resolved .icon { color: #14ffec; }

        .notification-content {
            flex: 1;
        }

        .notification-item .message {
            font-size: 0.95rem;
            color: #e0f7fa;
            display: block;
        }
        
        .notification-item .message strong {
            color: #ffffff;
            font-weight: 600;
        }

        .notification-item .meta {
            font-size: 0.75rem;
            color: #b2dfdb;
            margin-top: 4px;
            display: block;
        }
        
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            background: rgba(255,255,255,0.1);
            margin-right: 8px;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .no-notifications {
            text-align: center;
            color: #b2dfdb;
            padding: 20px 0;
            font-style: italic;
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
        <h2>My Timeline</h2>

        <section class="notification-section">
            <ul class="notification-list">
                <?php if (empty($all_notifications)): ?>
                    <li class="no-notifications">You have no new notifications.</li>
                <?php else: ?>
                    <?php foreach ($all_notifications as $notif): 
                        $status_class = strtolower($notif['status']);
                        // Determine Icon
                        $icon = '○'; // Default
                        if ($status_class == 'approved' || $status_class == 'resolved' || $status_class == 'finished') $icon = '✓';
                        if ($status_class == 'rejected') $icon = '✗';
                    ?>
                        <li class="notification-item status-<?= $status_class ?>">
                            <span class="icon"><?= $icon ?></span>
                            <div class="notification-content">
                                <span class="message">
                                    <?= $notif['message'] ?> 
                                    has been <strong><?= htmlspecialchars($notif['status']) ?></strong>.
                                </span>
                                <span class="meta">
                                    <span class="badge"><?= $notif['type'] ?></span>
                                    <?= htmlspecialchars($notif['display_date']) ?>
                                </span>
                            </div>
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