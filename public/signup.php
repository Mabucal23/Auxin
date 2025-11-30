<?php
// --- REQUIRED FOR EMAIL ---
// This assumes you have installed PHPMailer using Composer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Adjust the path '..' if your vendor folder is in a different spot
require_once(__DIR__ . '/../vendor/autoload.php'); 
// --- END OF EMAIL ---

// Correct path to DB connection
require_once(__DIR__ . '/../config/db.php');

/**
 * NEW: Register new user, create verification token, and send email.
 * This function is called by your new signup.php
 */
function registerUserWithVerification($username, $email, $password, $role) {
    global $mysqli;

    if (!$mysqli) {
        die("Database connection not initialized");
    }

    // 1. Check if username or email already exists
    $stmt = $mysqli->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $stmt->close();
        return "Username or email already exists."; // Return error message
    }
    $stmt->close();

    // 2. Hash the password
    $password_hash = password_hash($password, PASSWORD_BCRYPT);

    // 3. Generate a verification token
    $verification_token = bin2hex(random_bytes(32)); // 64-char token

    // 4. Save the user to the database (as unverified)
    // This assumes your 'users' table has 'verification_token' and 'is_verified' columns
    $stmt = $mysqli->prepare("INSERT INTO users (username, email, password, role, verification_token, is_verified) 
                                      VALUES (?, ?, ?, ?, ?, 0)");
    $stmt->bind_param("sssss", $username, $email, $password_hash, $role, $verification_token);
    
    if (!$stmt->execute()) {
        $stmt->close();
        return "Registration failed. Please try again."; // Return error message
    }
    $stmt->close();

    // 5. Send the verification email using PHPMailer
    $mail = new PHPMailer(true);
    
    // --- EDIT #1: THIS IS A FUTURE ERROR! ---
    // Change 'your-website.com' to your actual domain.
    // If testing on Laragon, this should be:
    // "http://auxin_dashboard.test/public/verify_email.php?token=" . $verification_token;
    $verification_link = "http://your-website.com/public/verify_email.php?token=" . $verification_token;

    try {
        // --- CONFIGURE YOUR EMAIL SERVER ---
        // https://myaccount.google.com/apppasswords
        
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        
        // --- EDIT #2: THIS IS YOUR CURRENT ERROR! ---
        // You MUST replace these with your real Gmail and 16-digit App Password
        $mail->Username   = 'te.st.emmail02@gmail.com';     // <-- FIX ME: Your Gmail address
        $mail->Password   = 'testemail02';                  // <-- FIX ME: Your 16-digit App Password

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;

        // Recipients
        $mail->setFrom('no-reply@your-website.com', 'AUXIN Admin'); // From address
        $mail->addAddress($email, $username);     // To address

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Verify Your AUXIN Account';
        $mail->Body    = "<h2>Welcome to AUXIN!</h2>
                          <p>Please click the link below to verify your account:</p>
                          <p><a href='{$verification_link}' style='padding: 10px 15px; background-color: #3b82f6; color: white; text-decoration: none; border-radius: 5px;'>Verify My Account</a></p>
                          <p>If you did not sign up, please ignore this email.</p>";
        $mail->AltBody = "Copy and paste this link to verify your account: " . $verification_link;

        $mail->send();
        return true; // Success!

    } catch (Exception $e) {
        // Email failed to send.
        return "Registration successful, but verification email could not be sent. Please contact support. Mailer Error: {$mail->ErrorInfo}";
    }
}


/**
 * MODIFIED: Login user and redirect, but only if verified.
 */
function loginUser($username, $password) {
    global $mysqli;

    if (!$mysqli) {
        die("Database connection not initialized in loginUser()");
    }

    // --- MODIFIED: Select new 'is_verified' column ---
    $stmt = $mysqli->prepare("SELECT id, username, password, role, is_verified FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    // Verify credentials
    if ($user && password_verify($password, $user['password'])) {
        
        // --- NEW: Check if the user is verified ---
        if ($user['is_verified'] != 1) {
            // User is not verified. Return false.
            if (session_status() === PHP_SESSION_NONE) { session_start(); }
            $_SESSION['login_error'] = "⚠️ Please verify your email before logging in.";
            return false;
        }
        // --- END OF NEW CHECK ---

        // Start the session *after* verifying the user
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['role']      = $user['role'];
        
        // Redirect based on role
        if ($user['role'] === 'Admin') {
            header("Location: admin_dashboard.php");
        } else {
            header("Location: dashboard.php");
        }
        exit();
    } else {
        // Return false so the login page can show an error
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $_SESSION['login_error'] = "Invalid username or password.";
        return false;
    }
}

/**
 * Protect pages — redirect if not logged in
 */
function checkAuth() {
    // This assumes the page calling this function
    // has already started the session.
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Logout user
 */
function logoutUser() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    session_unset();
    session_destroy();

    // Redirect to login page
    header("Location: login.php");
    exit();
}
?>