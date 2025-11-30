<?php
session_start();
require_once(__DIR__ . '/../functions/auth.php');
require_once(__DIR__ . '/../config/db.php');
checkAuth();

$success = false; // Initialize success flag

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get all form data
    $equipment_id = $_POST['equipment_id'];
    $date_needed = $_POST['date_needed'];
    $purpose = $_POST['purpose'];
    $department = $_POST['department']; // <-- Get the new department field
    $user_id = $_SESSION['user_id'];

    // --- MODIFIED: Added 'department' to the query ---
    $stmt = $mysqli->prepare("INSERT INTO reservations (user_id, equipment_id, date_needed, purpose, department, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
    
    // --- MODIFIED: Bind the new department parameter (s for string) ---
    $stmt->bind_param("iisss", $user_id, $equipment_id, $date_needed, $purpose, $department); 

    if ($stmt->execute()) {
        $success = true;
    } else {
        // Optional: Log error if needed
        error_log("Reservation insert failed: " . $stmt->error);
        // You could set an error message here if needed
    }
    $stmt->close();
}

// Fetch equipment list for the dropdown
$equip_list = $mysqli->query("SELECT id, name FROM equipment WHERE is_active = 1 ORDER BY name ASC"); 

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Borrow Equipment | AUXIN</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
    /* --- Using more readable CSS --- */
    body {
        background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
        /* Keep main body text light for elements outside the form */
        color: #fff; 
        font-family: 'Poppins', sans-serif;
        min-height: 100vh;
        margin: 0;
        padding: 20px; 
        display: flex; 
        align-items: center; 
        justify-content: center; 
    }
    .container {
        width: 100%;
        max-width: 600px;
        /* Make the form background lighter for better contrast with black text */
        background: rgba(255, 255, 255, 0.1); /* Increased opacity */
        padding: 30px 35px;
        border-radius: 16px;
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.15);
        box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
    }
    h2 {
        text-align: center;
        /* Keep heading light blue */
        color: #00bcd4; 
        margin-bottom: 25px;
        font-weight: 600;
    }
    form {
        display: flex;
        flex-direction: column;
        gap: 15px; 
    }
    .form-group {
        display: flex;
        flex-direction: column; 
    }
    label {
        margin-bottom: 5px;
        font-weight: 500;
        /* --- CHANGED: Label text to dark gray --- */
        color: #333; 
        font-size: 0.9rem;
    }
    input[type="date"],
    select,
    textarea,
    input[type="text"] { /* Combined input styles */
        padding: 12px 15px;
        border: 1px solid rgba(0, 0, 0, 0.2); /* Darker border */
        /* --- CHANGED: Input background to light gray/white --- */
        background: rgba(255, 255, 255, 0.9); 
        border-radius: 8px;
        outline: none;
        /* --- CHANGED: Input text color to black --- */
        color: #000; 
        font-family: 'Poppins', sans-serif;
        font-size: 1rem;
    }
    /* Style placeholder text */
    input::placeholder,
    textarea::placeholder {
        color: #666; /* Darker placeholder text */
    }

    input[type="date"]::-webkit-calendar-picker-indicator {
        /* --- CHANGED: Make calendar icon dark --- */
        filter: invert(0.2); 
    }
     
    textarea {
        min-height: 80px;
        resize: vertical;
    }
    button {
        background: #00bcd4;
        /* Keep button text white */
        color: #fff; 
        padding: 12px;
        border: none;
        border-radius: 25px; 
        cursor: pointer;
        transition: background 0.3s ease, transform 0.2s ease;
        font-weight: 600;
        font-size: 1rem;
        margin-top: 10px;
    }
    button:hover {
        background: #0288a7;
        transform: translateY(-2px);
    }
    a.back {
        display: block; 
        text-align: center;
        margin-top: 25px;
        text-decoration: none;
        /* Keep back link light blue */
        color: #00bcd4; 
        font-weight: 500;
    }
    a.back:hover {
        text-decoration: underline;
    }
    .success {
        background: rgba(40, 167, 69, 0.3);
        border: 1px solid rgba(40, 167, 69, 0.5);
        color: #1a592a; /* Darker green text for light background */
        padding: 15px;
        border-radius: 8px;
        text-align: center;
        margin-bottom: 20px;
        font-weight: 500;
    }
</style>
</head>
<body>
<div class="container">
    <h2>Borrow Equipment/Facility</h2>
    
    <?php if ($success): ?>
        <p class='success'>✅ Request submitted successfully! Please wait for approval.</p>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label for="equipment_id">Equipment / Facility</label>
            <select id="equipment_id" name="equipment_id" required>
                <option value="">-- Select --</option>
                <?php
                if ($equip_list) {
                    while($row = $equip_list->fetch_assoc()) {
                        echo "<option value='" . htmlspecialchars($row['id']) . "'>" . htmlspecialchars($row['name']) . "</option>";
                    }
                }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label for="date_needed">Date Needed</label>
            <input type="date" id="date_needed" name="date_needed" required min="<?= date('Y-m-d'); /* Prevent past dates */ ?>">
        </div>

        <div class="form-group">
            <label for="department">Department / College</label>
            <select id="department" name="department" required>
                <option value="">-- Select Department/College --</option>

                <option value="College of Agriculture">College of Agriculture</option>
                <option value="College of Arts and Sciences">College of Arts and Sciences</option>
                <option value="College of Business Administration">College of Business Administration</option>
                <option value="College of Criminal Justice Education">College of Criminal Justice Education</option>
                <option value="College of Education">College of Education</option>
                <option value="College of Engineering">College of Engineering</option>
                <option value="College of Fisheries">College of Fisheries</option>
                <option value="College of Forestry">College of Forestry</option>
                <option value="College of Information Technology">College of Information Technology</option>
                <option value="College of Nursing">College of Nursing</option>
                <option value="School of Graduate Studies">School of Graduate Studies</option>
                <option value="Other Office/Unit">Other Office/Unit</option> 
                </select>
        </div>
        <div class="form-group">
            <label for="purpose">Purpose</label>
            <textarea id="purpose" name="purpose" rows="3" placeholder="Describe why you need this..." required></textarea>
        </div>

        <button type="submit">Submit Request</button>
    </form>
    <a href="dashboard.php" class="back">← Back to Dashboard</a> </div>
</body>
</html>