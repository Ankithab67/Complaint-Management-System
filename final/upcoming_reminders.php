<?php
require_once 'config.php';
session_start();

// Check if user is logged in and is a committee member
if (!isset($_SESSION["id"]) || $_SESSION["role"] != "committee") {
    header("Location: login.php");
    exit();
}

// Handle marking reminder as done
if(isset($_POST['mark_done']) && $_SESSION["role"] == "committee") {
    $reminder_id = $_POST['reminder_id'];
    $sql = "UPDATE reminder SET status = 'completed' WHERE id = ?";
    if($stmt = mysqli_prepare($conn, $sql)){
        mysqli_stmt_bind_param($stmt, "i", $reminder_id);
        mysqli_stmt_execute($stmt);
    }
}

// Handle adding new reminder
if(isset($_POST['add_reminder']) && $_SESSION["role"] == "committee") {
    $complaint_id = $_POST['complaint_id'];
    $reminder_text = $_POST['reminder_text'];
    $reminder_date = $_POST['reminder_date'];
    
    $sql = "INSERT INTO reminder (complaint_id, committee_member_id, reminder_text, reminder_date, status) VALUES (?, ?, ?, ?, 'pending')";
    if($stmt = mysqli_prepare($conn, $sql)){
        mysqli_stmt_bind_param($stmt, "iiss", $complaint_id, $_SESSION["id"], $reminder_text, $reminder_date);
        mysqli_stmt_execute($stmt);
    }
}

// Get all upcoming reminders for the logged-in committee member
$sql = "SELECT r.*, c.subject as complaint_subject, c.description as complaint_description 
        FROM reminder r 
        JOIN complaints c ON r.complaint_id = c.id 
        WHERE r.committee_member_id = ? 
        AND r.status != 'acknowledged'
        AND r.reminder_date >= CURRENT_DATE()
        ORDER BY r.reminder_date ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION["id"]);
$stmt->execute();
$reminders = $stmt->get_result();

// Get all pending complaints for the dropdown
$sql = "SELECT id, subject FROM complaints WHERE status = 'pending' ORDER BY created_at DESC";
$complaints = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upcoming Reminders - Complaint Management System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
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
                <a class="nav-link active" href="upcoming_reminders.php">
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
            <h2 class="page-title">Upcoming Reminders</h2>
            
            <?php if (isset($_SESSION['success_msg'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger"><?php echo $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?></div>
            <?php endif; ?>

            <!-- Upcoming Reminders Section -->
            <div class="reminder-section">
                <h2>Active Reminders</h2>
                <div class="table-responsive">
                    <table class="reminder-table">
                        <thead>
                            <tr>
                                <th>Complaint</th>
                                <th>Reminder Date</th>
                                <th>Reminder Text</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($reminders->num_rows > 0): ?>
                                <?php while ($row = $reminders->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['complaint_subject']); ?></td>
                                        <td class="reminder-date"><?php echo date('m/d/Y', strtotime($row['reminder_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['reminder_text'] ?? 'No text provided'); ?></td>
                                        <td>
                                            <span class="reminder-status <?php echo strtolower($row['status']); ?>">
                                                <?php echo ucfirst($row['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if($_SESSION["role"] == "committee"): ?>
                                            <form method="post" class="d-inline">
                                                <input type="hidden" name="reminder_id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" name="mark_done" class="btn-mark-done">
                                                    Mark Done
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">No pending reminders found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Set New Reminder Section -->
            <?php if($_SESSION["role"] == "committee"): ?>
            <div class="set-reminder-form">
                <h2>Set New Reminder</h2>
                <form method="post" action="">
                    <div class="form-group">
                        <label for="complaint_id">Select Complaint</label>
                        <select class="form-control custom-select" name="complaint_id" id="complaint_id" required>
                            <option value="" disabled selected>-- Select a complaint --</option>
                            <?php while ($complaint = $complaints->fetch_assoc()): ?>
                                <option value="<?php echo $complaint['id']; ?>">
                                    <?php echo htmlspecialchars($complaint['subject']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="reminder_text">Reminder Text</label>
                        <textarea class="form-control" name="reminder_text" id="reminder_text" rows="3" placeholder="Enter reminder details..." required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="reminder_date">Reminder Date</label>
                        <input type="date" class="form-control" name="reminder_date" id="reminder_date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <button type="submit" name="add_reminder" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Reminder
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html> 