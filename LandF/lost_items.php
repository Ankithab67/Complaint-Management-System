<?php
require_once __DIR__ . '/auth.php';
$user = current_user();

$reportsFile = __DIR__ . '/reports.json';
$reports = [];
if(file_exists($reportsFile)){
    $reports = json_decode(file_get_contents($reportsFile), true) ?: [];
    // Show all Lost items from all users
    $reports = array_filter($reports, function($r) {
        return 
            isset($r['status']) && 
            $r['status'] !== '' && 
            $r['status'] !== '-- Select Status --' && 
            strcasecmp(trim($r['status']), 'Lost') === 0 &&
            !empty($r['item_name']); // Must have an item name
    });
    // Sort by newest first
    usort($reports, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Lost Items — Back2U</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .action-bar {
      display: flex;
      align-items: center;
      gap: 1rem;
      margin: 1rem 0 2rem;
    }
    .help-text {
      color: #666;
      margin: 0;
    }
    .help-text a {
      color: #0066cc;
      text-decoration: none;
    }
    .help-text a:hover {
      text-decoration: underline;
    }
    .lost-item {
      position: relative;
    }
    .lost-item .date {
      color: #666;
      font-size: 0.9em;
    }
  </style>
</head>
<body>
  <header class="site-header">
    <div class="container nav-row">
      <a class="brand" href="index.php">Back2U</a>
      <nav class="main-nav">
        <a href="index.php">Home</a>
        <a href="report.php">Report Item</a>
        <a href="view_listings.php">My Reports</a>
        <a href="lost_items.php" class="active">Lost Items</a>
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
    <div class="container listing-page">
      <h2 class="page-title">Lost Items</h2>
      <p class="subtitle">All lost items reported by our users</p>
      <div class="action-bar">
        <a href="report.php" class="btn primary">Report a Lost Item</a>
        <a href="report.php?status=Lost" class="btn outline">I Found Something</a>
        <p class="help-text">Have you found any of these items? Contact the owner using the provided information.</p>
      </div>

      <form method="get" class="reports-filter">
        <input type="text" name="q" placeholder="Search by item name" value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>" />
        <select name="category">
          <option value="">All Categories</option>
          <?php 
          $categories = ['Electronics', 'Clothing', 'Accessories', 'Study Materials', 
                        'Documents & IDs', 'Hostel Essentials', 'Stationery', 'Sports Items', 'Other'];
          foreach($categories as $cat): 
          ?>
            <option value="<?php echo htmlspecialchars($cat); ?>" 
              <?php if(isset($_GET['category']) && strcasecmp(trim($_GET['category']), trim($cat))===0) echo 'selected'; ?>>
              <?php echo htmlspecialchars($cat); ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button class="btn small" type="submit">Search</button>
      </form>

      <?php
      // apply filters
      $filtered = $reports;
      $q = trim($_GET['q'] ?? '');
      $catFilter = trim($_GET['category'] ?? '');
      
      if($q !== ''){
        $filtered = array_filter($filtered, function($r) use ($q){
          return stripos($r['item_name'] ?? '', $q) !== false;
        });
      }
      if($catFilter !== ''){
        $filtered = array_filter($filtered, function($r) use ($catFilter){
          return isset($r['category']) && strcasecmp(trim($r['category']), trim($catFilter)) === 0;
        });
      }
      
      $filtered = array_values($filtered); // reindex
      ?>

      <div class="table-wrap">
        <table class="reports-table">
          <thead>
            <tr>
              <th>Item Name</th>
              <th>Category</th>
              <th>Description</th>
              <th>Date &amp; Time</th>
              <th>Location</th>
              <th>Contact Info</th>
              <th>Image</th>
            </tr>
          </thead>
          <tbody>
            <?php if(empty($filtered)): ?>
              <tr><td colspan="7" class="empty-state">
                <?php if(empty($reports)): ?>
                  <p><strong>No lost items have been reported yet. Lost something? Report it here to help others find it.</strong></p>
                  <p>
                    <?php if(!$user): ?>
                      Have you lost something? <a href="login.php">Login</a> to report it.
                    <?php else: ?>
                      Have you lost something? <a href="report.php">Report it here</a>.
                    <?php endif; ?>
                  </p>
                <?php else: ?>
                  <p>No items match your search. <a href="lost_items.php">Show all items</a></p>
                <?php endif; ?>
              </td></tr>
            <?php else: ?>
              <?php foreach($filtered as $r): ?>
                <tr>
                  <td><?php echo htmlspecialchars($r['item_name']); ?></td>
                  <td><?php echo htmlspecialchars($r['category']); ?></td>
                  <td><?php echo htmlspecialchars($r['description']); ?></td>
                  <td><?php
                      $dt = $r['datetime'] ?? '';
                      if($dt){
                          $d = DateTime::createFromFormat(DateTime::ATOM, $dt) ?: 
                              DateTime::createFromFormat('Y-m-d\TH:i', $dt) ?: 
                              new DateTime($dt);
                          echo $d->format('Y-m-d H:i:s');
                      }
                  ?></td>
                  <td><?php echo htmlspecialchars($r['location']); ?></td>
                  <td><?php echo htmlspecialchars($r['contact']); ?></td>
                  <td>
                    <?php
                      $imgTag = '';
                      if(!empty($r['image'])){
                        $raw = trim($r['image']);
                        $imgPath = $raw;

                        if(preg_match('#^https?://#i',$imgPath)){
                          $imgTag = '<img class="tbl-thumb" src="' . htmlspecialchars($imgPath) . '" alt="img"/>';
                        } else {
                          $imgPath = str_replace('\\','/',$imgPath);
                          $imgPath = ltrim($imgPath, '/');
                          
                          $candidates = [
                            __DIR__ . '/' . $imgPath,
                            __DIR__ . '/uploads/' . basename($imgPath),
                            __DIR__ . '/' . 'uploads/' . $imgPath,
                          ];

                          foreach($candidates as $c){
                            if(file_exists($c)){
                              $rel = str_replace(__DIR__ . '/', '', $c);
                              $imgTag = '<img class="tbl-thumb" src="' . htmlspecialchars($rel) . '" alt="img"/>';
                              break;
                            }
                          }
                        }
                      }
                      echo $imgTag ?: '';
                    ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container">© Back2U — Lost & Found</div>
  </footer>
  <script src="js/main.js"></script>
</body>
</html>