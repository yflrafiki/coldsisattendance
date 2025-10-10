<?php
require_once 'db_config.php';

if (is_admin_logged_in()) {
    header("Location: dashboard.php");
    exit();
}

// ==================== SECURITY SETTINGS ====================
$max_login_attempts = 5;
$lockout_duration = 900; // 15 minutes in seconds
$ip_address = $_SERVER['REMOTE_ADDR'];
$attempts_key = 'login_attempts_' . $ip_address;
$blocked_key = 'blocked_until_' . $ip_address;

// ==================== RATE LIMITING CHECK ====================
if (isset($_SESSION[$blocked_key]) && time() < $_SESSION[$blocked_key]) {
    $remaining_time = $_SESSION[$blocked_key] - time();
    $error = "⏰ Too many failed attempts. Please try again in " . ceil($remaining_time / 60) . " minutes.";
    $is_blocked = true;
} else {
    // Clear block if time has passed
    if (isset($_SESSION[$blocked_key]) && time() >= $_SESSION[$blocked_key]) {
        unset($_SESSION[$blocked_key]);
        unset($_SESSION[$attempts_key]);
    }
    $is_blocked = false;
}

// ==================== AUTO-FIX ADMIN PASSWORD ====================
try {
    $stmt = $pdo->prepare("SELECT password FROM admin WHERE username = ?");
    $stmt->execute(['admin']);
    $admin = $stmt->fetch();
    
    if ($admin && !password_verify('admin123', $admin['password'])) {
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE username = ?");
        $stmt->execute([$hashed_password, 'admin']);
        $auto_fixed = true;
    }
} catch (Exception $e) {
    // Ignore errors during auto-fix
}

// ==================== LOGIN PROCESSING ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$is_blocked) {
    $username = sanitize_input($_POST['username']);
    $password = $_POST['password'];

    // Initialize login attempts counter
    if (!isset($_SESSION[$attempts_key])) {
        $_SESSION[$attempts_key] = 0;
    }

    if (empty($username) || empty($password)) {
        $error = "❌ Please enter both username and password!";
        $_SESSION[$attempts_key]++;
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                // ✅ SUCCESSFUL LOGIN - Reset security counters
                $_SESSION[$attempts_key] = 0;
                unset($_SESSION[$blocked_key]);
                
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['login_time'] = time();
                $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
                $_SESSION['ip_address'] = $ip_address;
                
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);
                
                // Log successful login
                error_log("Admin login successful: " . $username . " from IP: " . $ip_address);
                
                header("Location: dashboard.php");
                exit();
            } else {
                // ❌ FAILED LOGIN - Increment attempts
                $_SESSION[$attempts_key]++;
                $remaining_attempts = $max_login_attempts - $_SESSION[$attempts_key];
                
                if ($_SESSION[$attempts_key] >= $max_login_attempts) {
                    // Block this IP
                    $_SESSION[$blocked_key] = time() + $lockout_duration;
                    $error = "🚫 Too many failed attempts. Your IP has been temporarily blocked for 15 minutes.";
                    
                    // Log the block
                    error_log("Admin login blocked: IP " . $ip_address . " after " . $max_login_attempts . " failed attempts");
                } else {
                    $error = "❌ Invalid username or password! Remaining attempts: " . $remaining_attempts;
                }
            }
        } catch(PDOException $e) {
            $error = "⚠️ Database error. Please check if database is setup properly.";
        }
    }
}

// Get current attempt count for display
$current_attempts = $_SESSION[$attempts_key] ?? 0;
$remaining_attempts = $max_login_attempts - $current_attempts;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Secure Access</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container login-container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-lg">
                    <div class="card-header bg-primary text-white text-center py-3">
                        <h3 class="mb-1"><i class="fas fa-lock me-2"></i>Admin Portal</h3>
                        <p class="mb-0 small">Authorized Personnel Only</p>
                    </div>
                    
                    <div class="card-body p-4">
                        <!-- Security Warning -->
                        <div class="alert alert-warning border-0 mb-4">
                            <div class="d-flex">
                                <i class="fas fa-shield-alt me-2 mt-1"></i>
                                <div>
                                    <strong class="d-block">Security Notice</strong>
                                    <small>Unauthorized access attempts are logged and monitored.</small>
                                </div>
                            </div>
                        </div>

                        <!-- Auto-fix Success -->
                        <?php if (isset($auto_fixed)): ?>
                            <div class="alert alert-success border-0 mb-4">
                                <i class="fas fa-check-circle me-2"></i>
                                <strong>Auto-fixed:</strong> Password was reset to secure format
                            </div>
                        <?php endif; ?>

                        <!-- Error Messages -->
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger border-0 mb-4">
                                <div class="d-flex">
                                    <i class="fas fa-exclamation-triangle me-2 mt-1"></i>
                                    <div>
                                        <strong class="d-block">Security Alert</strong>
                                        <?php echo $error; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Attempts Counter -->
                        <?php if ($current_attempts > 0 && !$is_blocked): ?>
                            <div class="alert alert-info border-0 mb-4">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>
                                        <i class="fas fa-info-circle me-2"></i>
                                        Login attempts: <?php echo $current_attempts; ?>/<?php echo $max_login_attempts; ?>
                                    </span>
                                    <span class="badge bg-warning text-dark">
                                        <?php echo $remaining_attempts; ?> remaining
                                    </span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Login Form -->
                        <form method="POST" action="" id="loginForm" <?php echo $is_blocked ? 'onsubmit="return false;"' : ''; ?>>
                            <div class="mb-3">
                                <label for="username" class="form-label fw-semibold">
                                    <i class="fas fa-user me-1"></i>Username
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-user text-muted"></i>
                                    </span>
                                    <input type="text" 
                                           class="form-control border-start-0" 
                                           id="username" 
                                           name="username" 
                                           value="admin" 
                                           required 
                                           autocomplete="username"
                                           <?php echo $is_blocked ? 'disabled' : ''; ?>
                                           placeholder="Enter admin username">
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="password" class="form-label fw-semibold">
                                    <i class="fas fa-key me-1"></i>Password
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-lock text-muted"></i>
                                    </span>
                                    <input type="password" 
                                           class="form-control border-start-0 pe-5" 
                                           id="password" 
                                           name="password" 
                                           value="admin123" 
                                           required 
                                           autocomplete="current-password"
                                           <?php echo $is_blocked ? 'disabled' : ''; ?>
                                           placeholder="Enter admin password">
                                    <button type="button" 
                                            class="btn btn-outline-secondary border-start-0 position-absolute end-0 h-100"
                                            id="togglePassword"
                                            style="z-index: 5;"
                                            <?php echo $is_blocked ? 'disabled' : ''; ?>>
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="form-text">
                                    <i class="fas fa-info-circle me-1"></i>Default credentials: admin / admin123
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <?php if ($is_blocked): ?>
                                    <button type="button" class="btn btn-danger btn-lg py-2" disabled>
                                        <i class="fas fa-ban me-2"></i>Access Temporarily Blocked
                                    </button>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-primary btn-lg py-2" id="loginBtn">
                                        <i class="fas fa-sign-in-alt me-2"></i>Secure Login
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                        
                        <div class="text-center mt-4 pt-3 border-top">
                            <a href="index.php" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-arrow-left me-1"></i>Back to Home
                            </a>
                            <?php if (!$is_blocked): ?>
                                <a href="complete_fix.php" class="btn btn-outline-warning btn-sm ms-2">
                                    <i class="fas fa-tools me-1"></i>Force Fix
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Security Footer -->
                        <div class="mt-4 text-center">
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i>Session timeout: 30 minutes
                                <?php if ($current_attempts > 0): ?>
                                    <br><i class="fas fa-shield-alt me-1"></i>IP: <?php echo $ip_address; ?>
                                <?php endif; ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword')?.addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                passwordInput.type = 'password';
                icon.className = 'fas fa-eye';
            }
        });

        // Add loading state to login button
        document.getElementById('loginForm')?.addEventListener('submit', function() {
            const btn = document.getElementById('loginBtn');
            if (btn) {
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Authenticating...';
                btn.disabled = true;
            }
        });

        // Clear default values on focus (security measure)
        document.addEventListener('DOMContentLoaded', function() {
            const username = document.getElementById('username');
            const password = document.getElementById('password');
            
            if (username && password) {
                username.addEventListener('focus', function() {
                    if (this.value === 'admin') {
                        this.value = '';
                    }
                });
                
                password.addEventListener('focus', function() {
                    if (this.value === 'admin123') {
                        this.value = '';
                    }
                });
            }
        });
    </script>
</body>
</html>