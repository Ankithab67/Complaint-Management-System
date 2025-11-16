<?php
require_once __DIR__ . '/php/bootstrap.php';

// Determine whether the `user_id` column exists so we can filter by user when possible.
$pdo = db();
$hasUserId = false;
try {
  $res = $pdo->query("SHOW COLUMNS FROM reports LIKE 'user_id'");
  $cols = $res->fetchAll();
  if (count($cols) > 0) $hasUserId = true;
} catch (Throwable $e) {
  // table might not exist yet; we'll handle later by showing no rows
}

// If the table supports user scoping and the visitor is not logged in, redirect to login
if ($hasUserId && !isset($_SESSION['user_id'])) {
  redirect('login.php?next=my_reports.php');
}

// apply basic filters from GET for initial render
$q = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$status = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(5, min(100, (int)($_GET['per_page'] ?? 10)));
$offset = ($page - 1) * $perPage;

$params = [];
$where = [];
if ($q !== '') { $where[] = '(item_name LIKE :q OR description LIKE :q)'; $params[':q'] = "%$q%"; }
if ($category !== '' && $category !== 'All') { $where[] = 'category = :category'; $params[':category'] = $category; }
if ($status !== '' && $status !== 'All') { $where[] = 'status = :status'; $params[':status'] = $status; }

if ($hasUserId && isset($_SESSION['user_id'])) {
  $where[] = 'user_id = :uid';
  $params[':uid'] = $_SESSION['user_id'];
}

$whereSql = '';
if (!empty($where)) { $whereSql = 'WHERE ' . implode(' AND ', $where); }

// total
try {
  $countStmt = $pdo->prepare("SELECT COUNT(*) FROM reports $whereSql");
  $countStmt->execute($params);
  $total = (int)$countStmt->fetchColumn();
} catch (Throwable $e) { $total = 0; }

// rows
try {
  $sql = "SELECT * FROM reports $whereSql ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
  $stmt = $pdo->prepare($sql);
  foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
  $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
  $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
  $stmt->execute();
  $rows = $stmt->fetchAll();
} catch (Throwable $e) { $rows = []; }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>My Reports</title>
  <style>
    :root{
      --bg:#0f1720; /* very dark */
      --panel:#15202a; /* dark panel */
      --accent:#2b72ff; /* blue header */
      --muted:#9aa6b2;
      --pill-green:#24c26b;
      --table-border:rgba(255,255,255,0.06);
    }
    html,body{height:100%;}
    body{
      margin:0;
      font-family: Inter, system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial;
      background:linear-gradient(180deg,#0c1116 0%, #11151a 100%);
      color:#e6eef6;
      -webkit-font-smoothing:antialiased;
      -moz-osx-font-smoothing:grayscale;
      display:flex;
      align-items:flex-start;
      justify-content:center;
      padding:48px 16px;
    }
    .container{
      width:100%;
      max-width:1100px;
    }
    h1{ text-align:center; color:var(--accent); font-size:28px; margin:6px 0 18px; }

    .controls{ display:flex; gap:12px; justify-content:center; margin-bottom:18px; }
    .controls .search{ display:flex; gap:8px; }
    input[type="text"], select{ background:transparent; border:1px solid rgba(255,255,255,0.08); color: #dfe9f3; padding:10px 12px; border-radius:8px; min-width:200px }
    button.search-btn{ background:var(--accent); color:white; border:none; padding:10px 18px; border-radius:8px; cursor:pointer }

    .table-wrap{ background:transparent; border-radius:6px; box-shadow:0 6px 22px rgba(0,0,0,0.6); overflow:hidden; }
    table{ width:100%; border-collapse:collapse; }
    thead th{
      background:var(--accent);
      color:white;
      text-align:left;
      padding:14px 18px;
      font-weight:600;
      font-size:14px;
    }
    tbody tr{ background:rgba(255,255,255,0.02); border-top:1px solid var(--table-border); }
    tbody td{ padding:18px; vertical-align:middle; color:#d7e6f2; font-size:14px }
    tbody td.description{ color:#bfcbd6; max-width:360px }
    tbody td img.thumb{ width:86px; height:86px; object-fit:cover; border-radius:6px; border:3px solid rgba(0,0,0,0.2) }

    .status-pill{ display:inline-block; padding:6px 10px; border-radius:999px; font-weight:700; color:white; background:var(--pill-green); font-size:12px }

    /* responsive */
    @media (max-width:880px){
      .controls{ flex-direction:column; align-items:center }
      thead th:nth-child(4), tbody td:nth-child(4){ display:none }
    }
  </style>
</head>
<body>
  <div class="container">
    <h1>My Reports</h1>

    <div class="controls">
      <form id="filters" style="display:flex;gap:8px;align-items:center;">
        <input type="text" name="q" id="q" placeholder="Search by item name" value="<?= htmlspecialchars($q) ?>" />
        <select name="category" id="category">
          <option<?= $category===''||$category==='All'?' selected':'' ?>>All</option>
          <option value="Electronics"<?= $category==='Electronics'?' selected':'' ?>>Electronics</option>
          <option value="Clothing"<?= $category==='Clothing'?' selected':'' ?>>Clothing</option>
        </select>
        <select name="status" id="status">
          <option<?= $status===''||$status==='All'?' selected':'' ?>>All</option>
          <option value="lost"<?= $status==='lost'?' selected':'' ?>>lost</option>
          <option value="found"<?= $status==='found'?' selected':'' ?>>found</option>
        </select>
        <input type="hidden" name="page" id="page" value="<?= $page ?>" />
        <button type="submit" class="search-btn">Search</button>
      </form>
    </div>

    <div class="table-wrap">
      <table>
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
          <?php if (empty($rows)): ?>
            <tr>
              <td colspan="8" style="text-align:center; padding:28px; color:#9fb0c2;">No reports found.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= htmlspecialchars($r['item_name'] ?? '') ?></td>
                <td><?= htmlspecialchars($r['category'] ?? '') ?></td>
                <td class="description"><?= htmlspecialchars($r['description'] ?? '') ?></td>
                <td><?= htmlspecialchars($r['datetime'] ?? ($r['created_at'] ?? '')) ?></td>
                <td><?= htmlspecialchars($r['location'] ?? '') ?></td>
                <td><span class="status-pill"><?= htmlspecialchars($r['status'] ?? '') ?></span></td>
                <td><?= htmlspecialchars($r['contact'] ?? '') ?></td>
                <td>
                  <?php if (!empty($r['image_path']) && file_exists(__DIR__ . '/' . $r['image_path'])): ?>
                    <img class="thumb" src="<?= htmlspecialchars($r['image_path']) ?>" alt="image" />
                  <?php elseif (!empty($r['image_path'])): ?>
                    <img class="thumb" src="<?= htmlspecialchars($r['image_path']) ?>" alt="image" />
                  <?php else: ?>
                    <div style="width:86px;height:86px;border-radius:6px;background:#1b2430;display:flex;align-items:center;justify-content:center;color:#6f7f8f;font-size:12px;">No image</div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div id="pagination" style="margin-top:12px; text-align:center; color:#9fb0c2">
      <?php if ($total > $perPage):
        $pages = (int)ceil($total / $perPage);
      ?>
        <button class="search-btn" id="prevBtn" <?= $page<=1?'disabled':'' ?>>Prev</button>
        <span style="margin:0 8px">Page <strong id="currentPage"><?= $page ?></strong> of <?= $pages ?></span>
        <button class="search-btn" id="nextBtn" <?= $page>=$pages?'disabled':'' ?>>Next</button>
      <?php endif; ?>
    </div>

    <script>
      (function(){
        const form = document.getElementById('filters');
        const q = document.getElementById('q');
        const category = document.getElementById('category');
        const status = document.getElementById('status');
        const pageInput = document.getElementById('page');
        const tbody = document.querySelector('table tbody');
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        const currentPage = document.getElementById('currentPage');

        function fetchAndRender(p){
          const params = new URLSearchParams();
          if (q.value) params.set('q', q.value);
          if (category.value) params.set('category', category.value);
          if (status.value) params.set('status', status.value);
          params.set('page', p || pageInput.value || 1);
          params.set('per_page', <?= $perPage ?>);
          fetch('/lostfound/api/get_reports.php?'+params.toString())
            .then(r=>r.json())
            .then(data=>{
              if (!data.ok) return alert('Error: '+(data.error||'unknown'));
              tbody.innerHTML = '';
              if (data.data.length===0) {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:28px; color:#9fb0c2;">No reports found.</td></tr>';
                return;
              }
              data.data.forEach(r=>{
                const tr = document.createElement('tr');
                tr.innerHTML = `
                  <td>${escapeHtml(r.item_name||'')}</td>
                  <td>${escapeHtml(r.category||'')}</td>
                  <td class="description">${escapeHtml(r.description||'')}</td>
                  <td>${escapeHtml(r.datetime||r.created_at||'')}</td>
                  <td>${escapeHtml(r.location||'')}</td>
                  <td><span class="status-pill">${escapeHtml(r.status||'')}</span></td>
                  <td>${escapeHtml(r.contact||'')}</td>
                  <td>${r.image_path? ('<img class="thumb" src="'+escapeHtml(r.image_path)+'"/>') : '<div style="width:86px;height:86px;border-radius:6px;background:#1b2430;display:flex;align-items:center;justify-content:center;color:#6f7f8f;font-size:12px;">No image</div>'}</td>
                `;
                tbody.appendChild(tr);
              });
              // update pagination controls
              const total = data.total || 0;
              const pages = Math.max(1, Math.ceil(total / data.per_page));
              const curr = data.page || 1;
              pageInput.value = curr;
              if (currentPage) currentPage.textContent = curr;
              if (prevBtn) prevBtn.disabled = curr<=1;
              if (nextBtn) nextBtn.disabled = curr>=pages;
            })
            .catch(err=>{ alert('Network or server error'); });
        }

        function escapeHtml(s){ return String(s).replace(/[&<>"']/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

        form.addEventListener('submit', function(ev){ ev.preventDefault(); fetchAndRender(1); });
        if (prevBtn) prevBtn.addEventListener('click', ()=> fetchAndRender(Math.max(1, Number(pageInput.value)-1)) );
        if (nextBtn) nextBtn.addEventListener('click', ()=> fetchAndRender(Number(pageInput.value)+1) );
      })();
    </script>
  </div>
</body>
</html>
