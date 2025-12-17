<?php
// --- FIX #1: Start the session at the very top ---
session_start();

include_once('../functions/auth.php');

// --- FIX #2: Simplified POST logic ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Login logic
    loginUser($username, $password);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | AUXIN</title>
<link rel="stylesheet" href="css/style.css">
<style>
    /* --- BODY & ANIMATION --- */
    body.auth-body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #1a1f3c, #0d7377, #14ffec);
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        margin: 0;
        animation: gradientBG 10s ease infinite alternate;
        background-size: 200% 200%;
    }

    @keyframes gradientBG {
        0% { background-position: left top; }
        100% { background-position: right bottom; }
    }

    /* --- AUTH BOX --- */
    .auth-box {
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(10px);
        padding: 2.5rem;
        border-radius: 20px;
        text-align: center;
        width: 100%;
        max-width: 400px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        color: #fff;
        position: relative; /* Added for positioning if needed */
    }

    .auth-box h2 {
        margin-bottom: 1.5rem;
        font-size: 1.8rem;
        color: #14ffec;
        letter-spacing: 1px;
        text-shadow: 0 0 10px rgba(20, 255, 236, 0.3);
    }

    /* --- INPUT FIELDS --- */
    .auth-box input {
        width: 100%;
        padding: 12px 15px; /* FIXED: Increased padding so text doesn't touch edge */
        margin: 0.6rem 0;
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.1);
        color: #fff;
        font-size: 0.95rem;
        outline: none;
        transition: border-color 0.3s, box-shadow 0.3s;
        box-sizing: border-box; /* Ensures padding doesn't break width */
    }
    
    .auth-box input::placeholder {
        color: #aaa;
    }

    .auth-box input:focus {
        background: rgba(255, 255, 255, 0.1);
        border-color: #14ffec;
        box-shadow: 0 0 8px rgba(20, 255, 236, 0.3);
    }

    /* --- LOGIN BUTTON --- */
    .auth-box button {
        width: 100%;
        padding: 12px;
        background: #14ffec;
        margin-top: 1rem; /* FIXED: Removed left-margin, added top margin */
        border: none;
        border-radius: 30px;
        color: #0a1f2f; 
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 1rem;
    }

    .auth-box button:hover {
        background: #0d7377;
        color: #fff;
        transform: translateY(-3px);
        box-shadow: 0 0 10px #14ffec;
    }

    /* --- LINKS --- */
    .auth-box p {
        margin-top: 1.5rem;
        font-size: 0.9rem;
    }

    .auth-box a {
        color: #14ffec;
        text-decoration: none;
        font-weight: 500;
        transition: 0.3s;
    }

    .auth-box a:hover {
        text-decoration: underline;
        text-shadow: 0 0 5px rgba(20, 255, 236, 0.4);
    }

    /* --- BACK LINK SPECIFIC STYLE --- */
    .back-home {
        margin-top: 20px;
        border-top: 1px solid rgba(255,255,255,0.1);
        padding-top: 15px;
        font-size: 0.85rem;
    }
    .back-home a {
        color: #b2dfdb; /* Slightly different color to distinguish from main actions */
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
    }
    .back-home a:hover {
        color: #14ffec;
    }

    /* --- ERROR MESSAGE --- */
    .error {
        background-color: rgba(220, 53, 69, 0.3);
        border: 1px solid rgba(220, 53, 69, 0.5);
        color: #dc3545;
        padding: 12px;
        border-radius: 8px;
        font-weight: 500;
        font-size: 0.9rem;
        margin-bottom: 1.5rem;
        text-align: center;
    }
</style>
</head>
<body class="auth-body">
    <div class="auth-box">
        <h2>Welcome Back</h2>
        
        <?php 
        // --- FIX #3: Display the error from the session ---
        if (isset($_SESSION['login_error'])) {
            echo "<p class='error'>" . htmlspecialchars($_SESSION['login_error']) . "</p>";
            unset($_SESSION['login_error']);
        }
        ?>
        
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
            
            <p>No account? <a href="signup.php">Sign up</a></p>
        </form>

        <div class="back-home">
            <a href="index.php">
                <span>←</span> Back to Home
            </a>
        </div>
    </div>
    <?php include 'auxinbot_widget.php'; ?>
</body>
</html>