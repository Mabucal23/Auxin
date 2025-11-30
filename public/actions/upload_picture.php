<?php
session_start();
// --- FIXED: Changed paths from ../ to ../../ ---
require_once(__DIR__ . '/../../config/db.php');
require_once(__DIR__ . '/../../functions/auth.php');
checkAuth();

// The target directory for uploads
$target_dir = "../uploads/"; // Make sure this folder exists in your 'public' directory
$user_id = $_SESSION['user_id'];

// Check if a file was uploaded
if (isset($_FILES["profile_pic"]) && $_FILES["profile_pic"]["error"] == 0) {
    
    $file = $_FILES["profile_pic"];
    $file_name = $file["name"];
    $file_tmp_name = $file["tmp_name"];
    $file_size = $file["size"];
    $file_error = $file["error"];

    // --- SECURITY CHECKS ---
    // 
    try {
        // 1. Check file size (e.g., max 5MB)
        if ($file_size > 5000000) {
            throw new Exception("Error: File is too large (Max 5MB).");
        }

        // 2. Check MIME type (more reliable than extension)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file_tmp_name);
        finfo_close($finfo);
        
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($mime_type, $allowed_types)) {
            throw new Exception("Error: Invalid file type. Only JPG, PNG, and GIF are allowed.");
        }

        // 3. Create a unique filename to prevent overwriting
        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $new_file_name = "user_" . $user_id . "_" . uniqid() . "." . $file_extension;
        $target_file_path = $target_dir . $new_file_name;

        // 4. Move the file from temp location to your 'uploads' folder
        if (move_uploaded_file($file_tmp_name, $target_file_path)) {
            
            // 5. Update the user's record in the database
            $db_path = "uploads/" . $new_file_name; // This is the path to store in the DB
            
            $sql = "UPDATE users SET profile_image_path = ? WHERE id = ?";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("si", $db_path, $user_id);
            
            if ($stmt->execute()) {
                // Success! Update the session variable as well
                $_SESSION['profile_image_path'] = $db_path;
                $_SESSION['message'] = "Profile picture updated successfully!";
                $_SESSION['message_type'] = 'success';
            } else {
                throw new Exception("Database update failed.");
            }
            $stmt->close();
            
        } else {
            throw new Exception("Error moving uploaded file. Check folder permissions.");
        }

    } catch (Exception $e) {
        $_SESSION['message'] = $e->getMessage();
        $_SESSION['message_type'] = 'error';
    }

} else {
    // Handle upload errors
    $_SESSION['message'] = "Error: No file uploaded or an error occurred (Code: " . $_FILES["profile_pic"]["error"] . ").";
    $_SESSION['message_type'] = 'error';
}

$mysqli->close();
// Redirect back to the profile page
header("Location: ../profile.php");
exit;
?>