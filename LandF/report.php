<?php
require_once __DIR__ . '/auth.php';
$user = current_user();

// handle form post to save report to reports.json
if($_SERVER['REQUEST_METHOD'] === 'POST'){
  $item_name = trim($_POST['item_name'] ?? '');
  $category = trim($_POST['category'] ?? '');
  $status = trim($_POST['status'] ?? '');
  $contact = trim($_POST['contact'] ?? '');
  
  // Validate required fields
  $errors = [];
  if(empty($item_name)) $errors[] = 'Item name is required';
  if(empty($category)) $errors[] = 'Category is required';
  if(empty($status) || $status === '-- Select Status --') $errors[] = 'Please select a status';
  if(empty($contact)) $errors[] = 'Contact information is required';

  if(empty($errors)) {
    $dataFile = __DIR__ . '/reports.json';
    if(!file_exists($dataFile)) file_put_contents($dataFile, json_encode([]));

    $reports = json_decode(file_get_contents($dataFile), true) ?: [];

    $description = trim($_POST['description'] ?? '');
    $datetime = $_POST['datetime'] ?? '';
    $location = trim($_POST['location'] ?? '');

    // handle file upload
    $imagePath = '';
    // ensure uploads dir exists and is writable
    $uploadsDir = __DIR__ . '/uploads';
    if(!is_dir($uploadsDir)){
      @mkdir($uploadsDir, 0755, true);
    }
    if(!empty($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK){
      $tmp = $_FILES['image']['tmp_name'];
      $orig = basename($_FILES['image']['name']);
      $ext = pathinfo($orig, PATHINFO_EXTENSION);
      $filename = uniqid('img_', true) . ($ext ? '.' . $ext : '');
      $dest = $uploadsDir . '/' . $filename;
      if(is_uploaded_file($tmp) && move_uploaded_file($tmp, $dest)){
        $imagePath = 'uploads/' . $filename;
      }
    }

    $report = [
      'id' => uniqid('r', true),
      'item_name' => $item_name,
      'category' => $category,
      'description' => $description,
      'datetime' => $datetime,
      'location' => $location,
      'status' => $status,
      'contact' => $contact,
      'image' => $imagePath,
      'created_by' => $user ? $user['name'] : 'Guest',
      'created_at' => date('c'),
      'verified' => false,
      'verified_at' => null,
      'verified_by' => null,
      'public' => true
    ];

    $reports[] = $report;
    file_put_contents($dataFile, json_encode($reports, JSON_PRETTY_PRINT));

    // Redirect based on status
    $redirect = $status === 'Lost' ? '/LandF/lost_items.php' : '/LandF/view_listings.php';
    header('Location: ' . $redirect);
    exit;
  }
}

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Report Item — Back2U</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header class="site-header">
    <div class="container nav-row">
      <a class="brand" href="index.php">Back2U</a>
      <nav class="main-nav">
        <a href="index.php">Home</a>
        <a href="report.php" class="active">Report Item</a>
        <a href="lost_items.php">Lost Items</a>
        <a href="view_listings.php">My Reports</a>
      </nav>
      <div class="nav-actions">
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

  <main class="hero" style="min-height:80vh;padding-top:90px">
    <div class="report-wrap">
      <div class="report-card">
        <h3 class="report-title">Report Item</h3>
        <?php if(!empty($errors)): ?>
          <div class="error-message" style="color: red; margin-bottom: 1rem;">
            <ul style="list-style: none; padding: 0;">
              <?php foreach($errors as $error): ?>
                <li>• <?php echo htmlspecialchars($error); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
        <?php if(isset($error)): ?>
          <div class="error-message" style="color: red; margin-bottom: 1rem;"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form class="report-form" method="post" action="" enctype="multipart/form-data">
          <div class="row two-cols">
            <div class="col">
              <label>Item Name <span style="color: red;">*</span>
                <input type="text" name="item_name" required placeholder="Enter item name" />
              </label>
            </div>
            <div class="col">
              <label>Category <span style="color: red;">*</span>
                <select name="category" required>
                  <option>Electronics</option>
                  <option>Clothing</option>
                  <option>Accessories</option>
                  <option>Study Materials</option>
                  <option>Documents & IDs</option>
                  <option>Hostel Essentials</option>
                  <option>Stationery</option>
                  <option>Sports Items</option>
                  <option>Other</option>
                  
                </select>
              </label>
            </div>
          </div>

          <label>Description
            <textarea name="description" rows="4" placeholder="Give the description of the product Found/Lost..."></textarea>
          </label>

          <div class="row two-cols">
            <div class="col">
              <label>Date &amp; Time
                <input type="datetime-local" name="datetime" />
              </label>
            </div>
            <div class="col">
              <label>Location (Where Lost/Found)
                <input type="text" name="location" />
              </label>
            </div>
          </div>

          <div class="row two-cols">
            <div class="col">
              <label>Status
                <select name="status">
                  <option value="">-- Select Status --</option>
                  <option value="Lost" <?php if(isset($_GET['status']) && $_GET['status'] === 'Lost') echo 'selected'; ?>>Lost</option>
                  <option value="Found" <?php if(isset($_GET['status']) && $_GET['status'] === 'Found') echo 'selected'; ?>>Found</option>
                </select>
              </label>
            </div>
            <div class="col">
              <label>Contact Information <span style="color: red;">*</span>
                <input type="text" name="contact" required placeholder="Phone or email" />
              </label>
            </div>
          </div>

          <label>Upload Image (if available)
            <input type="file" name="image" />
          </label>

          <div class="form-actions">
            <button class="btn primary" type="submit">Report Item</button>
          </div>
        </form>
      </div>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container">© Back2U — Lost & Found</div>
  </footer>
  <script src="js/main.js"></script>
</body>
</html>
