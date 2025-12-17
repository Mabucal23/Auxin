<?php
session_start();
require_once(__DIR__ . '/../functions/auth.php');
require_once(__DIR__ . '/../config/db.php');
checkAuth();

$success = false; // Initialize success variable

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $subject = $_POST['subject'];
    $description = $_POST['description'];
    $user_id = $_SESSION['user_id'];

    $stmt = $mysqli->prepare("INSERT INTO tickets (user_id, subject, description, status) VALUES (?, ?, ?, 'Pending')");
    $stmt->bind_param("iss", $user_id, $subject, $description);
    $stmt->execute();
    $success = true; // Set to true on successful submission
}

// --- Get user info for header ---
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
    <title>Maintenance Ticket | AUXIN</title>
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
            background: linear-gradient(135deg, #1a1f3c, #0d7377, #14ffec); /* Use user dashboard gradient */
            color: #fff;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            animation: gradientBG 10s ease infinite alternate; /* Use user dashboard animation */
            background-size: 200% 200%;
            padding: 0; /* Apply padding to main */
        }
        @keyframes gradientBG { /* Use user dashboard animation */
            0% { background-position: left top; }
            100% { background-position: right bottom; }
        }


        /* ---------- HEADER (Consistent with other user pages) ---------- */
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
        .header-profile-pic { /* Assuming you add profile pic here too */
            width: 35px; height: 35px; border-radius: 50%;
            object-fit: cover; vertical-align: middle;
        }
        .user-info-greeting {
            display: inline-block; vertical-align: middle;
            font-weight: 500; color: #e0f7fa;
            margin-right: 15px;
        }
        .user-info a.nav-link { /* Consistent link style */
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

        /* ---------- MAIN & FORM STYLING ---------- */
        main {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 40px 20px;
            width: 100%;
        }
        .container { /* Renamed from auth-box for clarity */
            width: 100%;
            max-width: 600px;
            background: rgba(255, 255, 255, 0.12); /* Use user dashboard style */
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 20px;
            padding: 30px 35px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
        }
        .container h2 {
            color: #14ffec; /* Use user dashboard style */
            text-align: center;
            margin-bottom: 25px;
            font-weight: 600;
            font-size: 1.6rem;
            text-shadow: 0 0 10px rgba(20, 255, 236, 0.3);
        }
        form {
            display: flex;
            flex-direction: column;
            gap: 18px; /* Slightly increased gap */
            margin-top: 10px; /* Reduced top margin */
        }
        .form-group { /* Added form-group for structure */
            display: flex;
            flex-direction: column;
        }
        label { /* Added label style */
            display: block; font-weight: 500; color: #e0f7fa;
            margin-bottom: 6px; font-size: 0.9rem;
        }
        input,
        textarea {
            padding: 12px 15px; /* Consistent padding */
            border-radius: 10px; /* Consistent radius */
            border: 1px solid rgba(255, 255, 255, 0.2); /* Consistent border */
            background: rgba(255, 255, 255, 0.1); /* Consistent background */
            color: #fff; /* Consistent text color */
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem; /* Consistent font size */
            outline: none;
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        input:focus,
        textarea:focus { /* Consistent focus style */
            border-color: #14ffec;
            box-shadow: 0 0 8px rgba(20, 255, 236, 0.3);
        }
        input::placeholder,
        textarea::placeholder { /* Consistent placeholder */
            color: #aaa;
        }
        textarea {
            min-height: 100px; /* Adjusted height */
            resize: vertical;
        }

        button { /* Consistent button style */
            display: inline-block; width: 100%;
            text-decoration: none; background: #14ffec;
            color: #0a1f2f; padding: 12px 25px;
            border-radius: 30px; font-weight: 600;
            transition: all 0.3s ease; border: none;
            cursor: pointer; font-size: 1rem; margin-top: 10px;
        }
        button:hover {
            background: #0d7377; color: #fff;
            transform: translateY(-3px); box-shadow: 0 0 10px #14ffec;
        }

        a.back { /* Consistent back link */
            display: block; text-align: center;
            margin-top: 25px; color: #14ffec;
            text-decoration: none; font-weight: 500;
            font-size: 0.9rem;
        }
        a.back:hover {
            text-decoration: underline;
        }

        .success { /* Consistent success message */
            background: rgba(40, 167, 69, 0.3);
            border: 1px solid rgba(40, 167, 69, 0.5);
            color: #28a745;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 20px;
            font-weight: 500;
            font-size: 0.9rem;
        }

        /* ---------- FOOTER ---------- */
        footer {
            text-align: center; padding: 15px; background: rgba(255,255,255,0.1);
            color: #b2dfdb; font-size: 0.85rem; letter-spacing: 0.5px;
            backdrop-filter: blur(10px); border-top: 1px solid rgba(255,255,255,0.15);
            margin-top: auto;
        }
        footer span { color: #14ffec; }

        /* --- RESPONSIVE STYLES --- */
        @media (max-width: 768px) {
            header {
                padding: 10px 15px; flex-wrap: wrap; justify-content: center;
            }
            header h1 { font-size: 1.2rem; margin-bottom: 8px; width: 100%; text-align: center; }
            .user-info { justify-content: center; width: 100%; gap: 5px; }
            .user-info-greeting { display: none; }
            .user-info a.nav-link { padding: 6px 12px; font-size: 0.8rem; margin-left: 5px; }
            .header-profile-pic { width: 30px; height: 30px; }

            main { padding: 30px 15px; }
            .container { padding: 20px 25px; }
            .container h2 { font-size: 1.4rem; }
            label { font-size: 0.85rem; }
            input, textarea { padding: 10px 12px; font-size: 0.9rem; }
            button { padding: 10px 20px; font-size: 0.9rem; }
        }

        @media (max-width: 480px) {
            header { padding: 10px; }
            header h1 { font-size: 1.1rem; }
            .user-info a.nav-link { padding: 5px 10px; font-size: 0.75rem; }

            main { padding: 20px 10px; }
            .container { padding: 15px 20px; }
            .container h2 { font-size: 1.3rem; margin-bottom: 20px; }
            .form-group { margin-bottom: 15px; }
            label { font-size: 0.8rem; }
            a.back { font-size: 0.85rem; margin-top: 20px;}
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
            
            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <a href="logout.php" class="nav-link logout">Logout</a>
        </div>
    </header>

    <main>
        <div class="container">
            <h2>Submit Maintenance Ticket</h2>
            <?php if ($success) echo "<p class='success'>✅ Ticket sent successfully! Our team will review it soon.</p>"; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="subject">Subject</label>
                    <input type="text" id="subject" name="subject" placeholder="E.g., Printer not working" required>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4" placeholder="Describe the issue..." required></textarea>
                </div>
                
                <button type="submit">Submit Ticket</button>
            </form>
            <a href="dashboard.php" class="back">← Back to Dashboard</a>
        </div>
    </main>

    <footer>
        © <span><?php echo date('Y'); ?></span> AUXIN Equipment Management System | All Rights Reserved
    </footer>
<?php include 'auxinbot_widget.php'; ?>
</body>
</html>