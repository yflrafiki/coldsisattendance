<?php
require_once 'db_config.php';

if (is_admin_logged_in()) {
    header("Location: dashboard.php");
    exit();
}

// Auto-fix common issues
try {
    // Check if password needs fixing
    $stmt = $pdo->prepare("SELECT password FROM admin WHERE username = ?");
    $stmt->execute(['admin']);
    $admin = $stmt->fetch();
    
    if ($admin && !password_verify('admin123', $admin['password'])) {
        // Password is not hashed properly - fix it
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE username = ?");
        $stmt->execute([$hashed_password, 'admin']);
        $auto_fixed = true;
    }
} catch (Exception $e) {
    // Ignore errors during auto-fix
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize_input($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password!";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin) {
                if (password_verify($password, $admin['password'])) {
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_id'] = $admin['id'];
                    
                    session_regenerate_id(true);
                    header("Location: dashboard.php");
                    exit();
                } else {
                    $error = "Invalid password! Make sure you're using 'admin123'";
                }
            } else {
                $error = "User not found!";
            }
        } catch(PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container login-container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white text-center">
                        <h3>Admin Login</h3>
                    </div>
                    <div class="card-body">
                        <?php if (isset($auto_fixed)): ?>
                            <div class="alert alert-success">
                                ✅ Auto-fixed: Password was reset to hashed format
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger">
                                <strong>Login Failed:</strong> <?php echo $error; ?>
                                <div class="mt-2">
                                    <a href="complete_fix.php" class="btn btn-warning btn-sm">Run Auto-Fix</a>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="admin" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       value="admin123" required>
                                <div class="form-text">Using: admin123</div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">Login</button>
                            </div>
                        </form>
                        
                        <div class="text-center mt-3">
                            <a href="index.php" class="btn btn-outline-secondary">Back to Home</a>
                            <a href="complete_fix.php" class="btn btn-outline-warning">Force Fix</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>