<?php
session_start();
require_once(__DIR__ . '/../config/db.php');
require_once(__DIR__ . '/../functions/auth.php');
checkAuth();

// Redirect admins to their own dashboard
if ($_SESSION['role'] === 'Admin') {
    header("Location: ../admin_dashboard.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 1. Mark notifications as read (Logic from your snippet)
$update_stmt = $mysqli->prepare("UPDATE vehicle_reservations SET is_read = 1 WHERE user_id = ? AND is_read = 0");
if ($update_stmt) {
    $update_stmt->bind_param("i", $user_id);
    $update_stmt->execute();
    $update_stmt->close();
}

// 2. Fetch User Profile Info
$stmt = $mysqli->prepare("SELECT username, profile_image_path FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$_SESSION['profile_image_path'] = $user['profile_image_path'] ?? 'uploads/default_avatar.png';

// 3. Fetch Requests (Direct query to include new columns: date_return, passengers, etc.)
// We use LEFT JOIN to get the vehicle name and driver name if they have been assigned.
$sql = "SELECT vr.*, 
               v.name AS vehicle_name, 
               u.username AS driver_name 
        FROM vehicle_reservations vr
        LEFT JOIN vehicles v ON vr.assigned_vehicle_id = v.id
        LEFT JOIN users u ON vr.assigned_driver_id = u.id
        WHERE vr.user_id = ? 
        ORDER BY vr.date_needed DESC";

$stmt = $mysqli->prepare($sql);

if (!$stmt) {
    // This will print the exact database error if something is still wrong
    die("Database Error: " . $mysqli->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$my_requests = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Request Status | AUXIN</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        /* ---------- RESET & BODY ---------- */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body {
            background: linear-gradient(135deg, #1a1f3c, #0d7377, #14ffec);
            color: #fff; min-height: 100vh; display: flex; flex-direction: column;
            animation: gradientBG 10s ease infinite alternate;
            background-size: 200% 200%;
        }
        @keyframes gradientBG {
            0% { background-position: left top; }
            100% { background-position: right bottom; }
        }

        /* ---------- HEADER ---------- */
        header {
            background: rgba(255,255,255,0.1); backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255,255,255,0.2);
            padding: 18px 40px; display: flex; justify-content: space-between;
            align-items: center; box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            position: sticky; top: 0; z-index: 100;
        }
        header h1 { color: #14ffec; letter-spacing: 1px; font-weight: 600; font-size: 1.5rem; }
        .user-info span { font-weight: 500; color: #e0f7fa; margin-right: 15px; }
        .user-info a {
            text-decoration: none; color: #0a1f2f; background: #14ffec;
            padding: 8px 18px; border-radius: 30px;
            font-weight: 600; transition: all 0.3s ease;
        }
        .user-info a:hover { background: #0d7377; color: #fff; }

        /* ---------- MAIN & TABLE STYLING ---------- */
        main {
            flex: 1; display: flex; flex-direction: column;
            align-items: center; padding: 40px 20px; width: 100%;
        }
        main h2 {
            color: #14ffec; text-align: center; margin-bottom: 25px;
            font-weight: 600; text-shadow: 0 0 10px rgba(20, 255, 236, 0.3);
        }
        
        .table-container {
            width: 100%; max-width: 1200px; /* Increased width to fit new columns */
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            backdrop-filter: blur(10px);
            overflow-x: auto; /* Adds scrollbar if table is too wide */
        }
        
        table { width: 100%; border-collapse: collapse; min-width: 900px; }
        
        th, td {
            padding: 15px 15px; text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff; font-size: 0.9rem; vertical-align: top;
        }
        
        th {
            background: rgba(255, 255, 255, 0.1); color: #14ffec; font-weight: 600; white-space: nowrap;
        }
        
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: rgba(255, 255, 255, 0.08); }

        /* Specific Column Styling */
        .col-names {
            max-width: 150px; /* Limit width of names column */
            font-size: 0.85rem; color: #ccc;
            word-wrap: break-word;
        }

        .back-link {
            display: inline-block; margin-top: 25px; color: #14ffec;
            text-decoration: none; font-weight: 500;
        }
        .back-link:hover { text-decoration: underline; }

        /* --- STATUS BADGE STYLES --- */
        .status-badge {
            padding: 4px 10px; border-radius: 10px;
            font-weight: 500; font-size: 0.85rem; display: inline-block;
        }
        .status-Pending { background: rgba(255, 193, 7, 0.3); color: #ffc107; }
        .status-Approved { background: rgba(40, 167, 69, 0.3); color: #28a745; }
        .status-Rejected { background: rgba(220, 53, 69, 0.3); color: #dc3545; }
        .status-Completed { background: rgba(0, 123, 255, 0.3); color: #007bff; }

        @media (max-width: 768px) {
            header { padding: 15px 20px; flex-direction: column; gap: 10px; }
            .table-container { border-radius: 10px; }
            th, td { padding: 10px; font-size: 0.85rem; }
        }

    </style>
</head>
<body>
    <header>
        <h1>AUXIN Equipment Portal</h1>
        <div class="user-info">
            <span>👤 <?php echo htmlspecialchars($_SESSION['username']); ?></span>
            <a href="login.php">Logout</a>
        </div>
    </header>

    <main>
        <h2>My Vehicle Requests</h2>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Departure</th>
                        <th>Return</th>
                        <th>Destination</th>
                        <th>Pax</th> <th>Who will ride</th>
                        <th>Status</th>
                        <th>Vehicle</th>
                        <th>Driver</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($my_requests)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 20px;">You have not made any vehicle requests.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($my_requests as $req): ?>
                            <tr>
                                <td>
                                    <?php echo date('M d, Y', strtotime($req['date_needed'])); ?><br>
                                    <small style="color:#aaa"><?php echo date('h:i A', strtotime($req['date_needed'])); ?></small>
                                </td>
                                
                                <td>
                                    <?php echo date('M d, Y', strtotime($req['date_return'])); ?><br>
                                    <small style="color:#aaa"><?php echo date('h:i A', strtotime($req['date_return'])); ?></small>
                                </td>

                                <td><?= htmlspecialchars($req['destination']) ?></td>

                                <td style="text-align:center;"><?= htmlspecialchars($req['passengers_count']) ?></td>

                                <td class="col-names">
                                    <?= htmlspecialchars($req['passenger_names']) ?>
                                    <div style="margin-top:5px; font-size:0.8rem; color:#14ffec;">
                                        Purpose: <span style="color:#fff"><?= htmlspecialchars($req['purpose']) ?></span>
                                    </div>
                                </td>

                                <td>
                                    <span class="status-badge status-<?= htmlspecialchars($req['status']) ?>">
                                        <?= htmlspecialchars($req['status']) ?>
                                    </span>
                                </td>

                                <td><?= htmlspecialchars($req['vehicle_name'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($req['driver_name'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </main>

    <footer>
        © <span><?php echo date('Y'); ?></span> AUXIN Equipment Management System | All Rights Reserved
    </footer>
    <?php include 'auxinbot_widget.php'; ?>
</body>
</html>