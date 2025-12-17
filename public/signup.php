<?php
session_start();
require_once('../functions/auth.php'); // Include the auth logic

$error = '';
$success = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $role     = $_POST['role']; // 'User' or 'Admin'

    // Basic validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // --- MODIFIED: Call the NEW function name 'registerUser' ---
        // This function now returns TRUE on success, or a string on error.
        $result = registerUser($username, $email, $password, $role);

        if ($result === true) {
            $success = "Account created successfully! You can now login.";
        } else {
            // If it returns a string, it's an error message
            $error = $result;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | AUXIN</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* --- STYLES MATCHING LOGIN.PHP --- */
        body.auth-body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #1a1f3c, #0d7377, #14ffec);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px 0;
            animation: gradientBG 10s ease infinite alternate;
            background-size: 200% 200%;
        }

        @keyframes gradientBG {
            0% { background-position: left top; }
            100% { background-position: right bottom; }
        }

        .auth-box {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 2.5rem;
            border-radius: 20px;
            text-align: center;
            width: 90%;
            max-width: 400px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            color: #fff;
        }

        .auth-box h2 {
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
            color: #14ffec;
            letter-spacing: 1px;
            text-shadow: 0 0 10px rgba(20, 255, 236, 0.3);
        }

        .auth-box input, .auth-box select {
            width: 100%;
            padding: 12px 15px;
            margin: 0.6rem 0;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            font-size: 0.95rem;
            outline: none;
            transition: border-color 0.3s, box-shadow 0.3s;
            box-sizing: border-box;
        }

        .auth-box select option {
            background-color: #1a1f3c;
            color: #fff;
        }

        .auth-box input:focus, .auth-box select:focus {
            border-color: #14ffec;
            box-shadow: 0 0 8px rgba(20, 255, 236, 0.3);
        }

        .auth-box button {
            width: 100%;
            padding: 12px;
            background: #14ffec;
            margin-top: 1rem;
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

        .auth-box p {
            margin-top: 1.5rem;
            font-size: 0.9rem;
        }
        .auth-box a {
            color: #14ffec;
            text-decoration: none;
            font-weight: 500;
        }
        .auth-box a:hover {
            text-decoration: underline;
        }

        .error {
            background-color: rgba(220, 53, 69, 0.3);
            border: 1px solid rgba(220, 53, 69, 0.5);
            color: #ff9999;
            padding: 12px;
            border-radius: 8px;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }
        .success {
            background-color: rgba(40, 167, 69, 0.3);
            border: 1px solid rgba(40, 167, 69, 0.5);
            color: #99ffaa;
            padding: 12px;
            border-radius: 8px;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }

        /* Back Button */
        .back-home {
            margin-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 15px;
            font-size: 0.85rem;
            text-align: center;
        }
        .back-home a {
            color: #b2dfdb; 
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .back-home a:hover {
            color: #14ffec;
        }
    </style>
</head>
<body class="auth-body">

    <div class="auth-box">
        <h2>Create Account</h2>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?= $success ?></div>
            <p><a href="login.php" style="background: #14ffec; color: #000; padding: 10px 20px; border-radius: 20px; text-decoration: none; font-weight: bold;">Proceed to Login</a></p>
        <?php else: ?>

        <form method="POST" action="signup.php">
            
            <select name="role" required>
                <option value="" disabled selected>Select Account Type</option>
                <option value="User">User (Staff/Student)</option>
                <option value="Admin">Admin</option>
            </select>

            <input type="text" name="username" placeholder="Username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            
            <input type="email" name="email" placeholder="Email Address" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            
            <input type="password" name="password" placeholder="Password" required>
            
            <button type="submit">Sign Up</button>
            
            <p>Already have an account? <a href="login.php">Login</a></p>
        </form>

        <?php endif; ?>

        <div class="back-home">
            <a href="../index.html">
                <span>←</span> Back to Home
            </a>
        </div>
    </div>
    
    <?php include 'auxinbot_widget.php'; ?>
</body>
</html>