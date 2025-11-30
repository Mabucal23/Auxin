<?php
session_start();
require_once(__DIR__ . '/../functions/auth.php');
checkAuth();

// Redirect admins to their own dashboard
if ($_SESSION['role'] === 'Admin') {
    header("Location: admin_dashboard.php");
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
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Vehicle | AUXIN</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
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
        padding: 0; /* --- REMOVED body padding --- */
    }
    @keyframes gradientBG {
        0% { background-position: left top; }
        100% { background-position: right bottom; }
    }

    /* ---------- HEADER ---------- */
    header {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(12px);
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        padding: 15px 30px; /* --- ADJUSTED padding --- */
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        width: 100%; /* --- ADDED width --- */
        position: sticky; /* --- ADDED sticky header --- */
        top: 0;
        z-index: 100;
    }
    header h1 {
        color: #14ffec;
        letter-spacing: 1px;
        font-weight: 600;
        font-size: 1.4rem; /* --- ADJUSTED size --- */
    }
    .user-info {
        display: flex; /* Ensure items align */
        align-items: center;
    }
    /* --- Styles for user info elements (copied from profile page for consistency) --- */
    .header-profile-pic {
        width: 35px; height: 35px; border-radius: 50%;
        object-fit: cover; margin-right: 8px; vertical-align: middle;
    }
    .user-info-greeting {
        display: inline-block; vertical-align: middle;
        font-weight: 500; color: #e0f7fa;
        margin-right: 15px; /* Add space before links */
    }
    .user-info a.nav-link { /* Use nav-link class from profile for consistency */
        text-decoration: none; color: #14ffec; background: rgba(255, 255, 255, 0.1);
        padding: 8px 15px; border-radius: 30px; margin-left: 10px;
        font-weight: 500; transition: all 0.3s ease; border: 1px solid rgba(255, 255, 255, 0.2);
        font-size: 0.9rem; /* --- ADJUSTED size --- */
    }
    .user-info a.nav-link:hover { background: rgba(255, 255, 255, 0.2); transform: scale(1.05); }
    .user-info a.nav-link.logout {
        background: #14ffec; color: #0a1f2f; font-weight: 600; border: none;
    }
    .user-info a.nav-link.logout:hover { background: #0d7377; color: #fff; }


    /* ---------- MAIN & FORM STYLING ---------- */
    main {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 40px 20px; /* Main padding */
        width: 100%; /* Ensure main takes full width */
    }
    .form-container {
        width: 100%;
        max-width: 600px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 20px;
        padding: 30px 35px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        backdrop-filter: blur(10px);
    }
    .form-container h2 {
        color: #14ffec;
        text-align: center;
        margin-bottom: 25px;
        font-weight: 600;
        font-size: 1.6rem; /* --- ADJUSTED size --- */
        text-shadow: 0 0 10px rgba(20, 255, 236, 0.3);
    }
    .form-group {
        margin-bottom: 20px;
    }
    .form-group label {
        display: block;
        font-weight: 500;
        color: #e0f7fa;
        margin-bottom: 8px;
        font-size: 0.9rem; /* --- ADJUSTED size --- */
    }
    .form-group input,
    .form-group textarea,
    .form-group select {
        width: 100%;
        padding: 12px 15px;
        border-radius: 10px;
        border: 1px solid rgba(255, 255, 255, 0.2);
        background: rgba(255, 255, 255, 0.1);
        color: #fff;
        font-family: 'Poppins', sans-serif;
        font-size: 0.95rem; /* --- ADJUSTED size --- */
        transition: border-color 0.3s, box-shadow 0.3s; /* --- ADDED transition --- */
    }
     .form-group input:focus,
     .form-group textarea:focus,
     .form-group select:focus {
         border-color: #14ffec; /* Highlight on focus */
         box-shadow: 0 0 8px rgba(20, 255, 236, 0.3);
         outline: none;
     }

    .form-group input::placeholder,
    .form-group textarea::placeholder {
        color: #aaa;
    }
    .form-group textarea {
        min-height: 100px; /* --- ADJUSTED height --- */
        resize: vertical;
    }
    .form-group input[type="datetime-local"]::-webkit-calendar-picker-indicator {
        filter: invert(1);
    }

    .submit-btn {
        display: inline-block;
        width: 100%;
        text-decoration: none;
        background: #14ffec;
        color: #0a192f;
        padding: 12px 25px; /* --- ADJUSTED padding --- */
        border-radius: 30px;
        font-weight: 600;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        font-size: 1rem;
        margin-top: 10px;
    }
    .submit-btn:hover {
        background: #0d7377;
        color: #fff;
        transform: translateY(-3px);
        box-shadow: 0 0 10px #14ffec;
    }

    .back-link {
        display: block; /* --- CHANGED to block --- */
        text-align: center; /* --- ADDED centering --- */
        margin-top: 25px;
        color: #14ffec;
        text-decoration: none;
        font-weight: 500;
    }
    .back-link:hover {
        text-decoration: underline;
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
        margin-top: auto; /* Push footer down */
    }
    footer span {
        color: #14ffec;
    }

    /* --- RESPONSIVE STYLES --- */
    @media (max-width: 768px) {
        header {
            padding: 10px 15px; /* Less padding */
            flex-wrap: wrap; /* Allow wrapping if needed */
            justify-content: center; /* Center items if they wrap */
        }
        header h1 {
            font-size: 1.2rem; /* Smaller logo */
            margin-bottom: 5px; /* Add space below logo if wrapped */
            width: 100%; /* Take full width if wrapped */
            text-align: center;
        }
        .user-info {
            justify-content: center; /* Center user info if wrapped */
            width: 100%;
        }
        .user-info-greeting {
            display: none; /* Hide greeting text */
        }
         .user-info a.nav-link {
             padding: 6px 12px;
             font-size: 0.85rem;
             margin-left: 8px;
         }

        main {
            padding: 30px 15px; /* Less padding */
        }
        .form-container {
            padding: 20px 25px; /* Less padding */
        }
        .form-container h2 {
            font-size: 1.4rem; /* Smaller heading */
        }
        .form-group label {
            font-size: 0.85rem;
        }
        .form-group input,
        .form-group textarea,
        .form-group select {
            padding: 10px 12px;
            font-size: 0.9rem;
        }
        .submit-btn {
            padding: 10px 20px;
            font-size: 0.95rem;
        }
    }

     @media (max-width: 480px) {
         header {
             padding: 10px;
         }
         header h1 {
             font-size: 1.1rem;
         }
         .user-info {
             gap: 8px; /* Reduce gap */
         }
         .user-info a.nav-link {
             padding: 5px 10px;
             font-size: 0.8rem;
             margin-left: 5px;
         }
         .header-profile-pic {
             width: 30px; height: 30px;
         }

         main {
             padding: 20px 10px;
         }
         .form-container {
             padding: 15px 20px;
         }
         .form-container h2 {
             font-size: 1.3rem;
             margin-bottom: 20px;
         }
         .form-group {
             margin-bottom: 15px;
         }
         .back-link {
             font-size: 0.9rem;
         }
         footer {
             font-size: 0.8rem;
         }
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
        <div class="form-container">
            <h2>Request Vehicle Transportation</h2>
            
            <form action="actions/submit_vehicle_request.php" method="POST">
                
                <div class="form-group">
                    <label for="date_needed">Date and Time of Trip</label>
                    <input type="datetime-local" id="date_needed" name="date_needed" required>
                </div>

                <div class="form-group">
                    <label for="destination">Destination</label>
                    <input type="text" id="destination" name="destination" placeholder="e.g., CHED Regional Office, Batangas" required>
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
        © <span><?php echo date('Y'); ?></span> AUXIN Equipment Management System | All Rights Reserved
    </footer>
</body>
</html>