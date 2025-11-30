<?php
session_start();
require_once(__DIR__ . '/../functions/auth.php'); // Auth functions
require_once(__DIR__ . '/../config/db.php');    // Database connection
checkAuth(); // Ensures the user is logged in

// Get the logged-in user's ID from the session
$user_id = $_SESSION['user_id'];

// Prepare and execute a query to get all tickets for THIS user
// UPDATED: Select the new 'user_confirmed' column
$query = $mysqli->prepare("SELECT id, subject, description, status, created_at, user_confirmed
                          FROM tickets 
                          WHERE user_id = ? 
                          ORDER BY id DESC");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();

// --- Get user info for header ---
$stmt = $mysqli->prepare("SELECT username, profile_image_path FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Set session variable for a default
$_SESSION['profile_image_path'] = $user['profile_image_path'] ?? 'uploads/default_avatar.png';

// Check for feedback messages from Part 2
$success_msg = $_SESSION['feedback_success'] ?? null;
$error_msg = $_SESSION['feedback_error'] ?? null;
unset($_SESSION['feedback_success'], $_SESSION['feedback_error']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Maintenance Status | AUXIN</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
    /* ========== FIXED DESIGN (Matches your other pages) ========== */
    
    /* ---------- RESET & BODY ---------- */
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
        background: linear-gradient(135deg, #1a1f3c, #0d7377, #14ffec);
        color: #fff;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        animation: gradientBG 10s ease infinite alternate;
        background-size: 200% 200%;
        padding: 0;
    }
    @keyframes gradientBG {
        0% { background-position: left top; }
        100% { background-position: right bottom; }
    }

    /* ---------- HEADER (Consistent) ---------- */
    header {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(12px);
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        padding: 15px 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        width: 100%;
        position: sticky;
        top: 0;
        z-index: 100;
    }
    header h1 {
        color: #14ffec;
        letter-spacing: 1px;
        font-weight: 600;
        font-size: 1.4rem;
    }
    .user-info {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .header-profile-pic {
        width: 35px; height: 35px; border-radius: 50%;
        object-fit: cover; vertical-align: middle;
    }
    .user-info-greeting {
        display: inline-block; vertical-align: middle;
        font-weight: 500; color: #e0f7fa;
        margin-right: 15px;
    }
    .user-info a.nav-link {
        text-decoration: none; color: #14ffec; background: rgba(255, 255, 255, 0.1);
        padding: 8px 15px; border-radius: 30px; margin-left: 5px;
        font-weight: 500; transition: all 0.3s ease; border: 1px solid rgba(255, 255, 255, 0.2);
        font-size: 0.9rem; white-space: nowrap;
    }
    .user-info a.nav-link:hover { background: rgba(255, 255, 255, 0.2); transform: scale(1.05); }
    .user-info a.nav-link.logout {
        background: #14ffec; color: #0a1f2f; font-weight: 600; border: none;
    }
    .user-info a.nav-link.logout:hover { background: #0d7377; color: #fff; }

    /* ---------- MAIN & TABLE STYLING (Consistent) ---------- */
    main {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 40px 20px;
        width: 100%;
    }
    .container {
        width: 100%;
        max-width: 900px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 20px;
        padding: 30px 35px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        backdrop-filter: blur(10px);
    }
    h2 {
        text-align: center;
        color: #14ffec;
        margin-bottom: 25px;
        font-weight: 600;
        font-size: 1.6rem;
        text-shadow: 0 0 10px rgba(20, 255, 236, 0.3);
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }
    th, td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    }
    th {
        color: #14ffec;
        background: rgba(20, 255, 236, 0.1);
        font-weight: 600;
    }
    tr:hover td {
        background: rgba(255, 255, 255, 0.08);
    }
    a.back {
        display: block; text-align: center;
        margin-top: 25px; color: #14ffec;
        text-decoration: none; font-weight: 500;
        font-size: 0.9rem;
    }
    a.back:hover {
        text-decoration: underline;
    }

    /* --- Status Badge Styles (Consistent) --- */
    .status {
        padding: 5px 12px;
        border-radius: 30px;
        font-weight: 500;
        font-size: 0.85rem;
        white-space: nowrap;
    }
    .status.Pending {
        background: rgba(255, 193, 7, 0.3); 
        color: #ffc107;
    }
    .status.Ongoing {
        background: rgba(0, 123, 255, 0.3); 
        color: #007bff;
    }
    .status.Finished {
        background: rgba(40, 167, 69, 0.3); 
        color: #28a745;
    }
    /* NEW: Confirmed/Rejected Statuses */
    .status.Confirmed {
        background: rgba(20, 255, 236, 0.3); 
        color: #14ffec;
    }
    .status.Rejected {
        background: rgba(220, 53, 69, 0.3); 
        color: #dc3545;
    }
    
    .description-cell {
        max-width: 250px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        font-size: 0.9rem;
        color: #eee;
    }
    td:first-child { font-weight: 600; color: #14ffec; }

    /* ---------- NEW: Feedback Button Styles ---------- */
    .feedback-btn {
        text-decoration: none;
        color: #fff;
        padding: 5px 10px;
        border-radius: 6px;
        font-size: 0.85rem;
        font-weight: 500;
        margin: 0 2px;
        transition: 0.2s ease;
        cursor: pointer;
        border: none;
        display: inline-block;
        white-space: nowrap;
    }
    .btn-confirm {
        background: #28a745;
    }
    .btn-confirm:hover {
        background: #218838;
    }
    .btn-reject {
        background: #dc3545;
    }
    .btn-reject:hover {
        background: #c82333;
    }
    
    /* --- Alert Messages --- */
    .alert {
        padding: 15px; margin-bottom: 20px; border-radius: 8px;
        border: 1px solid transparent; font-weight: 500;
        font-size: 0.9rem; text-align: center;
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

    /* ---------- FOOTER (Consistent) ---------- */
    footer {
        text-align: center; padding: 15px; background: rgba(255,255,255,0.1);
        color: #b2dfdb; font-size: 0.85rem; letter-spacing: 0.5px;
        backdrop-filter: blur(10px); border-top: 1px solid rgba(255,255,255,0.15);
        margin-top: auto;
    }
    footer span { color: #14ffec; }
</style>
</head>
<body>

    <header>
        <h1>AUXIN Equipment Portal</h1>
        <div class="user-info">
            <img src="<?= htmlspecialchars($_SESSION['profile_image_path']) ?>" alt="Profile" class="header-profile-pic">
            <span class="user-info-greeting"><?= htmlspecialchars($user['username']); ?></span>
            
            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <a href="logout.php" class="nav-link logout">Logout</a>
        </div>
    </header>

<main>
    <div class="container">
        <h2>Your Maintenance Ticket Status</h2>

        <?php if ($success_msg): ?>
            <p class="alert alert-success"><?= $success_msg ?></p>
        <?php elseif ($error_msg): ?>
            <p class="alert alert-error"><?= $error_msg ?></p>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>Ticket ID</th>
                    <th>Subject</th>
                    <th>Description</th>
                    <th>Date Submitted</th>
                    <th>Status</th>
                    <th>Feedback</th> </tr>
            </thead>
            <tbody>
                <?php
                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $id = $row['id'];
                        $subject = htmlspecialchars($row['subject']);
                        $description = htmlspecialchars($row['description']);
                        $created_at = htmlspecialchars($row['created_at']);
                        $status = htmlspecialchars($row['status']);
                        $user_confirmed = $row['user_confirmed']; // NEW VARIABLE
                        
                        echo "<tr>
                                <td>{$id}</td>
                                <td>{$subject}</td>
                                <td class='description-cell' title='{$description}'>{$description}</td>
                                <td>{$created_at}</td>
                                <td><span class='status {$status}'>{$status}</span></td>";
                        
                        // --- NEW LOGIC FOR FEEDBACK COLUMN ---
                        echo "<td>";
                        if ($status == 'Finished' && $user_confirmed == 0) {
                            // Job is 'Finished' but user hasn't responded yet. Show buttons.
                            echo "<a href='actions/submit_feedback.php?id={$id}&action=yes' class='feedback-btn btn-confirm' onclick='return confirm(\"Confirm this job is complete?\")'>✔ Yes, Fixed</a>";
                            echo "<a href='actions/submit_feedback.php?id={$id}&action=no' class='feedback-btn btn-reject' onclick='return confirm(\"Report this job as not fixed?\")'>✖ No, Still Broken</a>";
                        
                        } elseif ($user_confirmed == 1) {
                            // User confirmed it's fixed
                            echo "<span class='status Confirmed'>Confirmed</span>";
                        
                        } elseif ($user_confirmed == 2) {
                            // User rejected it
                            echo "<span class='status Rejected'>Rejected</span>";
                        
                        } else {
                            // Status is 'Pending' or 'Ongoing'
                            echo "N/A";
                        }
                        echo "</td>";
                        // --- END OF NEW LOGIC ---

                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6' style='text-align:center;'>You have not submitted any maintenance tickets.</td></tr>";
                }
                $query->close();
                ?>
            </tbody>
        </table>
        <a href="dashboard.php" class="back">← Back to Dashboard</a>
    </div>
</main>

<footer>
    © <span><?php echo date('Y'); ?></span> AUXIN Equipment Management System | All Rights Reserved
</footer>

</body>
</html>