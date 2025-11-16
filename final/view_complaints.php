<?php
session_start();

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "config.php";

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Handle response submission and status update (only for committee members)
if ($_SERVER["REQUEST_METHOD"] == "POST" && $_SESSION["role"] == "committee") {
    if (isset($_POST["submit_response"])) {
        $complaint_id = $_POST["complaint_id"];
        $response_text = trim($_POST["response_text"]);
        $responded_by = $_SESSION["username"];

        if (!empty($response_text)) {
            // Start transaction
            mysqli_begin_transaction($conn);
            
            try {
                // Insert response
                $sql = "INSERT INTO responses (complaint_id, user_id, response_text, responded_by) VALUES (?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "iiss", $complaint_id, $_SESSION["id"], $response_text, $responded_by);
                mysqli_stmt_execute($stmt);
                
                // Update complaint status to in_progress if it was pending
                $update_sql = "UPDATE complaints SET status = 'in_progress' WHERE id = ? AND status = 'pending'";
                $stmt = mysqli_prepare($conn, $update_sql);
                mysqli_stmt_bind_param($stmt, "i", $complaint_id);
                mysqli_stmt_execute($stmt);

                // Check if a reminder exists for this complaint
                $check_sql = "SELECT id FROM reminder WHERE complaint_id = ? AND status = 'pending'";
                $check_stmt = mysqli_prepare($conn, $check_sql);
                mysqli_stmt_bind_param($check_stmt, "i", $complaint_id);
                mysqli_stmt_execute($check_stmt);
                mysqli_stmt_store_result($check_stmt);
                
                if (mysqli_stmt_num_rows($check_stmt) == 0) {
                    // Create new 10-day reminder
                    $reminder_date = date('Y-m-d', strtotime('+10 days'));
                    $reminder_text = "Default 10-day reminder for complaint resolution.";
                    $reminder_sql = "INSERT INTO reminder (complaint_id, committee_member_id, reminder_date, reminder_text, status) 
                                   VALUES (?, ?, ?, ?, 'pending')";
                    $reminder_stmt = mysqli_prepare($conn, $reminder_sql);
                    mysqli_stmt_bind_param($reminder_stmt, "iiss", $complaint_id, $_SESSION["id"], $reminder_date, $reminder_text);
                    mysqli_stmt_execute($reminder_stmt);
                }
                
                // Commit transaction
                mysqli_commit($conn);
                header("location: view_complaints.php");
                exit();
            } catch (Exception $e) {
                // Rollback transaction on error
                mysqli_rollback($conn);
                $error = "An error occurred while submitting the response.";
            }
        }
    }
    
    if (isset($_POST["update_status"])) {
        $complaint_id = $_POST["complaint_id"];
        $new_status = $_POST["new_status"];
        
        $sql = "UPDATE complaints SET status = ?, resolved_at = CASE WHEN ? = 'resolved' THEN CURRENT_TIMESTAMP ELSE NULL END WHERE id = ?";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "ssi", $new_status, $new_status, $complaint_id);
            mysqli_stmt_execute($stmt);
            
            // Update reminder status if complaint is resolved
            if ($new_status == 'resolved') {
                $update_reminder = "UPDATE reminders SET status = 'completed' WHERE complaint_id = ?";
                $reminder_stmt = mysqli_prepare($conn, $update_reminder);
                mysqli_stmt_bind_param($reminder_stmt, "i", $complaint_id);
                mysqli_stmt_execute($reminder_stmt);
            }
            
            header("location: view_complaints.php");
            exit();
        }
    }
}

// Debug information
echo "<!-- Debug Info: User Role: " . $_SESSION["role"] . " -->";
echo "<!-- Debug Info: User ID: " . $_SESSION["id"] . " -->";

// Initialize parameters array and types string
$params = array();
$types = "";
$where_clause = "";

// Add status filter if provided
if(isset($_GET['status']) && !empty($_GET['status'])) {
    $where_clause .= " AND c.status = ?";
    $params[] = $_GET['status'];
    $types .= "s";
}

// Add category filter if provided
if(isset($_GET['category']) && !empty($_GET['category'])) {
    $where_clause .= " AND c.category_id = ?";
    $params[] = $_GET['category'];
    $types .= "i";
}

// Add department filter if provided
if(isset($_GET['department']) && !empty($_GET['department'])) {
    $where_clause .= " AND c.department_id = ?";
    $params[] = $_GET['department'];
    $types .= "i";
}

// Base query for all users
if($_SESSION["role"] == "student") {
    $sql = "SELECT c.*, 
                   u.username,
                   COALESCE(u.name, u.username) as user_name,
                   cc.name as category_name,
                   d.name as department_name
            FROM complaints c 
            JOIN users u ON c.user_id = u.id
            LEFT JOIN complaint_categories cc ON c.category_id = cc.id
            LEFT JOIN departments d ON c.department_id = d.id
            WHERE c.user_id = ?";
    array_unshift($params, $_SESSION["id"]); // Add user_id as first parameter
    $types = "i" . $types; // Add user_id type at the beginning
} elseif($_SESSION["role"] == "committee") {
    $sql = "SELECT DISTINCT c.*, 
                   u.username,
                   COALESCE(u.name, u.username) as user_name,
                   cc.name as category_name,
                   d.name as department_name,
                   CASE WHEN cd.id IS NOT NULL THEN 1 ELSE 0 END as is_assigned
            FROM complaints c 
            JOIN users u ON c.user_id = u.id
            LEFT JOIN complaint_categories cc ON c.category_id = cc.id
            LEFT JOIN departments d ON c.department_id = d.id
            LEFT JOIN committee_departments cd ON (d.id = cd.department_id AND cd.user_id = ?)
            WHERE 1=1";
    array_unshift($params, $_SESSION["id"]); // Add user_id as first parameter
    $types = "i" . $types; // Add user_id type at the beginning
} else {
    // Admin view - can see all complaints
    $sql = "SELECT c.*, 
                   u.username,
                   COALESCE(u.name, u.username) as user_name,
                   cc.name as category_name,
                   d.name as department_name
            FROM complaints c 
            JOIN users u ON c.user_id = u.id
            LEFT JOIN complaint_categories cc ON c.category_id = cc.id
            LEFT JOIN departments d ON c.department_id = d.id
            WHERE 1=1";
}

// Add where clause and order by
$sql .= $where_clause . " ORDER BY c.created_at DESC";

// Debug information
echo "<!-- Debug Info: SQL Query: " . $sql . " -->";
echo "<!-- Debug Info: Parameters: " . print_r($params, true) . " -->";
echo "<!-- Debug Info: Types string: " . $types . " -->";

// Prepare and execute the query
$stmt = mysqli_prepare($conn, $sql);
if(!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Check for SQL errors
if (!$result) {
    die("Error fetching complaints: " . mysqli_error($conn));
}

// Count the number of complaints
$complaint_count = mysqli_num_rows($result);
echo "<!-- Debug Info: Number of complaints found: " . $complaint_count . " -->";

// Store complaints in array with error checking
$complaints = [];
while($row = mysqli_fetch_assoc($result)) {
    // Ensure all required fields have at least a default value
    $row['subject'] = $row['subject'] ?? 'No Subject';
    $row['description'] = $row['description'] ?? 'No description available';
    $row['status'] = $row['status'] ?? 'pending';
    $row['usn'] = $row['usn'] ?? '';
    $row['created_at'] = $row['created_at'] ?? date('Y-m-d H:i:s');
    $complaints[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Complaints - Complaint Management System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" id="mobileMenuToggle">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3>Complaint System</h3>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-home"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="view_complaints.php">
                    <i class="fas fa-list"></i> View Complaints
                </a>
            </li>
            <?php if($_SESSION["role"] == "committee"): ?>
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
            <h2 class="page-title">All Complaints</h2>

            <!-- Filters -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <form method="GET" class="form-inline">
                        <select name="status" class="form-control mr-2">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo isset($_GET['status']) && $_GET['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="in_progress" <?php echo isset($_GET['status']) && $_GET['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="resolved" <?php echo isset($_GET['status']) && $_GET['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        </select>
                        
                        <select name="category" class="form-control mr-2">
                            <option value="">All Categories</option>
                            <?php
                            $cat_sql = "SELECT id, name FROM complaint_categories ORDER BY name";
                            $cat_result = mysqli_query($conn, $cat_sql);
                            while($category = mysqli_fetch_assoc($cat_result)) {
                                $selected = isset($_GET['category']) && $_GET['category'] == $category['id'] ? 'selected' : '';
                                echo "<option value='" . $category['id'] . "' $selected>" . htmlspecialchars($category['name']) . "</option>";
                            }
                            ?>
                        </select>
                        
                        <select name="department" class="form-control mr-2">
                            <option value="">All Departments</option>
                            <?php
                            $dept_sql = "SELECT id, name FROM departments ORDER BY name";
                            $dept_result = mysqli_query($conn, $dept_sql);
                            while($department = mysqli_fetch_assoc($dept_result)) {
                                $selected = isset($_GET['department']) && $_GET['department'] == $department['id'] ? 'selected' : '';
                                echo "<option value='" . $department['id'] . "' $selected>" . htmlspecialchars($department['name']) . "</option>";
                            }
                            ?>
                        </select>
                        
                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                        <a href="view_complaints.php" class="btn btn-secondary ml-2">Clear Filters</a>
                    </form>
                </div>
            </div>

            <!-- Complaints Table -->
            <div class="table-responsive">
                <?php if($complaint_count == 0): ?>
                    <div class="alert alert-info">
                        No complaints found. <?php if($_SESSION["role"] == "student"): ?>
                            <a href="submit_complaint.php" class="alert-link">Submit a new complaint</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Subject</th>
                                <th>Category</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Priority</th>
                                <th>Submitted By</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($result)): ?>
                            <tr <?php echo $row['is_assigned'] ? 'class="table-primary"' : ''; ?>>
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['subject']); ?></td>
                                <td><?php echo htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?></td>
                                <td>
                                    <?php 
                                    echo htmlspecialchars($row['department_name'] ?? 'Unassigned');
                                    if($_SESSION["role"] == "committee" && $row['is_assigned']) {
                                        echo ' <span class="badge badge-info">Assigned</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $row['status']; ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="priority-badge priority-<?php echo $row['priority']; ?>">
                                        <?php echo ucfirst($row['priority']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <a href="view_complaint.php?id=<?php echo $row['id']; ?>" class="btn btn-primary btn-sm">View</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        // Mobile menu toggle functionality
        document.getElementById('mobileMenuToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggle = document.getElementById('mobileMenuToggle');
            
            if (window.innerWidth <= 768 && 
                !sidebar.contains(event.target) && 
                !toggle.contains(event.target) &&
                sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        });

        function updateStatus(complaintId, newStatus) {
            // Update the status badge immediately
            const statusBadges = document.querySelectorAll(`[data-complaint-id="${complaintId}"] .status-badge`);
            statusBadges.forEach(badge => {
                // Remove all existing status classes
                badge.classList.remove('pending', 'in-progress', 'resolved', 'rejected');
                // Add new status class
                badge.classList.add(newStatus.toLowerCase().replace('_', '-'));
                // Update text
                badge.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1).replace('_', ' ');
            });

            // Send AJAX request to update status in database
            fetch('update_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `complaint_id=${complaintId}&new_status=${newStatus}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Optional: Show success message
                    console.log('Status updated successfully');
                } else {
                    // Handle error
                    console.error('Error updating status');
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }
    </script>
</body>
</html> 