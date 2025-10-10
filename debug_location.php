<?php
require_once 'db_config.php';

// Your company network
$allowed_ips = [
    '192.168.100.0/24',    // Your company WiFi network
];

// Get user's real IP
function get_user_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) return $_SERVER['HTTP_CLIENT_IP'];
    elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return $_SERVER['HTTP_X_FORWARDED_FOR'];
    else return $_SERVER['REMOTE_ADDR'];
}

// Check if IP is in company network
function ip_in_range($ip, $range) {
    if (strpos($range, '/') !== false) {
        list($subnet, $bits) = explode('/', $range);
        $ip = ip2long($ip); 
        $subnet = ip2long($subnet);
        $mask = -1 << (32 - $bits);
        $subnet &= $mask;
        return ($ip & $mask) == $subnet;
    } else {
        return $ip === $range;
    }
}

function is_on_company_wifi($user_ip, $allowed_ips) {
    foreach ($allowed_ips as $allowed) {
        if (ip_in_range($user_ip, $allowed)) {
            return true;
        }
    }
    return false;
}

$user_ip = get_user_ip();
$is_on_company_wifi = is_on_company_wifi($user_ip, $allowed_ips);

// Test the IP range calculation
function test_ip_range($ip, $range) {
    $result = ip_in_range($ip, $range);
    $ip_long = ip2long($ip);
    $range_long = ip2long(explode('/', $range)[0]);
    $mask = -1 << (32 - explode('/', $range)[1]);
    
    return [
        'ip' => $ip,
        'range' => $range,
        'result' => $result,
        'ip_long' => $ip_long,
        'range_long' => $range_long,
        'mask' => $mask,
        'ip_masked' => $ip_long & $mask,
        'range_masked' => $range_long & $mask
    ];
}

$test_result = test_ip_range($user_ip, '192.168.100.0/24');
?>

<!DOCTYPE html>
<html>
<head>
    <title>Location Debug</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h3>Location Restriction Debug</h3>
            </div>
            <div class="card-body">
                <h4>Current Connection Info:</h4>
                <table class="table table-bordered">
                    <tr>
                        <th>Your IP Address</th>
                        <td><code><?php echo $user_ip; ?></code></td>
                    </tr>
                    <tr>
                        <th>Allowed Network</th>
                        <td><code>192.168.100.0/24</code></td>
                    </tr>
                    <tr>
                        <th>Location Check Result</th>
                        <td>
                            <span class="badge <?php echo $is_on_company_wifi ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo $is_on_company_wifi ? '✅ ON COMPANY WIFI' : '❌ NOT ON COMPANY WIFI'; ?>
                            </span>
                        </td>
                    </tr>
                </table>

                <h4>Technical Details:</h4>
                <table class="table table-bordered">
                    <tr>
                        <th>IP (Decimal)</th>
                        <td><?php echo $test_result['ip_long']; ?></td>
                    </tr>
                    <tr>
                        <th>Network (Decimal)</th>
                        <td><?php echo $test_result['range_long']; ?></td>
                    </tr>
                    <tr>
                        <th>Mask</th>
                        <td><?php echo $test_result['mask']; ?></td>
                    </tr>
                    <tr>
                        <th>IP & Mask</th>
                        <td><?php echo $test_result['ip_masked']; ?></td>
                    </tr>
                    <tr>
                        <th>Network & Mask</th>
                        <td><?php echo $test_result['range_masked']; ?></td>
                    </tr>
                    <tr>
                        <th>Match Result</th>
                        <td><?php echo $test_result['result'] ? '✅ MATCH' : '❌ NO MATCH'; ?></td>
                    </tr>
                </table>

                <h4>Test Different Ranges:</h4>
                <?php
                $test_ranges = [
                    '192.168.100.0/24',
                    '192.168.100.0/16',
                    '192.168.0.0/16',
                    '192.168.100.31/32'
                ];
                
                foreach ($test_ranges as $range) {
                    $result = ip_in_range($user_ip, $range);
                    echo "<p><code>$range</code>: " . ($result ? '✅ ALLOWED' : '❌ BLOCKED') . "</p>";
                }
                ?>

                <div class="alert alert-info">
                    <h5>Next Steps:</h5>
                    <ul>
                        <li>If it shows "NOT ON COMPANY WIFI", the IP range might be wrong</li>
                        <li>Check if your IP starts with 192.168.100.</li>
                        <li>Try different network ranges above</li>
                    </ul>
                </div>

                <div class="text-center">
                    <a href="form.php" class="btn btn-primary">Test Actual Form</a>
                    <a href="index.php" class="btn btn-secondary">Back to Home</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>