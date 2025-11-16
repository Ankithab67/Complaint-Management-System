<?php
require_once __DIR__ . '/auth.php';
 $user = current_user();
 // simple access control: must be logged in
 if(!$user){
   header('Location: /LandF/login.php');
   exit;
 }

// require admin role
if(($user['role'] ?? 'user') !== 'admin'){
  // show a friendly message and exit
  http_response_code(403);
  echo "<!doctype html><html><head><meta charset=\"utf-8\"><title>Forbidden</title><link rel=\"stylesheet\" href=\"css/style.css\"></head><body><div class='container' style='padding:60px 20px'><h2>Access denied</h2><p>You must be an administrator to access this page.</p><p><a href=\"index.php\">Return home</a></p></div></body></html>";
  exit;
}

$reportsFile = __DIR__ . '/reports.json';
$reports = [];
if(file_exists($reportsFile)){
    $reports = json_decode(file_get_contents($reportsFile), true) ?: [];
}

$totalReports = count($reports);
$resolved = count(array_filter($reports, function($r) { return !empty($r['verified']) || strtolower($r['status'] ?? '') === 'resolved'; }));
$pending = $totalReports - $resolved;
// handle admin actions (verify/unverify/delete/promote/demote)
if($_SERVER['REQUEST_METHOD'] === 'POST'){
  $action = $_POST['action'] ?? '';
  $id = $_POST['id'] ?? '';
  if($action && $id){
    if(in_array($action, ['verify','unverify','delete'])){
      foreach($reports as &$r){
        if($r['id'] === $id){
          if($action === 'verify'){
            $r['verified'] = true;
            $r['verified_at'] = date('c');
          } elseif($action === 'unverify'){
            $r['verified'] = false;
            unset($r['verified_at']);
          }
        }
      }
      if($action === 'delete'){
        $reports = array_filter($reports, function($r) use ($id){ return $r['id'] !== $id; });
      }
      file_put_contents($reportsFile, json_encode(array_values($reports), JSON_PRETTY_PRINT));
    }

    if(in_array($action, ['promote','demote'])){
      $usersFile = __DIR__ . '/users.json';
      $users = [];
      if(file_exists($usersFile)) $users = json_decode(file_get_contents($usersFile), true) ?: [];
      foreach($users as &$u){
        if($u['id'] === $id){
          if($action === 'promote') $u['role'] = 'admin';
          if($action === 'demote') $u['role'] = 'user';
        }
      }
      file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT));
    }
  }
  // redirect back to the current tab
  $redirectTab = $_GET['tab'] ?? 'listings';
  header('Location: admin.php?tab=' . urlencode($redirectTab));
  exit;
}

$tab = $_GET['tab'] ?? 'dashboard';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Panel — Back2U</title>
  <link rel="stylesheet" href="css/style.css">
  <style>html,body{background:#000!important}</style>
</head>
<body>
  <header class="site-header">
    <div class="container nav-row">
      <a class="brand" href="index.php">Back2U</a>
      <nav class="main-nav">
        <a href="index.php">Home</a>
        <a href="report.php">Report Item</a>
        <a href="view_listings.php">View Listings</a>
      </nav>
      <div class="nav-actions">
          <div class="account">
          <button class="acct-btn" type="button">
            <span class="avatar"></span>
            <span class="acct-name"><?php echo htmlspecialchars($user['name']); ?></span>
          </button>
          <div class="acct-menu" role="menu">
            <a href="admin.php?tab=dashboard">Dashboard</a>
            <a href="admin.php?tab=users">Manage Users</a>
            <a class="danger" href="logout.php">Logout</a>
          </div>
        </div>
      </div>
    </div>
  </header>

  <main class="hero" style="min-height:80vh;padding-top:90px">
    <div class="container admin-page">
      <div class="admin-grid">
        <aside class="admin-sidebar">
          <h4 class="sidebar-title">Admin Panel</h4>
          <ul class="sidebar-nav">
            <li><a class="<?php echo $tab==='dashboard' ? 'active' : ''; ?>" href="admin.php?tab=dashboard">Dashboard</a></li>
            <li><a class="<?php echo $tab==='users' ? 'active' : ''; ?>" href="admin.php?tab=users">Manage Users</a></li>
            <li><a class="<?php echo $tab==='listings' ? 'active' : ''; ?>" href="admin.php?tab=listings">Manage Listings</a></li>
            <li><a class="<?php echo $tab==='settings' ? 'active' : ''; ?>" href="admin.php?tab=settings">Settings</a></li>
          </ul>
        </aside>

        <section class="admin-main">
          <?php if($tab === 'dashboard'): ?>
            <h2 class="admin-welcome">Welcome Back2u</h2>
            <div class="stats-row">
              <a class="stat-card" href="admin.php?tab=listings">
                <div class="stat-value"><?php echo $totalReports; ?></div>
                <div class="stat-label">Total Reports</div>
              </a>
              <a class="stat-card" href="admin.php?tab=listings&status=resolved">
                <div class="stat-value resolved"><?php echo $resolved; ?></div>
                <div class="stat-label">Resolved Cases</div>
              </a>
              <a class="stat-card" href="admin.php?tab=listings&status=pending">
                <div class="stat-value pending"><?php echo $pending; ?></div>
                <div class="stat-label">Pending Reports</div>
              </a>
            </div>

            <div class="verified-section">
              <h3>Verified Reports</h3>
              <div class="verified-table-wrap">
                <table class="reports-table">
                  <thead>
                    <tr><th>ID</th><th>Item</th><th>Status</th><th>User</th><th>Verification Date</th><th>Actions</th><th>Mail</th></tr>
                  </thead>
                  <tbody>
                    <?php
                      $verifiedReports = array_filter($reports, function($r) {
                        return !empty($r['verified']) || strtolower($r['status'] ?? '') === 'resolved';
                      });
                      if(empty($verifiedReports)):
                    ?>
                      <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:14px">No verified reports found</td></tr>
                    <?php else: foreach($verifiedReports as $r): ?>
                      <tr>
                        <td><?php echo htmlspecialchars($r['id']); ?></td>
                        <td><?php echo htmlspecialchars($r['item_name']); ?></td>
                        <td><span class="badge resolved">Resolved</span></td>
                        <td><?php echo htmlspecialchars($r['created_by'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($r['verified_at'] ?? ''); ?></td>
                        <td>
                          <form method="post" style="display:inline" class="confirm-action" data-message="Unverify this report?">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['id']); ?>"/>
                            <input type="hidden" name="action" value="unverify"/>
                            <button class="btn small">Unverify</button>
                          </form>
                          <form method="post" style="display:inline;margin-left:6px" class="confirm-action" data-message="Delete this report? This cannot be undone.">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['id']); ?>"/>
                            <input type="hidden" name="action" value="delete"/>
                            <button class="btn small danger">Delete</button>
                          </form>
                        </td>
                        <td>
                          <button onclick="sendMail('<?php echo htmlspecialchars($r['id']); ?>')" class="btn small primary">
                            Mail
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
            
            <!-- Email Modal -->
            <div id="emailModal" class="modal" style="display:none">
              <div class="modal-content">
                <h3>Send Email</h3>
                <form id="emailForm">
                  <input type="hidden" name="reportId" id="reportId">
                  <div class="form-group">
                    <label>Subject</label>
                    <input type="text" name="subject" required>
                  </div>
                  <div class="form-group">
                    <label>Message</label>
                    <textarea name="message" required></textarea>
                  </div>
                  <div class="modal-actions">
                    <button type="button" onclick="closeEmailModal()" class="btn outline">Cancel</button>
                    <button type="submit" class="btn primary">Send</button>
                  </div>
                </form>
              </div>
            </div>
            <?php elseif($tab === 'users'): ?>
            <h2 class="admin-welcome">Manage Users</h2>
            <?php
              $usersFile = __DIR__ . '/users.json';
              $users = [];
              if(file_exists($usersFile)){
                $users = json_decode(file_get_contents($usersFile), true) ?: [];
              }
            ?>
            <div class="verified-table-wrap">
              <table class="reports-table">
                <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Created At</th></tr></thead>
                <tbody>
                  <?php if(empty($users)): ?>
                    <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:14px">No users found</td></tr>
                  <?php else: ?>
                    <?php foreach($users as $u): ?>
                      <tr>
                        <td><?php echo htmlspecialchars($u['id']); ?></td>
                        <td><?php echo htmlspecialchars($u['name']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><?php echo htmlspecialchars($u['created_at'] ?? ''); ?></td>
                        <td>
                          <?php if(($u['role'] ?? 'user') !== 'admin'): ?>
                            <form method="post" style="display:inline" class="confirm-action" data-message="Promote this user to admin?">
                              <input type="hidden" name="id" value="<?php echo htmlspecialchars($u['id']); ?>" />
                              <input type="hidden" name="action" value="promote" />
                              <button class="btn small">Make Admin</button>
                            </form>
                          <?php else: ?>
                            <form method="post" style="display:inline" class="confirm-action" data-message="Revoke admin role from this user?">
                              <input type="hidden" name="id" value="<?php echo htmlspecialchars($u['id']); ?>" />
                              <input type="hidden" name="action" value="demote" />
                              <button class="btn small">Revoke Admin</button>
                            </form>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          <?php elseif($tab === 'listings'): ?>
            <h2 class="admin-welcome">Manage Listings</h2>
            <div class="verified-table-wrap">
              <table class="reports-table">
                <thead>
                  <tr><th>ID</th><th>Item</th><th>Status</th><th>User</th><th>Date</th><th class="text-center">Actions</th></tr>
                </thead>
                <tbody>
                  <?php
                    // apply optional status filter from querystring: resolved => verified true, pending => not verified
                    $listings = $reports;
                    $statusFilter = strtolower(trim($_GET['status'] ?? ''));
                    if($statusFilter === 'resolved'){
                      $listings = array_filter($listings, function($x){ return !empty($x['verified']) || strtolower($x['status'] ?? '') === 'resolved'; });
                    } elseif($statusFilter === 'pending'){
                      $listings = array_filter($listings, function($x){ return empty($x['verified']) && strtolower($x['status'] ?? '') !== 'resolved'; });
                    }

                    // pagination
                    $totalListings = count($listings);
                    $perPage = 10;
                    $page = max(1, intval($_GET['page'] ?? 1));
                    $totalPages = $perPage > 0 ? ceil($totalListings / $perPage) : 1;
                    // order newest first then slice for current page
                    $ordered = array_reverse($listings);
                    $offset = ($page - 1) * $perPage;
                    $paged = array_slice($ordered, $offset, $perPage);

                    if(empty($paged)):
                  ?>
                    <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:14px">No reports found</td></tr>
                  <?php else: ?>
                    <?php foreach($paged as $r): ?>
                      <tr>
                        <td><?php echo htmlspecialchars($r['id']); ?></td>
                        <td><?php echo htmlspecialchars($r['item_name']); ?></td>
                        <td>
                          <?php 
                            $status = !empty($r['verified']) || strtolower($r['status'] ?? '') === 'resolved' ? 'resolved' : 'pending';
                            echo '<span class="badge ' . $status . '">' . ucfirst($status) . '</span>';
                          ?>
                        </td>
                        <td><?php echo htmlspecialchars($r['created_by'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($r['datetime'] ?? ''); ?></td>
                        <td class="text-center">
                          <?php if($status === 'pending'): ?>
                            <form method="post" style="display:inline" class="confirm-action" data-message="Verify this report?">
                              <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['id']); ?>"/>
                              <input type="hidden" name="action" value="verify"/>
                              <button class="btn small">Verify</button>
                            </form>
                          <?php else: ?>
                            <form method="post" style="display:inline" class="confirm-action" data-message="Unverify this report?">
                              <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['id']); ?>"/>
                              <input type="hidden" name="action" value="unverify"/>
                              <button class="btn small">Unverify</button>
                            </form>
                          <?php endif; ?>
                          <form method="post" style="display:inline;margin-left:6px" class="confirm-action" data-message="Delete this report? This cannot be undone.">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['id']); ?>"/>
                            <input type="hidden" name="action" value="delete"/>
                            <button class="btn small danger">Delete</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>

              <?php if($totalListings > $perPage): ?>
                <nav class="pagination" aria-label="Pagination">
                  <ul>
                    <?php
                      // build base query for status/tab but keep other GET params
                      $baseQuery = [];
                      if($statusFilter) $baseQuery['status'] = $statusFilter;
                      $baseQuery['tab'] = 'listings';
                      for($p=1;$p<=$totalPages;$p++):
                        $baseQuery['page'] = $p;
                        $href = 'admin.php?' . http_build_query($baseQuery);
                    ?>
                    <li><a class="<?php echo $p===$page ? 'active' : ''; ?>" href="<?php echo $href; ?>"><?php echo $p; ?></a></li>
                    <?php endfor; ?>
                  </ul>
                </nav>
              <?php endif; ?>
            </div>
          <?php elseif($tab === 'settings'): ?>
            <h2 class="admin-welcome">Settings</h2>
            <p class="muted">Admin settings and configuration will go here.</p>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container">© Back2U — Lost & Found</div>
  </footer>

  <script src="js/main.js"></script>
  <script>
    // Email functionality
    const emailModal = document.getElementById('emailModal');
    const emailForm = document.getElementById('emailForm');
    const reportIdInput = document.getElementById('reportId');

    function sendMail(reportId) {
        reportIdInput.value = reportId;
        emailModal.style.display = 'flex';
    }

    function closeEmailModal() {
        emailModal.style.display = 'none';
        emailForm.reset();
    }

    emailForm.onsubmit = async (e) => {
        e.preventDefault();
        const formData = new FormData(emailForm);
        const data = {
            reportId: formData.get('reportId'),
            subject: formData.get('subject'),
            message: formData.get('message')
        };

        try {
            const res = await fetch('api/send_email.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            });
            
            const result = await res.json();
            if (result.success) {
                alert('Email sent successfully!');
                closeEmailModal();
            } else {
                throw new Error(result.error || 'Failed to send email');
            }
        } catch (err) {
            alert(err.message || 'Failed to send email');
        }
    };

    // Close modal when clicking outside
    emailModal.onclick = (e) => {
        if (e.target === emailModal) {
            closeEmailModal();
        }
    };
  </script>
</body>
</html>
