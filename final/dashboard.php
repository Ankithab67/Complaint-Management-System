<?php
// Initialize the session
session_start();

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log access attempt with detailed information
$log = fopen("dashboard_log.txt", "a");
fwrite($log, "\n" . str_repeat("-", 50) . "\n");
fwrite($log, date('[Y-m-d H:i:s] ') . "Dashboard access attempt\n");
fwrite($log, "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "\n");
fwrite($log, "HTTP_REFERER: " . (isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'Not set') . "\n");
fwrite($log, "Session data: " . print_r($_SESSION, true) . "\n");
fclose($log);

// Check if the user is logged in, if not then redirect to login page
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    $log = fopen("dashboard_log.txt", "a");
    fwrite($log, date('[Y-m-d H:i:s] ') . "Access denied - User not logged in\n");
    fwrite($log, "Redirecting to login.php\n\n");
    fclose($log);
    
    // Ensure all output buffers are cleared
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    header("location: login.php");
    exit;
}

// Log successful access
$log = fopen("dashboard_log.txt", "a");
fwrite($log, date('[Y-m-d H:i:s] ') . "Access granted for user: " . $_SESSION["username"] . "\n");
fwrite($log, "User role: " . $_SESSION["role"] . "\n");
fwrite($log, "User ID: " . $_SESSION["id"] . "\n\n");
fclose($log);

// Include database configuration
require_once "config.php";

// Verify database connection
if (!$conn) {
    $log = fopen("dashboard_log.txt", "a");
    fwrite($log, date('[Y-m-d H:i:s] ') . "Database connection failed\n");
    fwrite($log, "Error: " . mysqli_connect_error() . "\n\n");
    fclose($log);
    die("Connection failed: " . mysqli_connect_error());
}

// Create complaints table if not exists
$sql = "CREATE TABLE IF NOT EXISTS complaints (
    id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    usn VARCHAR(20),
    status ENUM('pending', 'in_progress', 'resolved') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
)";

mysqli_query($conn, $sql);

// Process form submission for new complaint
if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST["submit_complaint"]) && $_SESSION["role"] == "student"){
        $subject = trim($_POST["subject"]);
        $description = trim($_POST["description"]);
        $category_id = trim($_POST["category_id"]);
        $department_id = trim($_POST["department_id"]);
        $location = trim($_POST["location"]);
        $usn = trim($_POST["usn"]);
        $priority = trim($_POST["priority"]);
        
        if(!empty($subject) && !empty($description)){
            // Start transaction
            mysqli_begin_transaction($conn);
            
            try {
                // Insert the complaint
                $sql = "INSERT INTO complaints (user_id, subject, description, category_id, department_id, location, usn, priority) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "issiisss", $_SESSION["id"], $subject, $description, $category_id, $department_id, $location, $usn, $priority);
                mysqli_stmt_execute($stmt);
                
                // Get the complaint ID
                $complaint_id = mysqli_insert_id($conn);
                
                // Handle file uploads
                if(isset($_FILES['files']) && !empty($_FILES['files']['name'][0])) {
                    $upload_dir = "uploads/complaints/";
                    
                    // Create directory if it doesn't exist
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    foreach($_FILES['files']['tmp_name'] as $key => $tmp_name) {
                        if($_FILES['files']['error'][$key] === 0) {
                            $file_name = $_FILES['files']['name'][$key];
                            $file_type = $_FILES['files']['type'][$key];
                            
                            // Generate unique filename
                            $unique_name = uniqid() . '_' . $file_name;
                            $file_path = $upload_dir . $unique_name;
                            
                            if(move_uploaded_file($tmp_name, $file_path)) {
                                $sql = "INSERT INTO complaint_files (complaint_id, file_name, file_path, file_type, uploaded_by) 
                                        VALUES (?, ?, ?, ?, ?)";
                                $stmt = mysqli_prepare($conn, $sql);
                                mysqli_stmt_bind_param($stmt, "isssi", $complaint_id, $file_name, $file_path, $file_type, $_SESSION['id']);
                                mysqli_stmt_execute($stmt);
                            }
                        }
                    }
                }
                
                // Commit transaction
                mysqli_commit($conn);
                
                // Redirect to the complaint view page
                header("location: view_complaint.php?id=" . $complaint_id);
                exit();
            } catch (Exception $e) {
                // Rollback transaction on error
                mysqli_rollback($conn);
                $error = "An error occurred while submitting the complaint: " . $e->getMessage();
            }
        }
    } elseif(isset($_POST["add_reminder"]) && $_SESSION["role"] == "committee") {
        $complaint_id = $_POST["complaint_id"];
        $reminder_text = trim($_POST["reminder_text"]);
        $reminder_date = $_POST["reminder_date"];
        
        if(!empty($reminder_text) && !empty($reminder_date)){
            $sql = "INSERT INTO reminder (complaint_id, committee_member_id, reminder_date, reminder_text, status) 
                    VALUES (?, ?, ?, ?, 'pending')";
            if($stmt = mysqli_prepare($conn, $sql)){
                mysqli_stmt_bind_param($stmt, "iiss", $complaint_id, $_SESSION["id"], $reminder_date, $reminder_text);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
    }
}

// Get statistics for committee dashboard
if($_SESSION["role"] == "committee") {
    // Get complaint statistics
    $stats = array();
    
    // Total complaints
    $sql = "SELECT COUNT(*) as total FROM complaints";
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    $stats['total'] = $row['total'];
    
    // Status counts
    $sql = "SELECT status, COUNT(*) as count FROM complaints GROUP BY status";
    $result = mysqli_query($conn, $sql);
    $status_counts = array();
    while($row = mysqli_fetch_assoc($result)) {
        $status_counts[$row['status']] = $row['count'];
    }
    $stats['pending'] = $status_counts['pending'] ?? 0;
    $stats['in_progress'] = $status_counts['in_progress'] ?? 0;
    $stats['resolved'] = $status_counts['resolved'] ?? 0;
    
    // Priority counts
    $sql = "SELECT priority, COUNT(*) as count FROM complaints GROUP BY priority";
    $result = mysqli_query($conn, $sql);
    $priority_counts = array();
    while($row = mysqli_fetch_assoc($result)) {
        $priority_counts[$row['priority']] = $row['count'];
    }
    $stats['high_priority'] = $priority_counts['high'] ?? 0;
    $stats['medium_priority'] = $priority_counts['medium'] ?? 0;
    $stats['low_priority'] = $priority_counts['low'] ?? 0;
}

// Get complaints based on filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$where_clause = '';

if ($filter == 'pending') {
    $where_clause = " AND c.status = 'pending'";
} elseif ($filter == 'resolved') {
    $where_clause = " AND c.status = 'resolved'";
}

// Get recent complaints with filter
if ($_SESSION["role"] == "committee") {
    $sql = "SELECT DISTINCT c.*, u.username, cc.name as category_name, d.name as department_name 
            FROM complaints c 
            JOIN users u ON c.user_id = u.id
            LEFT JOIN complaint_categories cc ON c.category_id = cc.id
            LEFT JOIN departments d ON c.department_id = d.id
            LEFT JOIN committee_departments cd ON (d.id = cd.department_id AND cd.user_id = ?)
            WHERE (cd.id IS NOT NULL OR NOT EXISTS (
                SELECT 1 FROM committee_departments WHERE user_id = ?
            ))" . $where_clause . " 
            ORDER BY c.created_at DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $_SESSION["id"], $_SESSION["id"]);
} else {
    $sql = "SELECT c.*, u.username 
            FROM complaints c 
            JOIN users u ON c.user_id = u.id 
            WHERE c.user_id = ? " . $where_clause . 
            " ORDER BY c.created_at DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $_SESSION["id"]);
}

mysqli_stmt_execute($stmt);
$recent_complaints = mysqli_stmt_get_result($stmt);

// Fetch student's complaints if user is a student
if($_SESSION["role"] == "student"){
    $sql = "SELECT c.*, COUNT(r.id) as response_count 
            FROM complaints c 
            LEFT JOIN responses r ON c.id = r.complaint_id 
            WHERE c.user_id = ? 
            GROUP BY c.id 
            ORDER BY c.created_at DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $_SESSION["id"]);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $my_complaints = mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Get complaint statistics
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'in-progress' THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
FROM complaints";

if ($_SESSION['role'] == 'student') {
    $stats_sql .= " WHERE user_id = " . $_SESSION['id'];
}

$stats_result = mysqli_query($conn, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);

// Get complaints by category
$category_sql = "SELECT cc.name as category, COUNT(*) as count 
                FROM complaints c 
                JOIN complaint_categories cc ON c.category_id = cc.id 
                WHERE cc.parent_id IS NOT NULL";

if ($_SESSION['role'] == 'student') {
    $category_sql .= " AND c.user_id = " . $_SESSION['id'];
}

$category_sql .= " GROUP BY cc.name ORDER BY count DESC LIMIT 5";
$category_result = mysqli_query($conn, $category_sql);

// Get complaints by department
$dept_sql = "SELECT d.name as department, COUNT(*) as count 
             FROM complaints c 
             JOIN departments d ON c.department_id = d.id";

if ($_SESSION['role'] == 'student') {
    $dept_sql .= " WHERE c.user_id = " . $_SESSION['id'];
}

$dept_sql .= " GROUP BY d.name ORDER BY count DESC";
$dept_result = mysqli_query($conn, $dept_sql);

// Get recent complaints
$complaints_sql = "SELECT c.*, cc.name as category_name, d.name as department_name, 
                         COALESCE(u.name, u.username) as user_name, u.email as user_email 
                  FROM complaints c
                  LEFT JOIN complaint_categories cc ON c.category_id = cc.id
                  LEFT JOIN departments d ON c.department_id = d.id
                  LEFT JOIN users u ON c.user_id = u.id";

if ($_SESSION['role'] == 'student') {
    $complaints_sql .= " WHERE c.user_id = " . $_SESSION['id'];
} elseif ($_SESSION['role'] == 'committee') {
    $complaints_sql .= " WHERE d.id IN (SELECT department_id FROM committee_departments WHERE user_id = " . $_SESSION['id'] . ")";
}

$complaints_sql .= " ORDER BY c.created_at DESC LIMIT 10";
$complaints_result = mysqli_query($conn, $complaints_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Complaint Management System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="styles.css">
    <style>
        :root {
            --sidebar-width: 250px;
            --primary-blue: #1976d2;
            --dark-blue: #1a237e;
            --light-gray: #f5f7fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--light-gray);
            margin: 0;
            min-height: 100vh;
        }

        /* Sidebar Styling */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--dark-blue) 0%, var(--primary-blue) 100%);
            padding: 20px;
            color: white;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 20px 0;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }

        .sidebar-header h3 {
            margin: 0;
            font-size: 20px;
            font-weight: 500;
        }

        .nav-item {
            margin-bottom: 5px;
        }

        .nav-link {
            color: rgba(255,255,255,0.8) !important;
            padding: 12px 15px;
            border-radius: 8px;
            transition: all 0.3s;
            font-size: 15px;
        }

        .nav-link:hover, .nav-link.active {
            color: white !important;
            background: rgba(255,255,255,0.1);
        }

        .nav-link i {
            width: 20px;
            margin-right: 10px;
        }

        /* Main Content Area */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
            min-height: 100vh;
        }

        /* Cards Styling */
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card h4 {
            color: var(--dark-blue);
            margin-bottom: 10px;
            font-size: 16px;
            font-weight: 600;
        }

        .stat-card .number {
            font-size: 24px;
            font-weight: bold;
            color: var(--primary-blue);
        }

        /* Table Styling */
        .custom-table {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            border-top: none;
            color: var(--dark-blue);
            font-weight: 600;
            padding: 15px;
        }

        .table td {
            padding: 15px;
            vertical-align: middle;
        }

        /* Button Styling */
        .btn-primary {
            background: var(--primary-blue);
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
        }

        .btn-primary:hover {
            background: var(--dark-blue);
        }

        /* Status Badges */
        .badge {
            padding: 8px 12px;
            border-radius: 6px;
            font-weight: 500;
        }

        .badge-pending {
            background: #fff3e0;
            color: #f57c00;
        }

        .badge-in-progress {
            background: #e3f2fd;
            color: #1976d2;
        }

        .badge-resolved {
            background: #e8f5e9;
            color: #43a047;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .toggle-sidebar {
                display: block;
            }
        }

        .stats-card {
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
            margin-bottom: 20px;
        }
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .stats-card.active {
            border: 2px solid #1976d2;
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3>Complaint System</h3>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link active" href="dashboard.php">
                    <i class="fas fa-home"></i> Dashboard
                </a>
            </li>
            <?php if($_SESSION["role"] == "student"): ?>
            <li class="nav-item">
                <a class="nav-link" href="#" data-toggle="modal" data-target="#newComplaintModal">
                    <i class="fas fa-plus-circle"></i> New Complaint
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link" href="view_complaints.php">
                    <i class="fas fa-list"></i> View Complaints
                </a>
            </li>
            <?php if($_SESSION["role"] == "committee"): ?>
            <li class="nav-item">
                <a class="nav-link" href="complaint_analytics.php">
                    <i class="fas fa-chart-bar"></i> Analytics
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="upcoming_reminders.php">
                    <i class="fas fa-bell"></i> Reminders
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <!-- Welcome Message -->
            <div class="row mb-4">
                <div class="col-12">
                    <h2>Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?>!</h2>
                    <p class="text-muted">Here's your dashboard overview</p>
                </div>
            </div>

            <?php if($_SESSION["role"] == "committee"): ?>
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <a href="?filter=all" class="text-decoration-none">
                        <div class="card stats-card <?php echo (!isset($_GET['filter']) || $_GET['filter'] == 'all') ? 'active' : ''; ?>">
                            <div class="card-body">
                                <h5 class="card-title">Total Complaints</h5>
                                <h2 class="card-text"><?php echo $stats['total']; ?></h2>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="?filter=pending" class="text-decoration-none">
                        <div class="card stats-card <?php echo (isset($_GET['filter']) && $_GET['filter'] == 'pending') ? 'active' : ''; ?>">
                            <div class="card-body">
                                <h5 class="card-title">Pending Complaints</h5>
                                <h2 class="card-text"><?php echo $stats['pending']; ?></h2>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="?filter=resolved" class="text-decoration-none">
                        <div class="card stats-card <?php echo (isset($_GET['filter']) && $_GET['filter'] == 'resolved') ? 'active' : ''; ?>">
                            <div class="card-body">
                                <h5 class="card-title">Resolved Complaints</h5>
                                <h2 class="card-text"><?php echo $stats['resolved']; ?></h2>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Recent Complaints Table -->
            <div class="custom-table mt-4">
                <h4 class="mb-4">Recent Complaints</h4>
                <?php if(mysqli_num_rows($recent_complaints) > 0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Category</th>
                                <th>Department</th>
                                <th>Submitted By</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($complaint = mysqli_fetch_assoc($recent_complaints)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($complaint['subject']); ?></td>
                                <td><?php echo htmlspecialchars($complaint['category_name'] ?? 'Uncategorized'); ?></td>
                                <td><?php echo htmlspecialchars($complaint['department_name'] ?? 'Unassigned'); ?></td>
                                <td><?php echo htmlspecialchars($complaint['username']); ?></td>
                                <td>
                                    <span class="priority-badge priority-<?php echo strtolower($complaint['priority'] ?? 'medium'); ?>">
                                        <?php echo ucfirst($complaint['priority'] ?? 'Medium'); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower(str_replace('_', '-', $complaint['status'])); ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $complaint['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($complaint['created_at'])); ?></td>
                                <td>
                                    <a href="view_complaint.php?id=<?php echo $complaint['id']; ?>" class="btn btn-primary btn-sm">View Details</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted">No complaints found. This could mean either:</p>
                <ul class="text-muted">
                    <li>There are no complaints in your assigned departments</li>
                    <li>You haven't been assigned to any departments yet</li>
                </ul>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if($_SESSION["role"] == "student"): ?>
            <!-- Student's Complaints -->
            <div class="row">
                <div class="col-12">
                    <div class="custom-table">
                        <h4 class="mb-4">My Complaints</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Status</th>
                                        <th>Responses</th>
                                        <th>Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($my_complaints as $complaint): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($complaint['subject']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $complaint['status']; ?>">
                                                <?php echo ucfirst($complaint['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $complaint['response_count']; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($complaint['created_at'])); ?></td>
                                        <td>
                                            <a href="view_complaint.php?id=<?php echo $complaint['id']; ?>" class="btn btn-sm btn-primary">
                                                View Details
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- New Complaint Modal -->
    <div class="modal fade" id="newComplaintModal" tabindex="-1" role="dialog" aria-labelledby="newComplaintModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="newComplaintModalLabel">Submit New Complaint</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" action="submit_complaint.php" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="subject">Subject</label>
                            <input type="text" class="form-control" id="subject" name="subject" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="category">Category</label>
                                    <select class="form-control" id="category" name="category_id" required>
                                        <option value="">Select Category</option>
                                        <?php
                                        $cat_sql = "SELECT id, name FROM complaint_categories ORDER BY name";
                                        $cat_result = mysqli_query($conn, $cat_sql);
                                        while($category = mysqli_fetch_assoc($cat_result)) {
                                            echo "<option value='" . $category['id'] . "'>" . htmlspecialchars($category['name']) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="department">Department</label>
                                    <select class="form-control" id="department" name="department_id" required>
                                        <option value="">Select Department</option>
                                        <?php
                                        $dept_sql = "SELECT id, name FROM departments ORDER BY name";
                                        $dept_result = mysqli_query($conn, $dept_sql);
                                        while($department = mysqli_fetch_assoc($dept_result)) {
                                            echo "<option value='" . $department['id'] . "'>" . htmlspecialchars($department['name']) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="location">Location</label>
                            <input type="text" class="form-control" id="location" name="location" 
                                   placeholder="e.g., Building A, Room 101" required>
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="4" required></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="priority">Priority Level</label>
                                    <select class="form-control" id="priority" name="priority" required>
                                        <option value="low">Low</option>
                                        <option value="medium" selected>Medium</option>
                                        <option value="high">High</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="usn">USN (Optional)</label>
                                    <input type="text" class="form-control" id="usn" name="usn">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Attachments</label>
                            <input type="file" name="files[]" class="form-control-file" multiple 
                                   accept="image/*,.pdf,.doc,.docx">
                            <small class="form-text text-muted">
                                You can upload multiple files (images, PDFs, or documents)
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" name="submit_complaint" class="btn btn-primary">Submit Complaint</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Include Bootstrap JS and its dependencies -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html> 