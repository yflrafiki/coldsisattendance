<?php
echo "<!DOCTYPE html>
<html>
<head>
    <title>Company WiFi IP Detection</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
    <style>
        .ip-address { 
            font-size: 28px; 
            font-weight: bold; 
            background: #28a745; 
            color: white; 
            padding: 15px; 
            border-radius: 10px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class='container mt-5'>
        <div class='card shadow-lg'>
            <div class='card-header bg-primary text-white text-center'>
                <h3><i class='fas fa-wifi'></i> Company WiFi IP Detection</h3>
                <p class='mb-0'>You're connected to company WiFi - Perfect!</p>
            </div>
            <div class='card-body'>
                <div class='alert alert-success'>
                    <h5>✅ You're on Company WiFi!</h5>
                    <p>This means you're physically in the office. Your current IP address is:</p>
                    
                    <div class='ip-address mt-3 mb-3'>
                        " . $_SERVER['REMOTE_ADDR'] . "
                    </div>
                    
                    <p><strong>This is your office IP address!</strong> We'll use this to restrict attendance to only company WiFi users.</p>
                </div>

                <div class='row'>
                    <div class='col-md-6'>
                        <div class='card bg-light'>
                            <div class='card-body'>
                                <h6>📋 What to do next:</h6>
                                <ol>
                                    <li>Copy the IP address above</li>
                                    <li>Open <code>form.php</code></li>
                                    <li>Find the <code>$allowed_ips</code> array</li>
                                    <li>Add your company network range</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                    <div class='col-md-6'>
                        <div class='card bg-light'>
                            <div class='card-body'>
                                <h6>🌐 Network Information:</h6>
                                <ul>
                                    <li><strong>Your IP:</strong> " . $_SERVER['REMOTE_ADDR'] . "</li>
                                    <li><strong>Network Range:</strong> " . get_network_range($_SERVER['REMOTE_ADDR']) . "</li>
                                    <li><strong>Status:</strong> ✅ On Company WiFi</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class='text-center mt-4'>
                    <a href='form.php' class='btn btn-success btn-lg me-2'>
                        <i class='fas fa-edit'></i> Update Form.php
                    </a>
                    <a href='index.php' class='btn btn-secondary'>
                        <i class='fas fa-home'></i> Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>";

function get_network_range($ip) {
    $parts = explode('.', $ip);
    return $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.0/24';
}
?>