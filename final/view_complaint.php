<?php
// Include configuration and session management
require_once "config.php";
require_once "session.php";

// Validate user session
validateSession();

// Check if complaint ID is provided
if(!isset($_GET["id"]) || empty($_GET["id"])){
    header("location: dashboard.php");
    exit;
}

$complaint_id = mysqli_real_escape_string($conn, $_GET["id"]);
$error = "";
$success = "";

// First, check if the complaint exists and get its details
$sql = "SELECT c.*, 
               c.subject as display_title,
               cc.name as category_name, 
               d.name as department_name,
               COALESCE(u.name, u.username) as user_name,
               u.email as user_email 
        FROM complaints c
        LEFT JOIN complaint_categories cc ON c.category_id = cc.id
        LEFT JOIN departments d ON c.department_id = d.id
        LEFT JOIN users u ON c.user_id = u.id
        WHERE c.id = ?";

try {
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt === false) {
        throw new Exception("Error preparing statement: " . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($stmt, "i", $complaint_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Error executing statement: " . mysqli_stmt_error($stmt));
    }
    
    $result = mysqli_stmt_get_result($stmt);
    
    if(mysqli_num_rows($result) == 0) {
        header("location: dashboard.php");
        exit();
    }
    
    $complaint = mysqli_fetch_assoc($result);
    
    // Check if user has permission to view this complaint
    if($_SESSION["role"] == "student" && $complaint["user_id"] != $_SESSION["id"]){
        header("location: dashboard.php");
        exit();
    }
    
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    error_log($e->getMessage());
}

// Fetch responses for this complaint
$sql = "SELECT r.id, r.complaint_id, r.user_id, r.response_text, 
        COALESCE(r.created_at, NOW()) as created_at,
        u.username, u.role
        FROM responses r 
        JOIN users u ON r.user_id = u.id 
        WHERE r.complaint_id = ? 
        ORDER BY created_at ASC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $complaint_id);
mysqli_stmt_execute($stmt);
$responses = mysqli_stmt_get_result($stmt);

// Handle new response submission
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["add_response"])){
    $response_text = trim($_POST["response_text"]);
    
    if(!empty($response_text)){
        mysqli_begin_transaction($conn);
        
        try {
            // Insert response
            $sql = "INSERT INTO responses (complaint_id, user_id, response_text) VALUES (?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "iis", $complaint_id, $_SESSION["id"], $response_text);
            mysqli_stmt_execute($stmt);
            
            // Update complaint status if provided
            if(isset($_POST["status"]) && !empty($_POST["status"])) {
                $sql = "UPDATE complaints SET status = ? WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "si", $_POST["status"], $complaint_id);
                mysqli_stmt_execute($stmt);
            }
            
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
            
            mysqli_commit($conn);
            $success = "Response added successfully.";
            header("Location: " . $_SERVER['PHP_SELF'] . "?id=" . $complaint_id);
            exit();
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Error adding response: " . $e->getMessage();
        }
    }
}

// Get attached files
$files_sql = "SELECT * FROM complaint_files WHERE complaint_id = ? ORDER BY created_at";
$stmt = mysqli_prepare($conn, $files_sql);
mysqli_stmt_bind_param($stmt, "i", $complaint_id);
mysqli_stmt_execute($stmt);
$files_result = mysqli_stmt_get_result($stmt);

// Get updates/responses
$updates_sql = "SELECT cu.*, COALESCE(u.name, u.username) as user_name, u.role as user_role 
                FROM complaint_updates cu
                JOIN users u ON cu.user_id = u.id
                WHERE cu.complaint_id = ?
                ORDER BY cu.created_at DESC";
$stmt = mysqli_prepare($conn, $updates_sql);
mysqli_stmt_bind_param($stmt, "i", $complaint_id);
mysqli_stmt_execute($stmt);
$updates_result = mysqli_stmt_get_result($stmt);

// Process new update submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_text'])) {
    $update_text = mysqli_real_escape_string($conn, $_POST['update_text']);
    $status = isset($_POST['status']) ? mysqli_real_escape_string($conn, $_POST['status']) : null;
    
    // Insert update
    $sql = "INSERT INTO complaint_updates (complaint_id, user_id, update_text, status) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iiss", $complaint_id, $_SESSION['id'], $update_text, $status);
    
    if (mysqli_stmt_execute($stmt)) {
        // Update complaint status if provided
        if ($status) {
            $update_sql = "UPDATE complaints SET status = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "si", $status, $complaint_id);
            mysqli_stmt_execute($stmt);
        }
        
        // Handle file uploads
        if (isset($_FILES['files'])) {
            $files = $_FILES['files'];
            $upload_dir = "uploads/complaints/";
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] == 0) {
                    $file_name = $files['name'][$i];
                    $file_tmp = $files['tmp_name'][$i];
                    $file_type = $files['type'][$i];
                    
                    $unique_name = uniqid() . '_' . $file_name;
                    $file_path = $upload_dir . $unique_name;
                    
                    if (move_uploaded_file($file_tmp, $file_path)) {
                        $sql = "INSERT INTO complaint_files (complaint_id, file_name, file_path, file_type, uploaded_by) 
                                VALUES (?, ?, ?, ?, ?)";
                        $stmt = mysqli_prepare($conn, $sql);
                        mysqli_stmt_bind_param($stmt, "isssi", $complaint_id, $file_name, $file_path, $file_type, $_SESSION['id']);
                        mysqli_stmt_execute($stmt);
                    }
                }
            }
        }
        
        header("Location: " . $_SERVER['PHP_SELF'] . "?id=" . $complaint_id);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Complaint - Complaint Management System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        .priority-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .priority-high { background-color: #ffebee; color: #c62828; }
        .priority-medium { background-color: #fff3e0; color: #ef6c00; }
        .priority-low { background-color: #e8f5e9; color: #2e7d32; }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .status-pending { background-color: #fff3e0; color: #ef6c00; }
        .status-in-progress { background-color: #e3f2fd; color: #1565c0; }
        .status-resolved { background-color: #e8f5e9; color: #2e7d32; }
        
        .timeline {
            border-left: 3px solid #ccc;
            padding-left: 20px;
            margin-left: 10px;
        }
        .timeline-item {
            margin-bottom: 20px;
            position: relative;
        }
        .timeline-item::before {
            content: '';
            width: 15px;
            height: 15px;
            background: #fff;
            border: 3px solid #ccc;
            border-radius: 50%;
            position: absolute;
            left: -29px;
            top: 0;
        }
        .attachment-preview {
            max-width: 150px;
            max-height: 150px;
            margin: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 5px;
        }
        .file-icon {
            font-size: 2em;
            margin-right: 10px;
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
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-home"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="view_complaints.php">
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
            <?php if(!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if(!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <!-- Complaint Details -->
            <div class="complaint-details">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><?php echo htmlspecialchars($complaint["display_title"] ?? 'No Title'); ?></h2>
                    <span class="badge badge-<?php echo $complaint["status"] ?? 'pending'; ?>">
                        <?php echo ucfirst($complaint["status"] ?? 'Pending'); ?>
                    </span>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-6">
                        <p><strong>Category:</strong> <?php echo htmlspecialchars($complaint["category_name"] ?? 'Uncategorized'); ?></p>
                        <p><strong>Department:</strong> <?php echo htmlspecialchars($complaint["department_name"] ?? 'Unassigned'); ?></p>
                        <p><strong>Location:</strong> <?php echo htmlspecialchars($complaint["location"] ?? 'Not specified'); ?></p>
                    </div>
                    <div class="col-md-6 text-md-right">
                        <p><strong>Submitted By:</strong> <?php echo htmlspecialchars($complaint["user_name"] ?? 'Unknown'); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($complaint["user_email"] ?? 'No email'); ?></p>
                        <p><strong>Date:</strong> <?php echo date('M d, Y', strtotime($complaint["created_at"])); ?></p>
                    </div>
                </div>

                <div class="description mb-4">
                    <h5>Description:</h5>
                    <p><?php echo nl2br(htmlspecialchars($complaint["description"] ?? 'No description provided')); ?></p>
                </div>

                <?php if($_SESSION["role"] == "committee"): ?>
                    <div class="card mt-4">
                        <div class="card-body">
                            <h4 class="card-title">Add Response</h4>
                            <form method="post" enctype="multipart/form-data">
                                <div class="form-group">
                                    <label>Update Status</label>
                                    <select name="status" class="form-control">
                                        <option value="">No status change</option>
                                        <option value="pending" <?php echo $complaint["status"] == "pending" ? "selected" : ""; ?>>Pending</option>
                                        <option value="in_progress" <?php echo $complaint["status"] == "in_progress" ? "selected" : ""; ?>>In Progress</option>
                                        <option value="resolved" <?php echo $complaint["status"] == "resolved" ? "selected" : ""; ?>>Resolved</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Response Message</label>
                                    <textarea name="response_text" class="form-control" rows="4" required 
                                              placeholder="Enter your response here..."></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label>Attach Files</label>
                                    <input type="file" name="files[]" class="form-control-file" multiple 
                                           accept="image/*,.pdf,.doc,.docx">
                                    <small class="form-text text-muted">
                                        You can upload multiple files (images, PDFs, or documents)
                                    </small>
                                </div>
                                
                                <button type="submit" name="add_response" class="btn btn-primary">Submit Response</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Responses Section -->
            <div class="card mt-4">
                <div class="card-body">
                    <h4 class="card-title">Responses & Updates</h4>
                    
                    <?php if(mysqli_num_rows($responses) > 0): ?>
                        <div class="timeline">
                            <?php while($response = mysqli_fetch_assoc($responses)): ?>
                                <div class="timeline-item">
                                    <div class="card">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($response["username"]); ?></strong>
                                                    <span class="badge badge-<?php echo $response["role"]; ?> ml-2">
                                                        <?php echo ucfirst($response["role"]); ?>
                                                    </span>
                                                </div>
                                                <small class="text-muted">
                                                    <?php echo date('M d, Y h:i A', strtotime($response["created_at"])); ?>
                                                </small>
                                            </div>
                                            
                                            <?php if(isset($response["status"])): ?>
                                                <div class="mb-2">
                                                    <span class="badge badge-info">
                                                        Status updated to: <?php echo ucfirst($response["status"]); ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <p class="card-text"><?php echo nl2br(htmlspecialchars($response["response_text"])); ?></p>
                                            
                                            <?php
                                            // Get attachments for this response
                                            $file_sql = "SELECT * FROM complaint_files WHERE complaint_id = ? AND uploaded_by = ? AND created_at = ?";
                                            $file_stmt = mysqli_prepare($conn, $file_sql);
                                            mysqli_stmt_bind_param($file_stmt, "iis", $response["complaint_id"], $response["user_id"], $response["created_at"]);
                                            mysqli_stmt_execute($file_stmt);
                                            $files = mysqli_stmt_get_result($file_stmt);
                                            
                                            if(mysqli_num_rows($files) > 0):
                                            ?>
                                                <div class="attachments mt-3">
                                                    <h6>Attachments:</h6>
                                                    <div class="d-flex flex-wrap">
                                                        <?php while($file = mysqli_fetch_assoc($files)): ?>
                                                            <?php if(strpos($file['file_type'], 'image/') === 0): ?>
                                                                <a href="<?php echo htmlspecialchars($file['file_path']); ?>" 
                                                                   target="_blank" class="mr-2 mb-2">
                                                                    <img src="<?php echo htmlspecialchars($file['file_path']); ?>" 
                                                                         alt="<?php echo htmlspecialchars($file['file_name']); ?>" 
                                                                         class="img-thumbnail" style="max-width: 100px;">
                                                                </a>
                                                            <?php else: ?>
                                                                <a href="<?php echo htmlspecialchars($file['file_path']); ?>" 
                                                                   class="btn btn-sm btn-light mr-2 mb-2" target="_blank">
                                                                    <i class="fas fa-file"></i>
                                                                    <?php echo htmlspecialchars($file['file_name']); ?>
                                                                </a>
                                                            <?php endif; ?>
                                                        <?php endwhile; ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No responses yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Attachments -->
            <?php if(mysqli_num_rows($files_result) > 0): ?>
                <div class="attachments mb-3">
                    <h5>Attachments:</h5>
                    <div class="d-flex flex-wrap">
                        <?php while($file = mysqli_fetch_assoc($files_result)): ?>
                            <?php if(strpos($file['file_type'], 'image/') === 0): ?>
                                <a href="<?php echo htmlspecialchars($file['file_path']); ?>" target="_blank">
                                    <img src="<?php echo htmlspecialchars($file['file_path']); ?>" 
                                         alt="<?php echo htmlspecialchars($file['file_name']); ?>" 
                                         class="attachment-preview">
                                </a>
                            <?php else: ?>
                                <a href="<?php echo htmlspecialchars($file['file_path']); ?>" 
                                   class="btn btn-light m-1" target="_blank">
                                    <i class="far fa-file file-icon"></i>
                                    <?php echo htmlspecialchars($file['file_name']); ?>
                                </a>
                            <?php endif; ?>
                        <?php endwhile; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Updates Timeline -->
            <h4>Updates & Responses</h4>
            <div class="timeline">
                <?php if(mysqli_num_rows($updates_result) > 0): ?>
                    <?php while($update = mysqli_fetch_assoc($updates_result)): ?>
                        <div class="timeline-item">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <h6 class="card-subtitle mb-2 text-muted">
                                            <?php echo htmlspecialchars($update['user_name']); ?> 
                                            (<?php echo ucfirst($update['user_role']); ?>)
                                        </h6>
                                        <small class="text-muted">
                                            <?php echo date("F j, Y, g:i a", strtotime($update['created_at'])); ?>
                                        </small>
                                    </div>
                                    <?php if($update['status']): ?>
                                        <div class="mb-2">
                                            <span class="status-badge status-<?php echo $update['status']; ?>">
                                                Status updated to: <?php echo ucfirst($update['status']); ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                    <p class="card-text"><?php echo nl2br(htmlspecialchars($update['update_text'])); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted">No updates yet.</p>
                <?php endif; ?>
            </div>

            <!-- Add Update Form -->
            <div class="form-container mt-4">
                <h4>Add Update</h4>
                <form method="post" enctype="multipart/form-data">
                    <?php if($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'committee'): ?>
                        <div class="form-group">
                            <label>Update Status</label>
                            <select name="status" class="form-control">
                                <option value="">No status change</option>
                                <option value="pending">Pending</option>
                                <option value="in-progress">In Progress</option>
                                <option value="resolved">Resolved</option>
                            </select>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label>Update Message</label>
                        <textarea name="update_text" class="form-control" rows="4" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Attach Files</label>
                        <input type="file" name="files[]" class="form-control-file" multiple 
                               accept="image/*,.pdf,.doc,.docx">
                        <small class="form-text text-muted">
                            You can upload multiple files
                        </small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Add Update</button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html> 