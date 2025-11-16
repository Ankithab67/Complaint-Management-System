<?php
require_once __DIR__ . '/auth.php';
// Simple landing page for Lost & Found (Back2U)
$user = current_user();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Back2U — Lost & Found Management System</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header class="site-header">
    <div class="container nav-row">
      <a class="brand" href="#">Back2U</a>
      <nav class="main-nav">
        <a href="#">Home</a>
        <a href="report.php" class="btn-link">Report Item</a>
        <a href="view_listings.php">View Listings</a>
      </nav>
      <div class="nav-actions">
        <label class="switch">
          <input id="themeToggle" type="checkbox">
          <span class="slider"></span>
        </label>
        <?php if($user): ?>
          <div class="account">
            <button class="acct-btn" type="button">
              <span class="avatar"></span>
              <span class="acct-name"><?php echo htmlspecialchars($user['name']); ?></span>
            </button>
            <div class="acct-menu" role="menu">
              <a href="admin.php?tab=dashboard">User Dashboard</a>
              <?php if(($user['role'] ?? 'user') === 'admin'): ?>
                <a href="admin.php?tab=users">Admin Panel</a>
              <?php endif; ?>
              <a class="danger" href="logout.php">Logout</a>
            </div>
          </div>
        <?php else: ?>
            <a class="btn small outline" href="login.php">Login</a>
          <a class="btn small" href="signup.php">Signup</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="hero">
    <div class="hero-bg" aria-hidden="true"></div>
    <div class="container hero-content">
      <h1>Lost & Found Management System</h1>
      <p class="lead">Easily report and retrieve lost items with our system.</p>
      <div class="hero-cta">
        <a class="btn primary" href="report.php">Report Item</a>
      </div>

      <div class="features">
        <div class="feature">
          <h4>Easy Reporting</h4>
          <p>Quickly submit lost and found reports.</p>
        </div>
        <div class="feature">
          <h4>Verified Listings</h4>
          <p>Ensuring accurate and valid reports.</p>
        </div>
        <div class="feature">
          <h4>Secure System</h4>
          <p>Your data is safe and protected.</p>
        </div>
      </div>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container">© Back2U — Lost & Found</div>
  </footer>

  <script src="js/main.js"></script>
</body>
</html>
