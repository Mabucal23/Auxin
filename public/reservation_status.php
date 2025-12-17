<?php
session_start();
require_once(__DIR__ . '/../functions/auth.php');
require_once(__DIR__ . '/../config/db.php');
checkAuth();

$user_id = $_SESSION['user_id'];

// 1. UPDATE: Fetch User Info (Profile Pic)
$stmt = $mysqli->prepare("SELECT username, profile_image_path FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
$_SESSION['profile_image_path'] = $user['profile_image_path'] ?? 'uploads/default_avatar.png';

// 2. UPDATE: Fetch Reservations with NEW fields (date_return, urgency_level)
$query = $mysqli->prepare("SELECT 
                            r.id, 
                            e.name AS equipment_name, 
                            r.date_needed, 
                            r.date_return, 
                            r.purpose, 
                            r.status, 
                            r.urgency_level 
                           FROM reservations r 
                           JOIN equipment e ON r.equipment_id = e.id 
                           WHERE r.user_id = ? 
                           ORDER BY r.id DESC");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservation Status | AUXIN</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        /* --- GLOBAL STYLES --- */
        body {
            background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
            color: #fff; font-family: 'Poppins', sans-serif;
            min-height: 100vh; margin: 0; padding: 20px;
        }

        .container {
            width: 100%; max-width: 1100px; /* Wider container for more columns */
            margin: 40px auto;
            background: rgba(255, 255, 255, 0.1);
            padding: 30px; border-radius: 16px;
            backdrop-filter: blur(8px);
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.1);
        }

        h2 { text-align: center; color: #00bcd4; margin-bottom: 25px; font-size: 1.8rem; }

        /* --- TABLE STYLES --- */
        .table-wrapper { overflow-x: auto; border-radius: 8px; }
        
        table { width: 100%; border-collapse: collapse; min-width: 800px; }

        th, td {
            padding: 15px; text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            white-space: nowrap; font-size: 0.95rem;
        }

        th { background: rgba(0, 188, 212, 0.2); color: #14ffec; font-weight: 600; }
        tr:last-child td { border-bottom: none; }
        tr:hover { background: rgba(255, 255, 255, 0.05); }

        /* --- STATUS BADGES --- */
        .status-badge {
            padding: 5px 10px; border-radius: 15px;
            font-size: 0.8rem; font-weight: 600; text-transform: uppercase;
            display: inline-block;
        }
        .status-Pending { background: rgba(255, 193, 7, 0.2); color: #ffc107; border: 1px solid #ffc107; }
        .status-Approved { background: rgba(40, 167, 69, 0.2); color: #2ecc71; border: 1px solid #2ecc71; }
        .status-Rejected { background: rgba(220, 53, 69, 0.2); color: #ff6b6b; border: 1px solid #ff6b6b; }
        .status-Completed { background: rgba(0, 123, 255, 0.2); color: #007bff; border: 1px solid #007bff; }

        /* --- URGENCY COLORS --- */
        .urgency-Low { color: #81c784; }
        .urgency-Normal { color: #fff; }
        .urgency-High { color: #ffb74d; font-weight: bold; }
        .urgency-Urgent { color: #ff5252; font-weight: bold; text-decoration: underline; }

        a.back {
            display: block; text-align: center; margin-top: 25px;
            text-decoration: none; color: #00bcd4; font-weight: 500;
        }
        a.back:hover { text-decoration: underline; color: #fff; }

        @media (max-width: 768px) {
            .container { padding: 15px; margin: 20px auto; }
            th, td { padding: 10px; font-size: 0.85rem; }
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>Your Reservation Status</h2>
        
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th width="5%">#</th>
                        <th width="20%">Equipment</th>
                        <th width="15%">Borrowed Date</th>
                        <th width="15%">Return Date</th>
                        <th width="10%">Urgency</th>
                        <th width="20%">Status</th>
                        <th width="15%">Purpose</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows > 0) {
                        $i = 1;
                        while ($row = $result->fetch_assoc()) {
                            // Format Dates nicely (e.g., Oct 25, 2023)
                            $date_start = date('M d, Y', strtotime($row['date_needed']));
                            // Check if return date exists
                            $date_end = !empty($row['date_return']) ? date('M d, Y', strtotime($row['date_return'])) : '-';
                            
                            // Default urgency if empty
                            $urgency = !empty($row['urgency_level']) ? $row['urgency_level'] : 'Normal';

                            echo "<tr>
                                <td>{$i}</td>
                                <td><strong>" . htmlspecialchars($row['equipment_name']) . "</strong></td>
                                <td>{$date_start}</td>
                                <td>{$date_end}</td>
                                <td class='urgency-{$urgency}'>" . htmlspecialchars($urgency) . "</td>
                                <td>
                                    <span class='status-badge status-{$row['status']}'>{$row['status']}</span>";
                                    
                                    // ALERT LOGIC: If Rejected, show a small hint
                                    if($row['status'] == 'Rejected') {
                                        echo "<div style='font-size:0.75rem; color:#ff6b6b; margin-top:4px;'>Item unavailable/Denied</div>";
                                    }
                                    
                            echo "</td>
                                <td style='font-size:0.85rem; color:#ccc;'>" . htmlspecialchars($row['purpose']) . "</td>
                              </tr>";
                            $i++;
                        }
                    } else {
                        echo "<tr><td colspan='7' style='text-align:center; padding: 30px;'>No reservations found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <a href="dashboard.php" class="back">← Back to Dashboard</a>
    </div>
    <?php include 'auxinbot_widget.php'; ?>
</body>
</html>