<?php
session_start();
require_once(__DIR__ . '/../functions/auth.php');
require_once(__DIR__ . '/../config/db.php');
checkAuth();

$success = false; 
$error_msg = ""; 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $equipment_id = $_POST['equipment_id'];
    $date_borrow = $_POST['date_borrow'];
    $date_return = $_POST['date_return'];
    $purpose = $_POST['purpose'];
    $department = $_POST['department'];
    $urgency_level = $_POST['urgency_level']; // <--- New Field
    $user_id = $_SESSION['user_id'];

    // 1. Validation
    if ($date_return < $date_borrow) {
        $error_msg = "Error: Return date cannot be earlier than the borrow date.";
    } 
    else {
        // 2. CONFLICT CHECK
        $check_sql = "SELECT id FROM reservations 
                      WHERE equipment_id = ? 
                      AND status IN ('Pending', 'Approved') 
                      AND (date_needed <= ? AND date_return >= ?)";

        $stmt_check = $mysqli->prepare($check_sql);
        $stmt_check->bind_param("iss", $equipment_id, $date_return, $date_borrow);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $error_msg = "⚠️ Alert: This facility/equipment is already being used or reserved during the selected dates.";
        } 
        else {
            // 3. INSERT (Updated with urgency_level)
            $sql = "INSERT INTO reservations 
                    (user_id, equipment_id, date_needed, date_return, purpose, department, urgency_level, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')";
            
            $stmt = $mysqli->prepare($sql);
            
            // Bind params: 7 items -> iisssss
            $stmt->bind_param("iisssss", 
                $user_id, 
                $equipment_id, 
                $date_borrow, 
                $date_return, 
                $purpose, 
                $department, 
                $urgency_level 
            ); 

            if ($stmt->execute()) {
                $success = true;
            } else {
                error_log("Reservation insert failed: " . $stmt->error);
                $error_msg = "System Error: Could not submit request.";
            }
            $stmt->close();
        }
        $stmt_check->close();
    }
}

// Fetch equipment list
$equip_list = $mysqli->query("SELECT id, name FROM equipment WHERE is_active = 1 ORDER BY name ASC"); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Borrow Equipment | AUXIN</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
    /* --- CSS STYLES --- */
    body {
        background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
        color: #fff; 
        font-family: 'Poppins', sans-serif;
        min-height: 100vh; margin: 0; padding: 20px; 
        display: flex; align-items: center; justify-content: center; 
    }
    .container {
        width: 100%; max-width: 600px;
        background: rgba(255, 255, 255, 0.1);
        padding: 30px 35px; border-radius: 16px;
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.15);
        box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
    }
    h2 { text-align: center; color: #00bcd4; margin-bottom: 25px; font-weight: 600; }
    form { display: flex; flex-direction: column; gap: 15px; }
    .form-group { display: flex; flex-direction: column; }
    label { margin-bottom: 5px; font-weight: 500; color: #ddd; font-size: 0.9rem; }
    
    input[type="date"], select, textarea, input[type="text"] {
        padding: 12px 15px; border: 1px solid rgba(0, 0, 0, 0.2);
        background: rgba(255, 255, 255, 0.9); 
        border-radius: 8px; outline: none; color: #000; 
        font-family: 'Poppins', sans-serif; font-size: 1rem;
    }
    
    .date-row { display: flex; gap: 15px; }
    .date-row .form-group { flex: 1; }

    input[type="date"]::-webkit-calendar-picker-indicator { filter: invert(0.2); }
    textarea { min-height: 80px; resize: vertical; }
    
    button {
        background: #00bcd4; color: #fff; padding: 12px;
        border: none; border-radius: 25px; cursor: pointer;
        transition: background 0.3s ease, transform 0.2s ease;
        font-weight: 600; font-size: 1rem; margin-top: 10px;
    }
    button:hover { background: #0288a7; transform: translateY(-2px); }
    
    a.back { display: block; text-align: center; margin-top: 25px; text-decoration: none; color: #00bcd4; font-weight: 500; }
    a.back:hover { text-decoration: underline; }
    
    .success {
        background: rgba(40, 167, 69, 0.2); border: 1px solid #28a745;
        color: #75b798; padding: 15px; border-radius: 8px;
        text-align: center; margin-bottom: 20px;
    }
    .error-alert {
        background: rgba(220, 53, 69, 0.2); border: 1px solid #dc3545;
        color: #ff8787; padding: 15px; border-radius: 8px;
        text-align: center; margin-bottom: 20px; font-weight: 500;
    }
</style>
</head>
<body>
<div class="container">
    <h2>Borrow Equipment/Facility</h2>
    
    <?php if ($success): ?>
        <p class='success'>✅ Request submitted successfully! Please wait for approval.</p>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
        <div class='error-alert'><?php echo $error_msg; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label for="equipment_id">Equipment / Facility</label>
            <select id="equipment_id" name="equipment_id" required>
                <option value="">-- Select --</option>
                <?php
                if ($equip_list) {
                    while($row = $equip_list->fetch_assoc()) {
                        $selected = (isset($_POST['equipment_id']) && $_POST['equipment_id'] == $row['id']) ? 'selected' : '';
                        echo "<option value='" . htmlspecialchars($row['id']) . "' $selected>" . htmlspecialchars($row['name']) . "</option>";
                    }
                }
                ?>
            </select>
        </div>

        <div class="date-row">
            <div class="form-group">
                <label for="date_borrow">Date Borrowed (Start)</label>
                <input type="date" id="date_borrow" name="date_borrow" required 
                       min="<?= date('Y-m-d'); ?>"
                       value="<?= isset($_POST['date_borrow']) ? $_POST['date_borrow'] : '' ?>">
            </div>
            <div class="form-group">
                <label for="date_return">Date Return (End)</label>
                <input type="date" id="date_return" name="date_return" required 
                       min="<?= date('Y-m-d'); ?>"
                       value="<?= isset($_POST['date_return']) ? $_POST['date_return'] : '' ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="department">Department / College</label>
            <select id="department" name="department" required>
                <option value="">-- Select Department/College --</option>
                <?php 
                $depts = [
                    "College of Agriculture", "College of Arts and Sciences", "College of Business Administration",
                    "College of Criminal Justice Education", "College of Education", "College of Engineering",
                    "College of Fisheries", "College of Forestry", "College of Information Technology",
                    "College of Nursing", "School of Graduate Studies", "Other Office/Unit"
                ];
                foreach($depts as $dept) {
                    $sel = (isset($_POST['department']) && $_POST['department'] == $dept) ? 'selected' : '';
                    echo "<option value='$dept' $sel>$dept</option>";
                }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label for="urgency_level">Level of Necessity</label>
            <select id="urgency_level" name="urgency_level" required>
                <option value="">-- How urgent is this? --</option>
                <option value="Low" <?= (isset($_POST['urgency_level']) && $_POST['urgency_level'] == 'Low') ? 'selected' : '' ?>>Low - Can be rescheduled</option>
                <option value="Normal" <?= (isset($_POST['urgency_level']) && $_POST['urgency_level'] == 'Normal') ? 'selected' : '' ?>>Normal - Standard Request</option>
                <option value="High" <?= (isset($_POST['urgency_level']) && $_POST['urgency_level'] == 'High') ? 'selected' : '' ?>>High - Critical for Event/Class</option>
                <option value="Urgent" <?= (isset($_POST['urgency_level']) && $_POST['urgency_level'] == 'Urgent') ? 'selected' : '' ?>>Urgent - Immediate Need</option>
            </select>
        </div>

        <div class="form-group">
            <label for="purpose">Purpose</label>
            <textarea id="purpose" name="purpose" rows="3" placeholder="Describe why you need this..." required><?= isset($_POST['purpose']) ? htmlspecialchars($_POST['purpose']) : '' ?></textarea>
        </div>

        <button type="submit">Submit Request</button>
    </form>
    <a href="dashboard.php" class="back">← Back to Dashboard</a> 
</div>
<?php include 'auxinbot_widget.php'; ?>
</body>
</html>