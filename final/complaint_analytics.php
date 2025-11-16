<?php
session_start();

// Check if user is logged in and is a committee member
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "committee"){
    header("location: login.php");
    exit;
}

require_once "config.php";

// Get statistics for graphs
$stats = array();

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaint Analytics - Complaint Management System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            <li class="nav-item">
                <a class="nav-link active" href="complaint_analytics.php">
                    <i class="fas fa-chart-bar"></i> Analytics
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="upcoming_reminders.php">
                    <i class="fas fa-bell"></i> Reminders
                </a>
            </li>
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
            <h2 class="page-title mb-4">Complaint Analytics</h2>

            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Complaint Status Distribution</h5>
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Priority Distribution</h5>
                            <canvas id="priorityChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Monthly Complaint Trends</h5>
                            <canvas id="trendChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Status Chart
        var statusCtx = document.getElementById('statusChart').getContext('2d');
        var statusChart = new Chart(statusCtx, {
            type: 'pie',
            data: {
                labels: ['Pending', 'In Progress', 'Resolved'],
                datasets: [{
                    data: [<?php echo $stats['pending']; ?>, <?php echo $stats['in_progress']; ?>, <?php echo $stats['resolved']; ?>],
                    backgroundColor: ['#ffc107', '#17a2b8', '#28a745']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
        // Priority Chart
        var priorityCtx = document.getElementById('priorityChart').getContext('2d');
        var priorityChart = new Chart(priorityCtx, {
            type: 'bar',
            data: {
                labels: ['High', 'Medium', 'Low'],
                datasets: [{
                    label: 'Number of Complaints',
                    data: [<?php echo $stats['high_priority']; ?>, <?php echo $stats['medium_priority']; ?>, <?php echo $stats['low_priority']; ?>],
                    backgroundColor: ['#dc3545', '#ffc107', '#28a745']
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    </script>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html> 