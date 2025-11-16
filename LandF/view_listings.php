<?php
require_once __DIR__ . '/auth.php';
$user = current_user();

$reportsFile = __DIR__ . '/reports.json';
$reports = [];
if(file_exists($reportsFile)){
    $reports = json_decode(file_get_contents($reportsFile), true) ?: [];
    // Show only user's own reports
    if($user) {
        $reports = array_filter($reports, function($r) use ($user) {
            return isset($r['created_by']) && $r['created_by'] === $user['name'];
        });
    } else {
        $reports = []; // No reports if not logged in
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Listings — Back2U</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header class="site-header">
    <div class="container nav-row">
      <a class="brand" href="index.php">Back2U</a>
      <nav class="main-nav">
        <a href="index.php">Home</a>
        <a href="report.php">Report Item</a>
        <a href="view_listings.php" class="active">My Reports</a>
        <a href="lost_items.php">Lost Items</a>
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
      <h2 class="page-title">Lost & Found Reports</h2>
      <p class="subtitle">Showing all Lost items and your personal reports</p>

      <?php
      // build dynamic category and status lists from reports (trimmed) + defaults
      $allCategories = array_values(array_unique(array_filter(array_map(function($r){ return trim($r['category'] ?? ''); }, $reports))));
      // add common/default categories even if not present in reports
      $defaultCategories = [
        'Electronics','Clothing','Accessories','Study Materials','Documents & IDs','Hostel Essentials','Stationery','Sports Items','Other'
      ];
      $allCategories = array_values(array_unique(array_merge($allCategories, $defaultCategories)));

      $allStatuses = array_values(array_unique(array_filter(array_map(function($r){ return trim($r['status'] ?? ''); }, $reports))));
      // add common statuses
      $defaultStatuses = ['Lost','Found','Resolved'];
      $allStatuses = array_values(array_unique(array_merge($allStatuses, $defaultStatuses)));

      sort($allCategories);
      sort($allStatuses);
      ?>

      <form method="get" class="reports-filter">
        <input type="text" name="q" placeholder="Search by item name" value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>" />
        <select name="category">
          <option value="">All Categories</option>
          <?php foreach($allCategories as $cat): ?>
            <option value="<?php echo htmlspecialchars($cat); ?>" <?php if(isset($_GET['category']) && strcasecmp(trim($_GET['category']), trim($cat))===0) echo 'selected'; ?>><?php echo htmlspecialchars($cat); ?></option>
          <?php endforeach; ?>
        </select>
        <select name="status">
          <option value="">All Status</option>
          <?php foreach($allStatuses as $st): ?>
            <option value="<?php echo htmlspecialchars($st); ?>" <?php if(isset($_GET['status']) && strcasecmp(trim($_GET['status']), trim($st))===0) echo 'selected'; ?>><?php echo htmlspecialchars($st); ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn small" type="submit">Search</button>
      </form>

      <?php
      // apply filters
      $filtered = $reports;
      $q = trim($_GET['q'] ?? '');
      $catFilter = trim($_GET['category'] ?? '');
      $statusFilter = trim($_GET['status'] ?? '');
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
      if($statusFilter !== ''){
        $filtered = array_filter($filtered, function($r) use ($statusFilter){
          return isset($r['status']) && strcasecmp(trim($r['status']), trim($statusFilter))===0;
        });
      }

      // reindex filtered array to avoid odd key preservation
      $filtered = array_values($filtered);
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
              <th>Status</th>
              <th>Contact Info</th>
              <th>Image</th>
            </tr>
          </thead>
          <tbody>
            <?php if(empty($filtered)): ?>
              <tr><td colspan="8">
                <?php if(empty($reports)): ?>
                  No Lost items reported yet. <?php if(!$user): ?>Please <a href="login.php">login</a> to report an item.<?php else: ?><a href="report.php">Report a Lost item</a><?php endif; ?>
                <?php else: ?>
                  No reports match your search. <a href="?">[Clear filters]</a>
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
                          // normalize possible formats
                          $d = DateTime::createFromFormat(DateTime::ATOM, $dt) ?: DateTime::createFromFormat('Y-m-d\TH:i', $dt) ?: new DateTime($dt);
                          echo $d->format('Y-m-d H:i:s');
                      }
                  ?></td>
                  <td><?php echo htmlspecialchars($r['location']); ?></td>
                  <td><?php $s = htmlspecialchars($r['status']); echo '<span class="badge '.(strtolower($r['status'])==='lost'?'lost':'found').'">'.htmlspecialchars($r['status']).'</span>'; ?></td>
                  <td><?php echo htmlspecialchars($r['contact']); ?></td>
                  <td>
                    <?php
                      $imgTag = '';
                      if(!empty($r['image'])){
                        $raw = trim($r['image']);
                        $imgPath = $raw;

                        // If it's a full URL, use it
                        if(preg_match('#^https?://#i',$imgPath)){
                          $imgTag = '<img class="tbl-thumb" src="' . htmlspecialchars($imgPath) . '" alt="img"/>';
                        } else {
                          // normalize slashes and remove leading slashes
                          $imgPath = str_replace('\\','/',$imgPath);
                          $imgPath = ltrim($imgPath, '/');

                          // check common candidate paths
                          $candidates = [
                            __DIR__ . '/' . $imgPath,
                            __DIR__ . '/uploads/' . basename($imgPath),
                            __DIR__ . '/' . 'uploads/' . $imgPath,
                          ];

                          foreach($candidates as $c){
                            if(file_exists($c)){
                              // make URL relative to project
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
