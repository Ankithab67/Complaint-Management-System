<?php
require_once "config.php";
require_once "session.php";

// Check if user is admin
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    die("Access denied. Only administrators can access this page.");
}

// Handle department assignment
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["committee_id"]) && isset($_POST["departments"])) {
        $committee_id = $_POST["committee_id"];
        $departments = $_POST["departments"];
        
        // Start transaction
        mysqli_begin_transaction($conn);
        
        try {
            // Remove existing assignments
            $sql = "DELETE FROM committee_departments WHERE user_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $committee_id);
            mysqli_stmt_execute($stmt);
            
            // Add new assignments
            if (!empty($departments)) {
                $sql = "INSERT INTO committee_departments (user_id, department_id) VALUES (?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                foreach ($departments as $dept_id) {
                    mysqli_stmt_bind_param($stmt, "ii", $committee_id, $dept_id);
                    mysqli_stmt_execute($stmt);
                }
            }
            
            mysqli_commit($conn);
            $success = "Department assignments updated successfully.";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Error updating department assignments: " . $e->getMessage();
        }
    }
}

// Get all committee members
$sql = "SELECT id, username, name FROM users WHERE role = 'committee' ORDER BY username";
$committee_members = mysqli_query($conn, $sql);

// Get all departments
$sql = "SELECT id, name, type FROM departments ORDER BY type, name";
$departments = mysqli_query($conn, $sql);

// Get current assignments for each committee member
$assignments = array();
$sql = "SELECT user_id, department_id FROM committee_departments";
$result = mysqli_query($conn, $sql);
while ($row = mysqli_fetch_assoc($result)) {
    if (!isset($assignments[$row['user_id']])) {
        $assignments[$row['user_id']] = array();
    }
    $assignments[$row['user_id']][] = $row['department_id'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Department Assignments</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-5">
        <h2>Manage Department Assignments</h2>
        
        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="post">
            <div class="form-group">
                <label>Select Committee Member:</label>
                <select name="committee_id" class="form-control" required>
                    <option value="">Choose a committee member...</option>
                    <?php while($member = mysqli_fetch_assoc($committee_members)): ?>
                        <option value="<?php echo $member['id']; ?>">
                            <?php echo htmlspecialchars($member['username']); ?>
                            <?php echo !empty($member['name']) ? ' (' . htmlspecialchars($member['name']) . ')' : ''; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Assign Departments:</label>
                <div class="row">
                    <?php 
                    $current_type = '';
                    mysqli_data_seek($departments, 0);
                    while($dept = mysqli_fetch_assoc($departments)):
                        if ($dept['type'] != $current_type):
                            if ($current_type != '') echo '</div>';
                            $current_type = $dept['type'];
                    ?>
                        <div class="col-md-6">
                            <h5 class="mt-3"><?php echo ucfirst($current_type); ?> Departments</h5>
                    <?php endif; ?>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" 
                                       id="dept_<?php echo $dept['id']; ?>" 
                                       name="departments[]" 
                                       value="<?php echo $dept['id']; ?>">
                                <label class="custom-control-label" for="dept_<?php echo $dept['id']; ?>">
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </label>
                            </div>
                    <?php endwhile; ?>
                        </div>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">Update Assignments</button>
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </form>
        
        <div class="mt-5">
            <h3>Current Assignments</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Committee Member</th>
                        <th>Assigned Departments</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    mysqli_data_seek($committee_members, 0);
                    while($member = mysqli_fetch_assoc($committee_members)):
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($member['username']); ?></td>
                        <td>
                            <?php
                            if (isset($assignments[$member['id']])) {
                                mysqli_data_seek($departments, 0);
                                $dept_names = array();
                                while($dept = mysqli_fetch_assoc($departments)) {
                                    if (in_array($dept['id'], $assignments[$member['id']])) {
                                        $dept_names[] = $dept['name'];
                                    }
                                }
                                echo !empty($dept_names) ? htmlspecialchars(implode(", ", $dept_names)) : 'No departments assigned';
                            } else {
                                echo 'No departments assigned';
                            }
                            ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html> 