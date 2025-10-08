<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

// Handle filters and search
$whereClause = "WHERE 1=1";
$params = [];

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $whereClause .= " AND (name LIKE ? OR status LIKE ?)";
    $searchTerm = "%{$_GET['search']}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (isset($_GET['date']) && !empty($_GET['date'])) {
    $whereClause .= " AND date = ?";
    $params[] = $_GET['date'];
}

if (isset($_GET['status']) && !empty($_GET['status'])) {
    $whereClause .= " AND status = ?";
    $params[] = $_GET['status'];
}

// Fetch attendance records
$stmt = $pdo->prepare("SELECT id, name, status, date, time, ip_address FROM attendance $whereClause ORDER BY date DESC, time DESC");
$stmt->execute($params);
$records = $stmt->fetchAll();

// Export functionality
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Name', 'Status', 'Date', 'Time', 'IP Address']);
    
    foreach ($records as $record) {
        fputcsv($output, [
            $record['id'],
            $record['name'],
            $record['status'],
            $record['date'],
            $record['time'],
            $record['ip_address'] ?? 'N/A',
        ]);
    }
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container-fluid">
        <!-- Header -->
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
            <div class="container">
                <a class="navbar-brand" href="#">Attendance System</a>
                <div class="navbar-nav ms-auto">
                    <span class="navbar-text me-3">
                        Welcome, <?php echo $_SESSION['admin_username']; ?>
                    </span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
                </div>
            </div>
        </nav>

        <div class="container mt-4">
            <!-- Filters and Search -->
            <div class="filter-section">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <input type="text" class="form-control" name="search" placeholder="Search name or status..." 
                               value="<?php echo $_GET['search'] ?? ''; ?>">
                    </div>
                    <div class="col-md-2">
                        <input type="date" class="form-control" name="date" value="<?php echo $_GET['date'] ?? ''; ?>">
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="Staff" <?php echo (($_GET['status'] ?? '') == 'Staff') ? 'selected' : ''; ?>>Staff</option>
                            <option value="Intern" <?php echo (($_GET['status'] ?? '') == 'Intern') ? 'selected' : ''; ?>>Intern</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                    <div class="col-md-3">
                        <a href="?export=csv<?php echo isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : ''; ?><?php echo isset($_GET['date']) ? '&date=' . $_GET['date'] : ''; ?><?php echo isset($_GET['status']) ? '&status=' . $_GET['status'] : ''; ?>" 
                           class="btn btn-success w-100 export-btn">Export CSV</a>
                    </div>
                </form>
                <div class="mt-2">
                    <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">Clear Filters</a>
                </div>
            </div>

            <!-- Records Table -->
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h4 class="mb-0">Attendance Records</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>IP Address</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($records)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center">No records found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($records as $record): ?>
                                        <tr>
                                            <td><?php echo $record['id']; ?></td>
                                            <td><?php echo htmlspecialchars($record['name']); ?></td>
                                            <td>
                                                <span class="badge <?php echo $record['status'] == 'Staff' ? 'bg-primary' : 'bg-success'; ?>">
                                                    <?php echo $record['status']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $record['date']; ?></td>
                                            <td><?php echo $record['time']; ?></td>
                                            <td><?php echo $record['ip_address'] ?? 'N/A'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-3">
                        <strong>Total Records: <?php echo count($records); ?></strong>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-3">
                <a href="index.html" class="btn btn-outline-primary">Back to Home</a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>