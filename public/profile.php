<?php
session_start();
require_once(__DIR__ . '/../functions/auth.php');
require_once(__DIR__ . '/../config/db.php'); // <-- ADDED: Need DB connection
checkAuth();

// Redirect admins
if ($_SESSION['role'] === 'Admin') {
    header("Location: admin_dashboard.php");
    exit();

}


// --- NEW: Get current user data ---
// We need to fetch the user's current data, including the new image path
$user_id = $_SESSION['user_id'];
$stmt = $mysqli->prepare("SELECT username, profile_image_path FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Set a default picture if one isn't set
$profile_pic = $user['profile_image_path'] ?? 'uploads/default_avatar.png'; // <-- We'll use a default
// Also update the session variable for the header
$_SESSION['profile_image_path'] = $profile_pic;


// Check for success/error messages from the session
$message = $_SESSION['message'] ?? null;
$message_type = $_SESSION['message_type'] ?? 'error';
unset($_SESSION['message']);
unset($_SESSION['message_type']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | AUXIN</title>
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
        padding: 0; /* Remove body padding, apply to main */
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
        padding: 15px 30px; /* Adjusted padding */
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        width: 100%;
        position: sticky; /* Sticky header */
        top: 0;
        z-index: 100;
    }
    header h1 {
        color: #14ffec;
        letter-spacing: 1px;
        font-weight: 600;
        font-size: 1.4rem; /* Adjusted size */
    }
    .user-info {
        display: flex;
        align-items: center;
        gap: 8px; /* Add gap for spacing */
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
    .user-info a.nav-link { /* Use consistent nav-link class */
        text-decoration: none; color: #14ffec; background: rgba(255, 255, 255, 0.1);
        padding: 8px 15px; border-radius: 30px; margin-left: 5px; /* Reduced margin */
        font-weight: 500; transition: all 0.3s ease; border: 1px solid rgba(255, 255, 255, 0.2);
        font-size: 0.9rem; /* Adjusted size */
        white-space: nowrap; /* Prevent wrapping */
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
        width: 100%;
    }
    .form-container {
        width: 100%;
        max-width: 500px; /* Keep max-width for larger screens */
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
        font-size: 1.5rem; /* Adjusted size */
        text-shadow: 0 0 10px rgba(20, 255, 236, 0.3);
    }
    .form-group {
        margin-bottom: 18px; /* Slightly reduced margin */
    }
    .form-group label {
        display: block;
        font-weight: 500;
        color: #e0f7fa;
        margin-bottom: 6px; /* Adjusted margin */
        font-size: 0.9rem; /* Adjusted size */
    }
    .form-group input { /* Combined input styles */
        width: 100%;
        padding: 10px 14px; /* Adjusted padding */
        border-radius: 8px; /* Adjusted radius */
        border: 1px solid rgba(255, 255, 255, 0.2);
        background: rgba(255, 255, 255, 0.1);
        color: #fff;
        font-family: 'Poppins', sans-serif;
        font-size: 0.95rem; /* Adjusted size */
        transition: border-color 0.3s, box-shadow 0.3s;
    }
     .form-group input:focus {
         border-color: #14ffec;
         box-shadow: 0 0 8px rgba(20, 255, 236, 0.3);
         outline: none;
     }

    .submit-btn {
        display: inline-block;
        width: 100%;
        text-decoration: none;
        background: #14ffec;
        color: #0a1f2f;
        padding: 12px 25px; /* Adjusted padding */
        border-radius: 30px;
        font-weight: 600;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        font-size: 0.95rem; /* Adjusted size */
        margin-top: 15px; /* Adjusted margin */
    }
    .submit-btn:hover {
        background: #0d7377;
        color: #fff;
        transform: translateY(-3px);
        box-shadow: 0 0 10px #14ffec;
    }

    .back-link {
        display: block; /* Make block */
        text-align: center; /* Center link */
        margin-top: 25px;
        color: #14ffec;
        text-decoration: none;
        font-weight: 500;
        font-size: 0.9rem; /* Adjusted size */
    }
    .back-link:hover {
        text-decoration: underline;
    }

    /* --- ALERT/MESSAGE STYLES --- */
    .alert {
        padding: 12px; /* Adjusted padding */
        border-radius: 8px; /* Adjusted radius */
        margin-bottom: 18px; /* Adjusted margin */
        font-weight: 500;
        border: 1px solid transparent;
        font-size: 0.9rem; /* Adjusted size */
    }
    .alert.success {
        background-color: rgba(40, 167, 69, 0.3);
        border-color: rgba(40, 167, 69, 0.5);
        color: #28a745;
    }
    .alert.error {
        background-color: rgba(220, 53, 69, 0.3);
        border-color: rgba(220, 53, 69, 0.5);
        color: #dc3545;
    }

    /* --- PROFILE PICTURE STYLES --- */
    .profile-picture-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        margin-bottom: 25px; /* Adjusted margin */
    }
    .profile-picture {
        width: 100px; /* Adjusted size */
        height: 100px; /* Adjusted size */
        border-radius: 50%;
        border: 3px solid rgba(255, 255, 255, 0.2); /* Adjusted border */
        object-fit: cover;
        margin-bottom: 15px;
    }
    .form-group input[type="file"] {
        padding: 8px; /* Adjusted padding */
        font-size: 0.85rem; /* Adjusted size */
    }
     /* Style the file input button */
    .form-group input[type="file"]::-webkit-file-upload-button {
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        color: #e0f7fa;
        padding: 6px 12px;
        border-radius: 6px;
        cursor: pointer;
        transition: background 0.3s;
        margin-right: 10px;
    }
    .form-group input[type="file"]::-webkit-file-upload-button:hover {
         background: rgba(255, 255, 255, 0.2);
    }


    /* --- Horizontal Rule --- */
    hr {
        border: none;
        height: 1px;
        background-color: rgba(255, 255, 255, 0.1);
        margin: 30px 0;
    }


    /* ---------- FOOTER ---------- */
    footer {
        text-align: center;
        padding: 15px; /* Adjusted padding */
        background: rgba(255, 255, 255, 0.1);
        color: #b2dfdb;
        font-size: 0.85rem; /* Adjusted size */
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
            padding: 10px 15px;
            flex-wrap: wrap;
            justify-content: center;
        }
        header h1 {
            font-size: 1.2rem;
            margin-bottom: 8px; /* Space below title when wrapped */
            width: 100%;
            text-align: center;
        }
        .user-info {
            justify-content: center;
            width: 100%;
            gap: 5px; /* Reduce gap */
        }
        .user-info-greeting {
            display: none; /* Hide greeting */
        }
         .user-info a.nav-link {
             padding: 6px 12px;
             font-size: 0.8rem; /* Smaller links */
             margin-left: 5px;
         }
        .header-profile-pic {
             width: 30px; height: 30px;
         }

        main {
            padding: 30px 15px; /* Less padding */
        }
        .form-container {
            padding: 20px 25px;
        }
        .form-container h2 {
            font-size: 1.4rem;
        }
        .profile-picture {
            width: 90px; height: 90px;
        }
         .form-group label { font-size: 0.85rem; }
         .form-group input, .form-group input[type="file"] { font-size: 0.9rem; }
         .submit-btn { padding: 10px 20px; font-size: 0.9rem; }
    }

     @media (max-width: 480px) {
         header { padding: 10px; }
         header h1 { font-size: 1.1rem; }
          .user-info a.nav-link { padding: 5px 10px; font-size: 0.75rem; }

         main { padding: 20px 10px; }
         .form-container { padding: 15px 20px; }
         .form-container h2 { font-size: 1.3rem; margin-bottom: 20px; }
         .profile-picture { width: 80px; height: 80px; }
         .form-group { margin-bottom: 15px; }
         .form-group label { font-size: 0.8rem; }
         .back-link { font-size: 0.85rem; margin-top: 20px;}
         footer { font-size: 0.75rem; padding: 10px; }
     }

</style>
</head>
<body>
    <header>
        <h1>AUXIN Equipment Portal</h1>
        <div class="user-info">
            <img src="<?= htmlspecialchars($_SESSION['profile_image_path']) ?>" alt="Profile" class="header-profile-pic">
            <span class="user-info-greeting"><?= htmlspecialchars($user['username']); ?></span>
            
            <a href="profile.php" class="nav-link">My Profile</a>
            <a href="login.php" class="nav-link logout">Logout</a>
        </div>
    </header>

    <main>
        <div class="form-container">
            <?php if ($message): ?>
                <div class="alert <?= $message_type === 'success' ? 'success' : 'error' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <div class="profile-picture-container">
                <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Profile Picture" class="profile-picture">
            </div>
            <form action="actions/upload_picture.php" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="profile_pic">Update Profile Picture</label>
                    <input type="file" id="profile_pic" name="profile_pic" accept="image/png, image/jpeg, image/gif" required>
                </div>
                <button type="submit" class="submit-btn" style="margin-top: 0;">Upload Picture</button>
            </form>
            
            <hr style="border: 1px solid rgba(255,255,255,0.1); margin: 30px 0;">

            <h2>Change Password</h2>
            <form id="passwordForm" action="actions/change_password.php" method="POST">
                <div class="form-group">
                    <label for="old_password">Current Password</label>
                    <input type="password" id="old_password" name="old_password" required>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" minlength="8" required>
                </div>
                <div class="form-group">
                    <label for="confirm_new_password">Confirm New Password</label>
                    <input type="password" id="confirm_new_password" name="confirm_new_password" minlength="8" required>
                </div>
                <button type="submit" class="submit-btn">Update Password</button>
            </form>
        </div>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </main>

    <footer>
        © <span><?php echo date('Y'); ?></span> AUXIN Equipment Management System | All Rights Reserved
    </footer>
                <?php include 'auxinbot_widget.php'; ?>
    </body>
</html>