<?php
require_once 'db_config.php';
session_start();

// Simple device ID using cookies
function getDeviceId() {
    if (!isset($_COOKIE['attendance_device_id'])) {
        $device_id = 'device_' . uniqid() . '_' . bin2hex(random_bytes(8));
        setcookie('attendance_device_id', $device_id, time() + (365 * 24 * 60 * 60), '/');
        return $device_id;
    }
    return $_COOKIE['attendance_device_id'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $status = $_POST['status'];
    $today = date('Y-m-d');
    $current_time = date('H:i:s');
    $current_hour = date('H');
    
    // Get basic info
    $user_ip = $_SERVER['REMOTE_ADDR'];
    $device_id = getDeviceId();
    
    // 1. Validate working hours (6am to 5pm)
    if($current_hour < 6 || $current_hour >= 17){
        $_SESSION['error'] = "⏰ Outside Working Hours (6:00 AM - 5:00 PM)";
        header("Location: form.php");
        exit();
    }

    // 2. Validate inputs
    if (empty($name) || empty($status)) {
        $_SESSION['error'] = "⚠️ Please fill in all fields!";
        header("Location: form.php");
        exit();
    }

    // 3. Validate name format
    if (!preg_match("/^[A-Za-z\s]{2,100}$/", $name)) {
        $_SESSION['error'] = "⚠️ Please enter a valid name (2-100 characters, letters only)";
        header("Location: form.php");
        exit();
    }

    try {
        // Check if this DEVICE already submitted today
        $stmt = $pdo->prepare("SELECT name, time FROM attendance WHERE device_id = ? AND date = ?");
        $stmt->execute([$device_id, $today]);
        
        if ($stmt->rowCount() > 0) {
            $existing_record = $stmt->fetch();
            $_SESSION['error'] = "📱 This device already submitted attendance for " . $existing_record['name'] . " at " . $existing_record['time'];
            header("Location: form.php");
            exit();
        }

        // Check if this person already submitted today
        $stmt = $pdo->prepare("SELECT device_id, time FROM attendance WHERE name = ? AND date = ?");
        $stmt->execute([$name, $today]);
        
        if ($stmt->rowCount() > 0) {
            $existing_record = $stmt->fetch();
            $_SESSION['error'] = "👤 " . $name . " already submitted attendance today at " . $existing_record['time'];
            header("Location: form.php");
            exit();
        }
        
        // Insert attendance
        $stmt = $pdo->prepare("INSERT INTO attendance (name, status, date, time, ip_address, device_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $status, $today, $current_time, $user_ip, $device_id]);
        
        $_SESSION['success'] = "✅ Attendance submitted for " . $name . " at " . date('h:i A');
        
    } catch(PDOException $e) {
        $_SESSION['error'] = "⚠️ System error. Please try again.";
        error_log("Attendance error: " . $e->getMessage());
    }
    
    header("Location: form.php");
    exit();
}

// Check if device already used today
$device_id = getDeviceId();
$today = date('Y-m-d');
$device_used_today = false;
$existing_name = '';

try {
    $stmt = $pdo->prepare("SELECT name, time FROM attendance WHERE device_id = ? AND date = ?");
    $stmt->execute([$device_id, $today]);
    if ($stmt->rowCount() > 0) {
        $device_used_today = true;
        $record = $stmt->fetch();
        $existing_name = $record['name'];
        $existing_time = $record['time'];
    }
} catch(PDOException $e) {
    // If there's a database error, assume device is not used to avoid blocking users
    $device_used_today = false;
}

$current_hour = date('H');
$is_working_hours = ($current_hour >= 6 && $current_hour < 17);

// DEBUG: Check what's happening
error_log("Device ID: " . $device_id);
error_log("Device used today: " . ($device_used_today ? 'YES' : 'NO'));
error_log("Working hours: " . ($is_working_hours ? 'YES' : 'NO'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card mt-5">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Company Attendance</h4>
                        <small>Working Hours: 6:00 AM - 5:00 PM</small>
                    </div>
                    
                    <div class="card-body">
                        <!-- Device Status -->
                        <?php if ($device_used_today): ?>
                            <div class="alert alert-warning">
                                <strong>📱 Device Already Used Today</strong><br>
                                This device submitted attendance for:<br>
                                <strong><?php echo $existing_name; ?></strong> at <?php echo date('h:i A', strtotime($existing_time)); ?><br>
                                <small>Each device can only be used once per day.</small>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <strong>✅ Device Ready</strong><br>
                                This device can submit attendance
                            </div>
                        <?php endif; ?>

                        <!-- Working Hours -->
                        <?php if (!$is_working_hours): ?>
                            <div class="alert alert-warning">
                                <strong>⏰ Outside Working Hours</strong><br>
                                Current time: <?php echo date('h:i A'); ?><br>
                                Attendance can only be submitted between 6:00 AM - 5:00 PM
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <strong>✅ Within Working Hours</strong><br>
                                You can submit your attendance now
                            </div>
                        <?php endif; ?>

                        <!-- Messages -->
                        <?php if (isset($_SESSION['success'])): ?>
                            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                        <?php endif; ?>
                        
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                        <?php endif; ?>

                        <!-- Attendance Form -->
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Full Name *</label>
                                <input type="text" class="form-control" name="name" required 
                                       pattern="[A-Za-z\s]{2,100}" 
                                       placeholder="Enter your full name"
                                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                                <div class="form-text">Enter your official name (letters and spaces only)</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Status *</label>
                                <select class="form-select" name="status" required>
                                    <option value="">Select your status</option>
                                    <option value="Staff" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Staff') ? 'selected' : ''; ?>>Staff</option>
                                    <option value="Intern" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Intern') ? 'selected' : ''; ?>>Intern</option>
                                </select>
                            </div>
                            
                            <?php if ($device_used_today): ?>
                                <div class="alert alert-warning text-center">
                                    <i class="fas fa-ban"></i> This device cannot submit attendance again today.
                                </div>
                                <button type="button" class="btn btn-secondary w-100" disabled>Device Already Used Today</button>
                            <?php elseif (!$is_working_hours): ?>
                                <div class="alert alert-warning text-center">
                                    <i class="fas fa-clock"></i> Outside working hours.
                                </div>
                                <button type="button" class="btn btn-secondary w-100" disabled>Outside Working Hours</button>
                            <?php else: ?>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-check-circle"></i> Submit Attendance
                                </button>
                            <?php endif; ?>
                        </form>

                        <!-- Debug info and clear cookie -->
                        <div class="mt-3 text-center">
                            <small class="text-muted">
                                Device ID: <?php echo substr($device_id, 0, 10); ?>... | 
                                <a href="clear_device.php" class="text-danger">Clear Device Cookie</a>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>