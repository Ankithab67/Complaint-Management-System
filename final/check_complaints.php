<?php
require_once "config.php";

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Check Results:</h2>";

// Check complaints table
$sql = "SELECT c.*, u.username, cc.name as category_name, d.name as department_name 
        FROM complaints c 
        LEFT JOIN users u ON c.user_id = u.id
        LEFT JOIN complaint_categories cc ON c.category_id = cc.id
        LEFT JOIN departments d ON c.department_id = d.id
        ORDER BY c.created_at DESC";
$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Error executing query: " . mysqli_error($conn));
}

echo "<h3>Recent Complaints:</h3>";
echo "<pre>";
while ($row = mysqli_fetch_assoc($result)) {
    print_r($row);
    echo "\n" . str_repeat("-", 50) . "\n";
}
echo "</pre>";

// Check table structure
echo "<h3>Complaints Table Structure:</h3>";
$sql = "DESCRIBE complaints";
$result = mysqli_query($conn, $sql);
echo "<pre>";
while ($row = mysqli_fetch_assoc($result)) {
    print_r($row);
}
echo "</pre>";

// Get session info if available
session_start();
echo "<h3>Current Session Info:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Check complaints for user_id = 10
$sql = "SELECT c.*, u.username, cc.name as category_name, d.name as department_name 
        FROM complaints c 
        LEFT JOIN users u ON c.user_id = u.id 
        LEFT JOIN complaint_categories cc ON c.category_id = cc.id 
        LEFT JOIN departments d ON c.department_id = d.id 
        WHERE c.user_id = 10";
$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Error querying complaints: " . mysqli_error($conn));
}

echo "<h3>Complaints for user_id = 10:</h3>";
echo "<pre>";
while ($row = mysqli_fetch_assoc($result)) {
    print_r($row);
}
echo "</pre>";

// Check if the submit_complaint.php form is working correctly
echo "<h3>Form Submission Test:</h3>";
echo "<p>Please try submitting a test complaint using this form:</p>";
?>

<form action="submit_complaint.php" method="post">
    <input type="text" name="subject" placeholder="Test Subject" required><br>
    <textarea name="description" placeholder="Test Description" required></textarea><br>
    <select name="category_id" required>
        <?php
        $cat_result = mysqli_query($conn, "SELECT id, name FROM complaint_categories");
        while ($cat = mysqli_fetch_assoc($cat_result)) {
            echo "<option value='" . $cat['id'] . "'>" . htmlspecialchars($cat['name']) . "</option>";
        }
        ?>
    </select><br>
    <select name="department_id" required>
        <?php
        $dept_result = mysqli_query($conn, "SELECT id, name FROM departments");
        while ($dept = mysqli_fetch_assoc($dept_result)) {
            echo "<option value='" . $dept['id'] . "'>" . htmlspecialchars($dept['name']) . "</option>";
        }
        ?>
    </select><br>
    <select name="priority">
        <option value="low">Low</option>
        <option value="medium">Medium</option>
        <option value="high">High</option>
    </select><br>
    <button type="submit">Submit Test Complaint</button>
</form> 