<?php
session_start();
require_once(__DIR__ . '/../config/db.php'); 
require_once(__DIR__ . '/../functions/auth.php');
checkAuth();

// Redirect admins
if ($_SESSION['role'] === 'Admin') {
    header("Location: admin_dashboard.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 1. Fetch User Info
$stmt = $mysqli->prepare("SELECT username, profile_image_path FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// 2. Fetch Drivers List
$drivers_query = "SELECT username FROM users WHERE role = 'Driver'";
$drivers_result = $mysqli->query($drivers_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Vehicle | AUXIN</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        /* [ ... YOUR EXISTING CSS HERE ... ] */
        /* Paste your previous CSS here, I am adding the Alert CSS below */

        /* ---------- RESET & BODY ---------- */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        html { scroll-behavior: smooth; }
        body {
            background: linear-gradient(135deg, #1a1f3c, #0d7377, #14ffec);
            color: #fff; min-height: 100vh; display: flex; flex-direction: column;
            animation: gradientBG 10s ease infinite alternate; background-size: 200% 200%;
        }
        @keyframes gradientBG { 0% { background-position: left top; } 100% { background-position: right bottom; } }

        /* HEADER */
        header {
            background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(12px);
            padding: 15px 30px; display: flex; justify-content: space-between; align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2); position: sticky; top: 0; z-index: 100;
        }
        header h1 { color: #14ffec; font-size: 1.4rem; font-weight: 600; }
        .user-info { display: flex; align-items: center; }
        .user-info span { margin-right: 15px; font-weight: 500; }
        .user-info a.logout {
            text-decoration: none; background: #14ffec; color: #0a1f2f; padding: 8px 15px;
            border-radius: 30px; font-weight: 600; font-size: 0.9rem; transition: 0.3s;
        }
        .user-info a.logout:hover { background: #0d7377; color: #fff; }

        /* MAIN */
        main {
            flex: 1; display: flex; flex-direction: column; align-items: center;
            padding: 40px 20px; width: 100%;
        }
        .form-container {
            width: 100%; max-width: 650px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 20px; padding: 30px 35px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3); backdrop-filter: blur(10px);
        }
        .form-container h2 {
            color: #14ffec; text-align: center; margin-bottom: 25px;
            font-size: 1.6rem; text-shadow: 0 0 10px rgba(20, 255, 236, 0.3);
        }

        /* --- NEW ALERT STYLES --- */
        .alert-message {
            background: rgba(220, 53, 69, 0.2);
            border: 1px solid #dc3545;
            color: #ff8fa3;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .alert-icon { font-size: 1.2rem; }

        /* FORM ELEMENTS */
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; color: #e0f7fa; margin-bottom: 8px; font-size: 0.9rem; }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%; padding: 12px 15px; border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.2); background: rgba(255, 255, 255, 0.1);
            color: #fff; font-size: 0.95rem; transition: 0.3s;
        }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            border-color: #14ffec; box-shadow: 0 0 8px rgba(20, 255, 236, 0.3); outline: none;
        }
        .form-group textarea { min-height: 80px; resize: vertical; }
        .row-group { display: flex; gap: 15px; }
        .row-group .form-group { flex: 1; }
        .submit-btn {
            width: 100%; background: #14ffec; color: #0a192f; padding: 12px 25px;
            border-radius: 30px; font-weight: 600; border: none; cursor: pointer;
            font-size: 1rem; margin-top: 10px; transition: 0.3s;
        }
        .submit-btn:hover { background: #0d7377; color: #fff; transform: translateY(-3px); }
        .back-link { display: block; text-align: center; margin-top: 25px; color: #14ffec; text-decoration: none; font-weight: 500; }
        .back-link:hover { text-decoration: underline; }
        footer { text-align: center; padding: 20px; background: rgba(255, 255, 255, 0.1); color: #b2dfdb; margin-top: auto; border-top: 1px solid rgba(255,255,255,0.15); }
        @media (max-width: 768px) { .row-group { flex-direction: column; gap: 0; } }
    </style>
</head>
<body>
    <header>
        <h1>AUXIN Equipment Portal</h1>
        <div class="user-info">
            <span>👤 <?php echo htmlspecialchars($_SESSION['username']); ?></span>
            <a href="login.php" class="logout">Logout</a>
        </div>
    </header>

    <main>
        <div class="form-container">
            <h2>Request Vehicle Transportation</h2>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="alert-message">
                    <span class="alert-icon">⚠️</span>
                    <span><?php echo htmlspecialchars($_GET['error']); ?></span>
                </div>
            <?php endif; ?>
            
            <form action="actions/submit_vehicle_request.php" method="POST">
                
                <div class="row-group">
                    <div class="form-group">
                        <label for="date_needed">Departure Date & Time</label>
                        <input type="datetime-local" id="date_needed" name="date_needed" required>
                    </div>
                    <div class="form-group">
                        <label for="date_return">Return Date & Time</label>
                        <input type="datetime-local" id="date_return" name="date_return" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="destination">Destination</label>
                    <input type="text" id="destination" name="destination" placeholder="e.g., CHED Regional Office, Batangas" required>
                </div>

                <div class="row-group">
                    <div class="form-group">
                        <label for="passengers_count">No. of Passengers</label>
                        <input type="number" id="passengers_count" name="passengers_count" min="1" value="1" required>
                    </div>
                    <div class="form-group">
                        <label for="preferred_driver">Preferred Driver (Optional)</label>
                        <select name="preferred_driver" id="preferred_driver">
                            <option value="">-- Any Available --</option>
                            <?php 
                            $drivers_result->data_seek(0);
                            while($d = $drivers_result->fetch_assoc()) {
                                // Keep the selection if page reloads due to error
                                $selected = (isset($_GET['driver']) && $_GET['driver'] == $d['username']) ? 'selected' : '';
                                echo "<option value='".htmlspecialchars($d['username'])."' $selected>".htmlspecialchars($d['username'])."</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="passenger_names">Who will ride?</label>
                    <textarea id="passenger_names" name="passenger_names" placeholder="List names of all passengers..." required></textarea>
                </div>

                <div class="form-group">
                    <label for="purpose">Purpose of Trip</label>
                    <textarea id="purpose" name="purpose" placeholder="e.g., To submit compliance documents" required></textarea>
                </div>

                <button type="submit" class="submit-btn">Submit Request</button>
            </form>
        </div>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </main>

    <footer>
        © <span><?php echo date('Y'); ?></span> AUXIN Equipment Management System
    </footer>
</body>
</html>