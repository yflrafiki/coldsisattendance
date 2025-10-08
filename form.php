<?php
require_once 'db_config.php';

// Check if user already submitted attendance today
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name']);
    $status = $_POST['status'];
    $today = date('Y-m-d');
    $current_time = date('H:i:s');
    
    // Get user's IP address
    $user_ip = $_SERVER['REMOTE_ADDR'];

    // Validate inputs
    if (empty($name) || empty($status)) {
        $_SESSION['error'] = "Please fill in all fields!";
        header("Location: form.php");
        exit();
    }

    // Validate name format
    if (!preg_match("/^[A-Za-z\s]{2,100}$/", $name)) {
        $_SESSION['error'] = "Please enter a valid name (2-100 characters, letters and spaces only)";
        header("Location: form.php");
        exit();
    }

    try {
        // Check if this IP already submitted today
        $stmt = $pdo->prepare("SELECT id FROM attendance WHERE ip_address = ? AND date = ?");
        $stmt->execute([$user_ip, $today]);
        
        if ($stmt->rowCount() > 0) {
            $existing_record = $stmt->fetch();
            $_SESSION['error'] = "You have already submitted attendance for today from this device!" . $existing_record['name'] . "! Each device can only submit once per day";
        } else {
            // Check if this name already submitted today (additional protection)
            $stmt = $pdo->prepare("SELECT id FROM attendance WHERE name = ? AND date = ?");
            $stmt->execute([$name, $today]);
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['error'] = "This name has already submitted attendance for today!";
            } else {
                // Insert attendance with IP tracking
                $stmt = $pdo->prepare("INSERT INTO attendance (name, status, date, time, ip_address) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $status, $today, $current_time, $user_ip]);
                
                if ($stmt->rowCount() > 0) {
                    $_SESSION['success'] = "Attendance submitted successfully for " . htmlspecialchars($name) . " at " . date('h:i A') . "!";
                } else {
                    $_SESSION['error'] = "Failed to submit attendance. Please try again.";
                }
            }
        }
        
    } catch(PDOException $e) {
        // Check if it's a duplicate entry error
        if ($e->getCode() == 23000) {
            $_SESSION['error'] = "You have already submitted attendance for today!";
        } else {
            $_SESSION['error'] = "System error. Please try again later.";
            error_log("Attendance submission error: " . $e->getMessage());
        }
    }
    
    header("Location: form.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Form</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card mt-5">
                    <div class="card-header bg-success text-white">
                        <h3 class="text-center">Attendance Form</h3>
                        <p class="text-center mb-0">
                            <div id="currentDateTime">
                                Loading time...
                            </div>
                        </p>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['success'])): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <?php echo $_SESSION['success']; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php unset($_SESSION['success']); ?>
                        <?php endif; ?>
                        
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <?php echo $_SESSION['error']; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php unset($_SESSION['error']); ?>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" required 
                                       pattern="[A-Za-z\s]{2,100}" 
                                       title="Name should contain only letters and spaces (2-100 characters)"
                                       placeholder="Enter your full name">
                                <div class="form-text">Please enter your actual name. Each device can only submit once per day.</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="">Select your status</option>
                                    <option value="Staff">Staff</option>
                                    <option value="Intern">Intern</option>
                                </select>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-success btn-lg">Submit Attendance</button>
                            </div>
                        </form>
                        
                        <div class="text-center mt-3">
                            <a href="index.php" class="btn btn-outline-secondary">Back to QR Code</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Real-time clock update
        function updateClock() {
            const now = new Date();
            
            // Format date
            const dateOptions = { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            };
            const dateString = now.toLocaleDateString('en-US', dateOptions);
            
            // Format time
            const timeOptions = { 
                hour12: true, 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit'
            };
            const timeString = now.toLocaleTimeString('en-US', timeOptions);
            
            // Update the display
            document.getElementById('currentDateTime').innerHTML = 
                `Date: ${dateString}<br>Time: ${timeString}`;
        }

        // Update clock immediately and then every second
        updateClock();
        setInterval(updateClock, 1000);
        
        // Client-side validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const name = document.getElementById('name').value;
            const status = document.getElementById('status').value;
            
            if (!name.match(/^[A-Za-z\s]{2,100}$/)) {
                e.preventDefault();
                alert('Please enter a valid name (2-100 characters, letters and spaces only)');
                return false;
            }
            
            if (status === '') {
                e.preventDefault();
                alert('Please select your status');
                return false;
            }
        });
    </script>
</body>
</html>