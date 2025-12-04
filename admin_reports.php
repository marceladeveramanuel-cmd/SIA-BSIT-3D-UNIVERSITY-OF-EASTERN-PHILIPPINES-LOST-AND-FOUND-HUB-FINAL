<?php
session_start();
require_once 'database.php';

// Admin authentication function
function requireAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        header('Location: index.php');
        exit();
    }
}

// Check if user is admin
requireAdmin();

// Handle report generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_report'])) {
    $report_type = $_POST['report_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $format = $_POST['format'];
    
    // Generate report data based on type
    $report_data = generateReportData($report_type, $start_date, $end_date, $conn);
    
    if ($format === 'csv') {
        exportToCSV($report_data, $report_type, $start_date, $end_date);
    } else {
        exportToPDF($report_data, $report_type, $start_date, $end_date);
    }
    exit();
}

function generateReportData($type, $start_date, $end_date, $conn) {
    $data = [];
    
    switch ($type) {
        case 'user_activity':
            $sql = "SELECT 
                    u.username,
                    u.email,
                    u.created_at as registration_date,
                    COUNT(DISTINCT i.id) as items_posted,
                    COUNT(DISTINCT c.id) as claims_made,
                    MAX(COALESCE(i.created_at, c.created_at)) as last_activity
                    FROM User u
                    LEFT JOIN Item i ON u.id = i.user_id AND i.created_at BETWEEN ? AND ?
                    LEFT JOIN Claim cl ON u.id = cl.user_id AND cl.created_at BETWEEN ? AND ?
                    GROUP BY u.id, u.username, u.email, u.created_at
                    ORDER BY items_posted DESC, claims_made DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssss", $start_date, $end_date, $start_date, $end_date);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
            
        case 'item_statistics':
            $sql = "SELECT 
                    i.title,
                    i.description,
                    i.status,
                    i.location_found_lost,
                    i.created_at,
                    c.name as category,
                    u.username as posted_by,
                    (SELECT COUNT(*) FROM Claim WHERE item_id = i.id) as claim_count
                    FROM Item i
                    LEFT JOIN Category c ON i.category_id = c.id
                    LEFT JOIN User u ON i.user_id = u.id
                    WHERE i.created_at BETWEEN ? AND ?
                    ORDER BY i.created_at DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $start_date, $end_date);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
            
        case 'claim_analysis':
            $sql = "SELECT 
                    c.status,
                    c.created_at,
                    c.resolved_at,
                    i.title as item_title,
                    i.status as item_status,
                    u1.username as claimed_by,
                    u2.username as item_owner,
                    DATEDIFF(COALESCE(c.resolved_at, NOW()), c.created_at) as days_to_resolve
                    FROM Claim c
                    JOIN Item i ON c.item_id = i.id
                    JOIN User u1 ON c.user_id = u1.id
                    JOIN User u2 ON i.user_id = u2.id
                    WHERE c.created_at BETWEEN ? AND ?
                    ORDER BY c.created_at DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $start_date, $end_date);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
            
        case 'system_overview':
            // Overall statistics
            $sql = "SELECT 
                    (SELECT COUNT(*) FROM User WHERE created_at BETWEEN ? AND ?) as new_users,
                    (SELECT COUNT(*) FROM Item WHERE created_at BETWEEN ? AND ?) as new_items,
                    (SELECT COUNT(*) FROM Item WHERE status = 'claimed' AND created_at BETWEEN ? AND ?) as items_claimed,
                    (SELECT COUNT(*) FROM Claim WHERE created_at BETWEEN ? AND ?) as claims_made,
                    (SELECT COUNT(*) FROM Claim WHERE status = 'approved' AND created_at BETWEEN ? AND ?) as claims_approved";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssssss", $start_date, $end_date, $start_date, $end_date, 
                            $start_date, $end_date, $start_date, $end_date, $start_date, $end_date);
            $stmt->execute();
            $result = $stmt->get_result();
            $data = $result->fetch_assoc();
            break;
    }
    
    return $data;
}

function exportToCSV($data, $report_type, $start_date, $end_date) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $report_type . '_' . $start_date . '_to_' . $end_date . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    if (!empty($data)) {
        // Add headers
        fputcsv($output, array_keys($data[0]));
        
        // Add data
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
    }
    
    fclose($output);
}

function exportToPDF($data, $report_type, $start_date, $end_date) {
    // Simple PDF generation using HTML output
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $report_type . '_' . $start_date . '_to_' . $end_date . '.pdf"');
    
    // HTML content that can be printed as PDF
    echo "<html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
            .summary { background: #f9f9f9; padding: 15px; margin: 10px 0; border-radius: 5px; }
            table { width: 100%; border-collapse: collapse; margin: 10px 0; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>UEP Lost and Found - " . ucfirst(str_replace('_', ' ', $report_type)) . " Report</h1>
            <p>Period: $start_date to $end_date</p>
            <p>Generated on: " . date('Y-m-d H:i:s') . "</p>
        </div>";
    
    if ($report_type === 'system_overview') {
        echo "<div class='summary'>
                <h3>System Overview</h3>
                <p><strong>New Users:</strong> " . $data['new_users'] . "</p>
                <p><strong>New Items:</strong> " . $data['new_items'] . "</p>
                <p><strong>Items Claimed:</strong> " . $data['items_claimed'] . "</p>
                <p><strong>Claims Made:</strong> " . $data['claims_made'] . "</p>
                <p><strong>Claims Approved:</strong> " . $data['claims_approved'] . "</p>
              </div>";
    } else {
        echo "<table>
                <thead>
                    <tr>";
        if (!empty($data)) {
            foreach (array_keys($data[0]) as $column) {
                echo "<th>" . ucfirst(str_replace('_', ' ', $column)) . "</th>";
            }
        }
        echo "      </tr>
                </thead>
                <tbody>";
        
        foreach ($data as $row) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
            echo "</tr>";
        }
        
        echo "  </tbody>
              </table>";
    }
    
    echo "</body></html>";
}

// ANALYTICS DATA
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// Overall Statistics
$stats = [
    'total_users' => 0,
    'total_items' => 0,
    'total_claims' => 0,
    'recovery_rate' => 0,
    'active_users' => 0
];

// User Statistics
$sql = "SELECT COUNT(*) as count FROM User";
$result = $conn->query($sql);
if ($result) $stats['total_users'] = $result->fetch_assoc()['count'];

// Item Statistics
$sql = "SELECT COUNT(*) as count FROM Item";
$result = $conn->query($sql);
if ($result) $stats['total_items'] = $result->fetch_assoc()['count'];

// Claim Statistics
$sql = "SELECT COUNT(*) as count FROM Claim";
$result = $conn->query($sql);
if ($result) $stats['total_claims'] = $result->fetch_assoc()['count'];

// Recovery Rate
$sql = "SELECT 
        (SELECT COUNT(*) FROM Item WHERE status = 'claimed') as claimed,
        (SELECT COUNT(*) FROM Item WHERE status IN ('lost', 'found')) as total_active";
$result = $conn->query($sql);
if ($result && $row = $result->fetch_assoc()) {
    $claimed = $row['claimed'];
    $total_active = $row['total_active'];
    $stats['recovery_rate'] = $total_active > 0 ? round(($claimed / $total_active) * 100, 1) : 0;
}

// Active Users
$sql = "SELECT COUNT(DISTINCT user_id) as count FROM Item WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
$result = $conn->query($sql);
if ($result) $stats['active_users'] = $result->fetch_assoc()['count'];

// Monthly Growth Data
$monthly_data = [];
$sql = "SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as items,
        COUNT(DISTINCT user_id) as users,
        SUM(CASE WHEN status = 'claimed' THEN 1 ELSE 0 END) as claimed
        FROM Item 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month DESC
        LIMIT 6";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $monthly_data[] = $row;
    }
}
$monthly_data = array_reverse($monthly_data);

// Category Distribution
$category_data = [];
$sql = "SELECT 
        COALESCE(c.name, 'Uncategorized') as category,
        COUNT(i.id) as item_count,
        ROUND((COUNT(i.id) * 100.0 / (SELECT COUNT(*) FROM Item)), 1) as percentage
        FROM Item i
        LEFT JOIN Category c ON i.category_id = c.id
        GROUP BY COALESCE(c.name, 'Uncategorized')
        ORDER BY item_count DESC
        LIMIT 10";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $category_data[] = $row;
    }
}

// Status Distribution
$status_data = [];
$sql = "SELECT 
        status,
        COUNT(*) as count,
        ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM Item)), 1) as percentage
        FROM Item 
        GROUP BY status
        ORDER BY count DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $status_data[] = $row;
    }
}

// User Activity
$user_activity = [];
$sql = "SELECT 
        u.username,
        u.email,
        COUNT(i.id) as items_posted,
        COUNT(c.id) as claims_made,
        MAX(i.created_at) as last_activity
        FROM User u
        LEFT JOIN Item i ON u.id = i.user_id
        LEFT JOIN Claim c ON u.id = c.user_id
        GROUP BY u.id, u.username, u.email
        ORDER BY items_posted DESC, claims_made DESC
        LIMIT 15";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $user_activity[] = $row;
    }
}

// Popular Locations
$location_data = [];
$sql = "SELECT 
        location_found_lost as location,
        COUNT(*) as item_count
        FROM Item 
        WHERE location_found_lost IS NOT NULL AND location_found_lost != ''
        GROUP BY location_found_lost
        ORDER BY item_count DESC
        LIMIT 10";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $location_data[] = $row;
    }
}

// Claim Success Rate
$claim_stats = [];
$sql = "SELECT 
        status,
        COUNT(*) as count
        FROM Claim 
        GROUP BY status";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $claim_stats[] = $row;
    }
}

$total_claims = array_sum(array_column($claim_stats, 'count'));
$approved_claims = 0;
foreach ($claim_stats as $stat) {
    if ($stat['status'] === 'approved') {
        $approved_claims = $stat['count'];
        break;
    }
}
$claim_success_rate = $total_claims > 0 ? round(($approved_claims / $total_claims) * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics & Reports - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #34495e;
            --accent: #3498db;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --info: #17a2b8;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .admin-container {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            margin-top: 2rem;
            margin-bottom: 2rem;
        }
        
        .stats-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border-left: 4px solid var(--accent);
        }
        
        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }
        
        .chart-container {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
            height: 100%;
        }
        
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .analytics-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 2rem;
            border-radius: 15px 15px 0 0;
            margin: -1.5rem -1.5rem 2rem -1.5rem;
        }
        
        .metric-card {
            text-align: center;
            padding: 1.5rem;
        }
        
        .metric-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            opacity: 0.8;
        }
        
        .report-form {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
        }
        
        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
        }
        
        .nav-tabs .nav-link {
            color: var(--primary);
            font-weight: 500;
        }
        
        .table th {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, var(--primary), var(--secondary));">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-search me-2"></i>UEP Lost & Found
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link mx-2" href="index.php">
                    <i class="fas fa-home me-1"></i>Home
                </a>
                <a class="nav-link mx-2" href="admin.php">
                    <i class="fas fa-user-shield me-1"></i>Admin
                </a>
                <a class="nav-link mx-2 active" href="admin_reports.php">
                    <i class="fas fa-chart-bar me-1"></i>Analytics
                </a>
                <span class="nav-link mx-2 text-warning">
                    <i class="fas fa-crown me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                </span>
                <a class="nav-link mx-2" href="logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="admin-container">
            <div class="p-4">
                <!-- Header -->
                <div class="analytics-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="display-5 fw-bold mb-2">
                                <i class="fas fa-chart-line me-3"></i>Analytics & Reports Dashboard
                            </h1>
                            <p class="lead mb-0">Comprehensive insights and automated reporting</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="btn-group">
                                <a href="admin.php" class="btn btn-outline-light">
                                    <i class="fas fa-cog me-1"></i>Manage System
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <ul class="nav nav-tabs mb-4" id="dashboardTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="analytics-tab" data-bs-toggle="tab" data-bs-target="#analytics" type="button" role="tab">
                            <i class="fas fa-chart-bar me-2"></i>Analytics
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="reports-tab" data-bs-toggle="tab" data-bs-target="#reports" type="button" role="tab">
                            <i class="fas fa-file-alt me-2"></i>Report Generator
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="dashboardTabsContent">
                    <!-- Analytics Tab -->
                    <div class="tab-pane fade show active" id="analytics" role="tabpanel">
                        <!-- Key Metrics -->
                        <div class="row mb-5">
                            <div class="col-md-2 col-6 mb-3">
                                <div class="card stats-card h-100">
                                    <div class="card-body text-center metric-card">
                                        <i class="fas fa-users metric-icon text-primary"></i>
                                        <div class="stats-number"><?php echo $stats['total_users']; ?></div>
                                        <p class="text-muted small mb-0">Total Users</p>
                                        <small class="text-success">
                                            <i class="fas fa-user-check me-1"></i><?php echo $stats['active_users']; ?> active
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2 col-6 mb-3">
                                <div class="card stats-card h-100">
                                    <div class="card-body text-center metric-card">
                                        <i class="fas fa-boxes metric-icon text-success"></i>
                                        <div class="stats-number"><?php echo $stats['total_items']; ?></div>
                                        <p class="text-muted small mb-0">Total Items</p>
                                        <small class="text-info">
                                            <i class="fas fa-chart-line me-1"></i><?php echo count($monthly_data) > 0 ? end($monthly_data)['items'] : 0; ?> this month
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2 col-6 mb-3">
                                <div class="card stats-card h-100">
                                    <div class="card-body text-center metric-card">
                                        <i class="fas fa-hand-holding-heart metric-icon text-info"></i>
                                        <div class="stats-number"><?php echo $stats['total_claims']; ?></div>
                                        <p class="text-muted small mb-0">Total Claims</p>
                                        <small class="text-warning">
                                            <i class="fas fa-percentage me-1"></i><?php echo $claim_success_rate; ?>% success rate
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2 col-6 mb-3">
                                <div class="card stats-card h-100">
                                    <div class="card-body text-center metric-card">
                                        <i class="fas fa-trophy metric-icon text-warning"></i>
                                        <div class="stats-number"><?php echo $stats['recovery_rate']; ?>%</div>
                                        <p class="text-muted small mb-0">Recovery Rate</p>
                                        <small class="text-success">
                                            <i class="fas fa-arrow-up me-1"></i>Overall success
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2 col-6 mb-3">
                                <div class="card stats-card h-100">
                                    <div class="card-body text-center metric-card">
                                        <i class="fas fa-chart-pie metric-icon text-danger"></i>
                                        <div class="stats-number"><?php echo count($category_data); ?></div>
                                        <p class="text-muted small mb-0">Categories</p>
                                        <small class="text-primary">
                                            <i class="fas fa-tags me-1"></i>Active categories
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2 col-6 mb-3">
                                <div class="card stats-card h-100">
                                    <div class="card-body text-center metric-card">
                                        <i class="fas fa-map-marker-alt metric-icon text-secondary"></i>
                                        <div class="stats-number"><?php echo count($location_data); ?></div>
                                        <p class="text-muted small mb-0">Locations</p>
                                        <small class="text-info">
                                            <i class="fas fa-location-arrow me-1"></i>Active areas
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Charts Row 1 -->
                        <div class="row mb-4">
                            <div class="col-md-6 mb-4">
                                <div class="chart-container">
                                    <h5 class="fw-bold mb-3">
                                        <i class="fas fa-chart-line me-2 text-primary"></i>Monthly Activity
                                    </h5>
                                    <canvas id="monthlyChart" height="250"></canvas>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-4">
                                <div class="chart-container">
                                    <h5 class="fw-bold mb-3">
                                        <i class="fas fa-chart-pie me-2 text-success"></i>Category Distribution
                                    </h5>
                                    <canvas id="categoryChart" height="250"></canvas>
                                </div>
                            </div>
                        </div>

                        <!-- Charts Row 2 -->
                        <div class="row mb-4">
                            <div class="col-md-6 mb-4">
                                <div class="chart-container">
                                    <h5 class="fw-bold mb-3">
                                        <i class="fas fa-chart-bar me-2 text-info"></i>Item Status Distribution
                                    </h5>
                                    <canvas id="statusChart" height="250"></canvas>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-4">
                                <div class="chart-container">
                                    <h5 class="fw-bold mb-3">
                                        <i class="fas fa-hand-holding-heart me-2 text-warning"></i>Claim Statistics
                                    </h5>
                                    <canvas id="claimChart" height="250"></canvas>
                                </div>
                            </div>
                        </div>

                        <!-- Data Tables -->
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <div class="chart-container">
                                    <h5 class="fw-bold mb-3">
                                        <i class="fas fa-users me-2 text-primary"></i>Top Active Users
                                    </h5>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover">
                                            <thead>
                                                <tr>
                                                    <th>User</th>
                                                    <th>Items</th>
                                                    <th>Claims</th>
                                                    <th>Last Active</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($user_activity as $user): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                                    </td>
                                                    <td><span class="badge bg-primary"><?php echo $user['items_posted']; ?></span></td>
                                                    <td><span class="badge bg-info"><?php echo $user['claims_made']; ?></span></td>
                                                    <td><small class="text-muted"><?php echo $user['last_activity'] ? date('M j, Y', strtotime($user['last_activity'])) : 'Never'; ?></small></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 mb-4">
                                <div class="chart-container">
                                    <h5 class="fw-bold mb-3">
                                        <i class="fas fa-map-marker-alt me-2 text-success"></i>Popular Locations
                                    </h5>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Location</th>
                                                    <th>Items</th>
                                                    <th>Percentage</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($location_data as $location): 
                                                    $percentage = round(($location['item_count'] / $stats['total_items']) * 100, 1);
                                                ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($location['location']); ?></td>
                                                    <td><span class="badge bg-success"><?php echo $location['item_count']; ?></span></td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="progress flex-grow-1 me-2" style="height: 6px;">
                                                                <div class="progress-bar bg-success" style="width: <?php echo $percentage; ?>%"></div>
                                                            </div>
                                                            <small class="text-muted"><?php echo $percentage; ?>%</small>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Reports Tab -->
                    <div class="tab-pane fade" id="reports" role="tabpanel">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="report-form">
                                    <h4 class="fw-bold mb-4">
                                        <i class="fas fa-cogs me-2"></i>Report Generator
                                    </h4>
                                    <form method="POST" action="">
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Report Type</label>
                                                <select class="form-select" name="report_type" required>
                                                    <option value="user_activity">User Activity Report</option>
                                                    <option value="item_statistics">Item Statistics Report</option>
                                                    <option value="claim_analysis">Claim Analysis Report</option>
                                                    <option value="system_overview">System Overview Report</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Export Format</label>
                                                <select class="form-select" name="format" required>
                                                    <option value="csv">CSV Format</option>
                                                    <option value="pdf">PDF Format</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Start Date</label>
                                                <input type="date" class="form-control" name="start_date" value="<?php echo date('Y-m-01'); ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">End Date</label>
                                                <input type="date" class="form-control" name="end_date" value="<?php echo date('Y-m-t'); ?>" required>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <small class="text-muted">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Select the report type, date range, and export format to generate your report.
                                            </small>
                                        </div>
                                        
                                        <button type="submit" name="generate_report" class="btn btn-primary">
                                            <i class="fas fa-download me-2"></i>Generate Report
                                        </button>
                                    </form>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="chart-container">
                                    <h5 class="fw-bold mb-3">
                                        <i class="fas fa-lightbulb me-2 text-warning"></i>Report Types
                                    </h5>
                                    <div class="list-group">
                                        <div class="list-group-item border-0">
                                            <h6 class="fw-bold text-primary">User Activity</h6>
                                            <small class="text-muted">Detailed user engagement and activity metrics</small>
                                        </div>
                                        <div class="list-group-item border-0">
                                            <h6 class="fw-bold text-success">Item Statistics</h6>
                                            <small class="text-muted">Comprehensive item posting and status analysis</small>
                                        </div>
                                        <div class="list-group-item border-0">
                                            <h6 class="fw-bold text-info">Claim Analysis</h6>
                                            <small class="text-muted">Claim processing and resolution statistics</small>
                                        </div>
                                        <div class="list-group-item border-0">
                                            <h6 class="fw-bold text-warning">System Overview</h6>
                                            <small class="text-muted">Overall system performance and metrics</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="text-center text-white py-3 mt-3">
        <p class="mb-0 small">&copy; 2024 UEP Lost and Found Hub - Analytics & Reports</p>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Monthly Growth Chart
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        const monthlyChart = new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($monthly_data, 'month')); ?>,
                datasets: [
                    {
                        label: 'Items Posted',
                        data: <?php echo json_encode(array_column($monthly_data, 'items')); ?>,
                        borderColor: '#3498db',
                        backgroundColor: 'rgba(52, 152, 219, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Active Users',
                        data: <?php echo json_encode(array_column($monthly_data, 'users')); ?>,
                        borderColor: '#27ae60',
                        backgroundColor: 'rgba(39, 174, 96, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Items Claimed',
                        data: <?php echo json_encode(array_column($monthly_data, 'claimed')); ?>,
                        borderColor: '#f39c12',
                        backgroundColor: 'rgba(243, 156, 18, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });

        // Category Distribution Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryChart = new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($category_data, 'category')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($category_data, 'item_count')); ?>,
                    backgroundColor: [
                        '#3498db', '#27ae60', '#f39c12', '#e74c3c', '#9b59b6',
                        '#1abc9c', '#d35400', '#c0392b', '#16a085', '#2980b9'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'right',
                    }
                }
            }
        });

        // Status Distribution Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        const statusChart = new Chart(statusCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($status_data, 'status')); ?>,
                datasets: [{
                    label: 'Items',
                    data: <?php echo json_encode(array_column($status_data, 'count')); ?>,
                    backgroundColor: [
                        '#f39c12', '#e74c3c', '#27ae60', '#3498db', '#95a5a6'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });

        // Claim Statistics Chart
        const claimCtx = document.getElementById('claimChart').getContext('2d');
        const claimChart = new Chart(claimCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode(array_column($claim_stats, 'status')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($claim_stats, 'count')); ?>,
                    backgroundColor: [
                        '#27ae60', '#e74c3c', '#f39c12', '#3498db'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });
    </script>
</body>
</html>