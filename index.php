<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#0d6efd" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script>
  if ("serviceWorker" in navigator) {
    navigator.serviceWorker.register("service-worker.js");
  }
</script>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 text-center">
                <div class="card mt-5">
                    <div class="card-header bg-primary text-white">
                        <h2>QR Attendance System</h2>
                    </div>
                    <div class="card-body">
                        <p class="lead">Scan the QR code below to mark your attendance</p>
                        
                        <div class="qr-container mb-4">
                            <?php
                            $current_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/form.php';
                            ?>
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=<?php echo urlencode($current_url); ?>" 
                                 alt="QR Code" class="img-fluid">
                        </div>
                        
                        <div class="instructions">
                            <h5>How to use:</h5>
                            <ol class="text-start">
                                <li>Open your phone's camera or QR scanner app</li>
                                <li>Scan the QR code above</li>
                                <li>Fill in your details and submit</li>
                                <li>Attendance will be recorded automatically</li>
                            </ol>
                        </div>
                        
                        <div class="admin-link mt-4">
                            <a href="admin_login.php" class="btn btn-outline-primary">Admin Login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>