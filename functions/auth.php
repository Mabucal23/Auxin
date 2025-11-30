<?php
/*
 * --- PHPMailer REMOVED ---
 * The 'use PHPMailer...' and 'vendor/autoload.php' lines
 * have been deleted from the top of this file.
 */

// Correct path to DB connection
require_once(__DIR__ . '/../config/db.php');

/**
 * MODIFIED: Register new user *without* email verification.
 * This function is renamed to 'registerUser'.
 */
function registerUser($username, $email, $password, $role) {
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

    /*
     * --- CHANGE #1: Verification Token Removed ---
     * We no longer generate a $verification_token.
     */

    // 3. Save the user to the database (as *verified*)
    /*
     * --- CHANGE #2: SQL Query Modified ---
     * - We now insert '1' directly into 'is_verified'.
     * - We no longer insert a 'verification_token'.
     */
    $stmt = $mysqli->prepare("INSERT INTO users (username, email, password, role, is_verified) 
                              VALUES (?, ?, ?, ?, 1)");
    
    /*
     * --- CHANGE #3: Bind Param Modified ---
     * - Now 'ssss' (4 strings) instead of 'sssss'.
     */
    $stmt->bind_param("ssss", $username, $email, $password_hash, $role);
    
    if (!$stmt->execute()) {
        $stmt->close();
        return "Registration failed. Please try again."; // Return error message
    }
    $stmt->close();

    /*
     * --- CHANGE #4: PHPMailer Block Removed ---
     * The entire 'try...catch' block for sending
     * the email has been deleted.
     */

    return true; // Success!
}


/**
 * MODIFIED: Login user (verification check removed).
 */
function loginUser($username, $password) {
    global $mysqli;

    if (!$mysqli) {
        die("Database connection not initialized in loginUser()");
    }

    /*
     * --- CHANGE #5: SQL Query Modified ---
     * - We no longer need to select 'is_verified'.
     */
    $stmt = $mysqli->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    // Verify credentials
    if ($user && password_verify($password, $user['password'])) {
        
        /*
         * --- CHANGE #6: Verification Check Removed ---
         * The 'if ($user['is_verified'] != 1)' block
         * has been deleted.
         */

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