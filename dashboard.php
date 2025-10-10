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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .filter-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .auto-submit {
            cursor: pointer;
        }
        .export-btn {
            text-decoration: none;
        }
        .stats-card {
            transition: transform 0.2s;
        }
        .stats-card:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <!-- Header -->
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
            <div class="container">
                <a class="navbar-brand" href="#">
                    <i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard
                </a>
                <div class="navbar-nav ms-auto">
                    <span class="navbar-text me-3">
                        <i class="fas fa-user me-1"></i>Welcome, <?php echo $_SESSION['admin_username']; ?>
                    </span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-sign-out-alt me-1"></i>Logout
                    </a>
                </div>
            </div>
        </nav>

        <div class="container mt-4">
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card stats-card bg-primary text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-users fa-2x mb-2"></i>
                            <h4><?php echo count($records); ?></h4>
                            <p class="mb-0">Total Records</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card bg-success text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-user-tie fa-2x mb-2"></i>
                            <h4>
                                <?php
                                $staff_count = 0;
                                foreach ($records as $record) {
                                    if ($record['status'] === 'Staff') $staff_count++;
                                }
                                echo $staff_count;
                                ?>
                            </h4>
                            <p class="mb-0">Staff</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card bg-info text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-user-graduate fa-2x mb-2"></i>
                            <h4>
                                <?php
                                $intern_count = 0;
                                foreach ($records as $record) {
                                    if ($record['status'] === 'Intern') $intern_count++;
                                }
                                echo $intern_count;
                                ?>
                            </h4>
                            <p class="mb-0">Interns</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card bg-warning text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-calendar-day fa-2x mb-2"></i>
                            <h4>
                                <?php
                                $unique_dates = array_unique(array_column($records, 'date'));
                                echo count($unique_dates);
                                ?>
                            </h4>
                            <p class="mb-0">Days Recorded</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters and Search -->
            <div class="filter-section">
                <form method="GET" id="filterForm" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label"><i class="fas fa-search me-1"></i>Search</label>
                        <input type="text" class="form-control" name="search" placeholder="Search by name or status..." 
                               value="<?php echo $_GET['search'] ?? ''; ?>"
                               onkeyup="if (this.value.length >= 2 || this.value.length === 0) this.form.submit();">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label"><i class="fas fa-calendar me-1"></i>Date</label>
                        <input type="date" class="form-control auto-submit" name="date" 
                               value="<?php echo $_GET['date'] ?? ''; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label"><i class="fas fa-user-tag me-1"></i>Status</label>
                        <select class="form-select auto-submit" name="status">
                            <option value="">All Status</option>
                            <option value="Staff" <?php echo (($_GET['status'] ?? '') == 'Staff') ? 'selected' : ''; ?>>Staff</option>
                            <option value="Intern" <?php echo (($_GET['status'] ?? '') == 'Intern') ? 'selected' : ''; ?>>Intern</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label"><i class="fas fa-download me-1"></i>Export</label>
                        <a href="?export=csv<?php 
                            echo isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : ''; 
                            echo isset($_GET['date']) ? '&date=' . $_GET['date'] : ''; 
                            echo isset($_GET['status']) ? '&status=' . $_GET['status'] : ''; 
                        ?>" class="btn btn-success w-100 export-btn">
                            <i class="fas fa-file-csv me-1"></i>CSV
                        </a>
                    </div>
                </form>
                
                <?php if (isset($_GET['search']) || isset($_GET['date']) || isset($_GET['status'])): ?>
                <div class="mt-3">
                    <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-times me-1"></i>Clear Filters
                    </a>
                    <small class="text-muted ms-2">
                        Showing <?php echo count($records); ?> records
                        <?php 
                        if (isset($_GET['search']) && !empty($_GET['search'])) {
                            echo " for search: '" . htmlspecialchars($_GET['search']) . "'";
                        }
                        if (isset($_GET['date']) && !empty($_GET['date'])) {
                            echo " on date: " . htmlspecialchars($_GET['date']);
                        }
                        if (isset($_GET['status']) && !empty($_GET['status'])) {
                            echo " with status: " . htmlspecialchars($_GET['status']);
                        }
                        ?>
                    </small>
                </div>
                <?php endif; ?>
            </div>

            <!-- Records Table -->
            <div class="card">
                <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                    <h4 class="mb-0"><i class="fas fa-list me-2"></i>Attendance Records</h4>
                    <span class="badge bg-light text-dark"><?php echo count($records); ?> records</span>
                </div>
                <div class="card-body">
                    <?php if (empty($records)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No records found</h5>
                            <p class="text-muted">Try adjusting your filters or search criteria</p>
                            <a href="dashboard.php" class="btn btn-primary">Clear Filters</a>
                        </div>
                    <?php else: ?>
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
                                    <?php foreach ($records as $record): ?>
                                        <tr>
                                            <td><strong>#<?php echo $record['id']; ?></strong></td>
                                            <td><?php echo htmlspecialchars($record['name']); ?></td>
                                            <td>
                                                <span class="badge <?php echo $record['status'] == 'Staff' ? 'bg-primary' : 'bg-success'; ?>">
                                                    <i class="fas <?php echo $record['status'] == 'Staff' ? 'fa-user-tie' : 'fa-user-graduate'; ?> me-1"></i>
                                                    <?php echo $record['status']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($record['date'])); ?></td>
                                            <td><?php echo date('g:i A', strtotime($record['time'])); ?></td>
                                            <td><code><?php echo $record['ip_address'] ?? 'N/A'; ?></code></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="text-center mt-4">
                <a href="index.php" class="btn btn-outline-primary">
                    <i class="fas fa-home me-1"></i>Back to Home
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-submit form when dropdown or date changes
        document.addEventListener('DOMContentLoaded', function() {
            const autoSubmitElements = document.querySelectorAll('.auto-submit');
            
            autoSubmitElements.forEach(element => {
                element.addEventListener('change', function() {
                    document.getElementById('filterForm').submit();
                });
            });

            // Add loading indicator for exports
            const exportBtn = document.querySelector('.export-btn');
            if (exportBtn) {
                exportBtn.addEventListener('click', function() {
                    this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Exporting...';
                });
            }
        });
    </script>
</body>
</html>