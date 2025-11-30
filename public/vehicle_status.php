<?php
session_start();
require_once(__DIR__ . '/../functions/auth.php');
require_once(__DIR__ . '/../config/db.php');
require_once(__DIR__ . '/../functions/user_requests.php'); // <-- Include our new function
checkAuth();

$update_stmt = $mysqli->prepare("UPDATE vehicle_reservations SET is_read = 1 WHERE user_id = ? AND is_read = 0");
$update_stmt->bind_param("i", $user_id);
$update_stmt->execute();
$update_stmt->close();
// --- END ---

// Now, you can run your normal SELECT query to display the statuses
$stmt = $mysqli->prepare("SELECT * FROM vehicle_reservations WHERE user_id = ? ORDER BY date_needed DESC");
// ... (rest of your page logic) ...
// Redirect admins
if ($_SESSION['role'] === 'Admin') {
    header("Location: ../admin_dashboard.php");
    exit();
}



$user_id = $_SESSION['user_id'];
$stmt = $mysqli->prepare("SELECT username, profile_image_path FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Set session variable for a default
$_SESSION['profile_image_path'] = $user['profile_image_path'] ?? 'uploads/default_avatar.png';
// Get the user's ID from their session
$user_id = $_SESSION['user_id'];

// Fetch only this user's requests
$my_requests = getMyVehicleRequests($mysqli, $user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Request Status | AUXIN</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        /* ---------- RESET & BODY (from dashboard) ---------- */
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

        /* ---------- HEADER (from dashboard) ---------- */
        header {
            background: rgba(255,255,255,0.1); backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255,255,255,0.2);
            padding: 18px 40px; display: flex; justify-content: space-between;
            align-items: center; box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }
        header h1 { color: #14ffec; letter-spacing: 1px; font-weight: 600; font-size: 1.5rem; }
        .user-info span { font-weight: 500; color: #e0f7fa; }
        .user-info a {
            text-decoration: none; color: #fff; background: #14ffec;
            padding: 8px 18px; border-radius: 30px; margin-left: 15px;
            font-weight: 600; transition: all 0.3s ease;
        }
        .user-info a:hover { background: #0d7377; transform: scale(1.05); }

        /* ---------- MAIN & TABLE STYLING ---------- */
        main {
            flex: 1; display: flex; flex-direction: column;
            align-items: center; padding: 40px 20px;
        }
        main h2 {
            color: #14ffec; text-align: center; margin-bottom: 25px;
            font-weight: 600; text-shadow: 0 0 10px rgba(20, 255, 236, 0.3);
        }
        
        .table-container {
            width: 100%; max-width: 1000px;
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            backdrop-filter: blur(10px);
            overflow: hidden; /* For the border-radius */
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px 18px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
        }
        
        th {
            background: rgba(255, 255, 255, 0.1);
            color: #14ffec;
            font-weight: 600;
        }
        
        tr:last-child td {
            border-bottom: none;
        }
        
        tr:hover td {
            background: rgba(255, 255, 255, 0.08);
        }

        .back-link {
            display: inline-block;
            margin-top: 25px; color: #14ffec;
            text-decoration: none; font-weight: 500;
        }
        .back-link:hover { text-decoration: underline; }

        /* --- STATUS BADGE STYLES (from admin panel) --- */
        .status-badge {
            padding: 4px 10px; border-radius: 10px;
            font-weight: 500; font-size: 0.9rem;
        }
        .status-Pending {
            background: rgba(255, 193, 7, 0.3); color: #ffc107;
        }
        .status-Approved {
            background: rgba(40, 167, 69, 0.3); color: #28a745;
        }
        .status-Rejected {
            background: rgba(220, 53, 69, 0.3); color: #dc3545;
        }
        .status-Completed {
            background: rgba(0, 123, 255, 0.3); color: #007bff;
        }

    </style>
</head>
<body>
    <header>
        <h1>AUXIN Equipment Portal</h1>
        <div class="user-info">
            <span>👤 <?php echo htmlspecialchars($_SESSION['username']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</span>
            <a href="login.php">Logout</a>
        </div>
    </header>

    <main>
        <h2>My Vehicle Requests</h2>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Date of Trip</th>
                        <th>Destination</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th>Assigned Vehicle</th>
                        <th>Assigned Driver</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($my_requests)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 20px;">You have not made any vehicle requests.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($my_requests as $req): ?>
                            <tr>
                                <td><?= htmlspecialchars($req['date_needed']) ?></td>
                                <td><?= htmlspecialchars($req['destination']) ?></td>
                                <td><?= htmlspecialchars($req['purpose']) ?></td>
                                <td>
                                    <span class="status-badge status-<?= htmlspecialchars($req['status']) ?>">
                                        <?= htmlspecialchars($req['status']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($req['vehicle_name'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($req['driver_name'] ?? 'N/A') ?></td>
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
</body>
</html>