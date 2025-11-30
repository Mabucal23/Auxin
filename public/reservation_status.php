<?php
session_start();
require_once(__DIR__ . '/../functions/auth.php');
require_once(__DIR__ . '/../config/db.php');
checkAuth();

$user_id = $_SESSION['user_id'];
$query = $mysqli->prepare("SELECT r.id, e.name AS equipment_name, r.date_needed, r.purpose, r.status 
                           FROM reservations r 
                           JOIN equipment e ON r.equipment_id = e.id 
                           WHERE r.user_id = ? ORDER BY r.id DESC");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();

$user_id = $_SESSION['user_id'];
$stmt = $mysqli->prepare("SELECT username, profile_image_path FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Set session variable for a default
$_SESSION['profile_image_path'] = $user['profile_image_path'] ?? 'uploads/default_avatar.png';
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Reservation Status | AUXIN</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
        body {
            background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
            color: #fff;
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            margin: 0;
            padding: 20px; /* Add padding for small screens */
        }

        .container {
            width: 100%; /* Use full width available */
            max-width: 900px;
            margin: 50px auto;
            background: rgba(255, 255, 255, 0.1);
            padding: 20px; /* Adjust padding */
            border-radius: 16px;
            backdrop-filter: blur(6px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2); /* Add subtle shadow */
        }

        h2 {
            text-align: center;
            color: #00bcd4;
            margin-bottom: 25px; /* Increase bottom margin */
            font-size: 1.8rem; /* Adjust size */
        }

        /* --- NEW: Wrapper for table to enable scrolling --- */
        .table-wrapper {
            overflow-x: auto; /* Enable horizontal scrollbar */
            margin-top: 10px; /* Add some space above table */
            border-radius: 8px; /* Optional: Round corners of scroll area */
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px; /* --- NEW: Force scrollbar if table is wider than this --- */
        }

        th,
        td {
            padding: 10px 12px; /* Adjust padding */
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1); /* Add subtle bottom border */
            white-space: nowrap; /* Prevent text wrapping */
        }

        /* Remove bottom border for last row */
        tr:last-child td {
            border-bottom: none;
        }

        th {
            background: rgba(0, 188, 212, 0.3);
            color: #e0f7fa; /* Lighter text color for header */
            font-weight: 600;
        }

        tr:nth-child(even) {
            background: rgba(255, 255, 255, 0.05);
        }
        tr:nth-child(odd) { /* Slightly different background for odd rows */
             background: rgba(255, 255, 255, 0.02);
        }

        .status {
            padding: 4px 8px; /* Adjust padding */
            border-radius: 6px; /* Adjust border-radius */
            font-weight: 500; /* Adjust font-weight */
            font-size: 0.85rem; /* Adjust font size */
            display: inline-block; /* Ensure padding works correctly */
            text-align: center;
        }

        /* Combine status backgrounds */
        .status.Pending { background: rgba(255, 193, 7, 0.3); color: #ffc107; }
        .status.Approved { background: rgba(40, 167, 69, 0.3); color: #28a745; }
        .status.Rejected { background: rgba(220, 53, 69, 0.3); color: #dc3545; }
        /* Add other statuses if needed */
        .status.Completed { background: rgba(0, 123, 255, 0.3); color: #007bff; }


        a.back {
            display: block; /* Make it block level */
            text-align: center; /* Center the link */
            margin-top: 25px; /* Increase top margin */
            text-decoration: none;
            color: #00bcd4;
            font-weight: 500;
            transition: color 0.3s;
        }
        a.back:hover {
            color: #84ffff; /* Lighter color on hover */
            text-decoration: underline;
        }

        /* --- RESPONSIVE STYLES --- */
        @media (max-width: 768px) {
            .container {
                margin: 30px auto;
                padding: 15px;
            }
            h2 {
                font-size: 1.5rem;
            }
            th, td {
                padding: 8px 10px;
                font-size: 0.9rem; /* Slightly smaller font on mobile */
            }
             .status {
                 font-size: 0.8rem;
                 padding: 3px 6px;
             }
            /* Adjust min-width if needed based on essential columns */
            table {
                 min-width: 500px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 10px; /* Less padding on very small screens */
            }
            .container {
                 margin: 20px auto;
                 padding: 15px;
            }
            h2 {
                font-size: 1.3rem;
            }
            th, td {
                padding: 6px 8px;
                font-size: 0.85rem;
            }
             .status {
                 font-size: 0.75rem;
                 padding: 2px 5px;
             }
             table {
                 min-width: 400px; /* Further reduce min-width if acceptable */
             }
             a.back {
                 font-size: 0.9rem;
             }
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>Your Reservation Status</h2>
        <table>
            <tr>
                <th>#</th>
                <th>Equipment</th>
                <th>Date Needed</th>
                <th>Purpose</th>
                <th>Status</th>
            </tr>
            <?php
            if ($result->num_rows > 0) {
                $i = 1;
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>
                        <td>{$i}</td>
                        <td>{$row['equipment_name']}</td>
                        <td>{$row['date_needed']}</td>
                        <td>{$row['purpose']}</td>
                        <td><span class='status {$row['status']}'>{$row['status']}</span></td>
                      </tr>";
                    $i++;
                }
            } else {
                echo "<tr><td colspan='5' style='text-align:center;'>No reservations yet.</td></tr>";
            }
            ?>
        </table>
        <a href="dashboard.php" class="back">← Back to Dashboard</a>
    </div>
</body>

</html>