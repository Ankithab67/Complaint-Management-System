<?php
// Simple admin dashboard PHP wrapper.
// In a real app, protect this page with authentication and proper session checks.
session_start();
$username = $_SESSION['user']['name'] ?? 'back2u';
?>
<!doctype html>
<html lang="en" class="transition-colors duration-200">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Back2U — Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = { darkMode: 'class', theme: { extend: { colors: { brand: '#2563eb' } } } };
    </script>
    <script src="https://unpkg.com/lucide/dist/lucide.min.js"></script>
  </head>
  <body class="bg-gray-100 dark:bg-gray-900 text-gray-800 dark:text-gray-100 min-h-screen">
    <div class="flex h-screen">
      <aside id="sidebar" class="bg-gradient-to-b from-gray-800 to-gray-900 text-gray-100 w-64 p-4 space-y-6 flex-shrink-0 transform transition-transform duration-200 lg:translate-x-0 fixed lg:relative left-0 top-0 bottom-0 z-20">
        <div class="flex items-center space-x-2 px-2">
          <span class="bg-brand rounded-full w-10 h-10 flex items-center justify-center text-white font-bold">B2U</span>
          <div>
            <div class="text-lg font-semibold">Back2U</div>
            <div class="text-xs text-gray-400">Admin Panel</div>
          </div>
        </div>
        <nav class="mt-6">
          <ul class="space-y-1">
            <li><a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-gray-700/40 transition-colors"><i data-lucide="grid" class="lucide w-5 h-5"></i><span>Dashboard</span></a></li>
            <li><a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-gray-700/40 transition-colors"><i data-lucide="users" class="lucide w-5 h-5"></i><span>Manage Users</span></a></li>
            <li><a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-gray-700/40 transition-colors"><i data-lucide="clipboard" class="lucide w-5 h-5"></i><span>Manage Listings</span></a></li>
            <li><a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-gray-700/40 transition-colors"><i data-lucide="settings" class="lucide w-5 h-5"></i><span>Settings</span></a></li>
          </ul>
        </nav>
        <div class="mt-auto px-2"><button id="collapseBtn" class="w-full text-sm px-3 py-2 rounded-lg bg-gray-800/40 hover:bg-gray-700/50 transition">Collapse</button></div>
      </aside>

      <div class="flex-1 flex flex-col lg:ml-64">
        <header class="flex items-center justify-between p-4 border-b border-gray-200 dark:border-gray-800 bg-white/60 dark:bg-gray-900/60 backdrop-blur">
          <div class="flex items-center gap-4">
            <button id="menuToggle" class="lg:hidden p-2 rounded-md hover:bg-gray-200 dark:hover:bg-gray-800 transition"><i data-lucide="menu" class="lucide w-5 h-5"></i></button>
            <h1 class="text-xl font-semibold">Back2U — Admin</h1>
          </div>
          <div class="flex items-center gap-4">
            <div class="flex items-center gap-2"><label for="themeToggle" class="text-sm text-gray-500 dark:text-gray-400">Dark</label><input id="themeToggle" type="checkbox" class="w-10 h-6 bg-gray-200 rounded-full appearance-none checked:bg-brand relative transition-colors" /></div>
            <div class="flex items-center gap-2 px-3 py-1 rounded-lg bg-gray-100 dark:bg-gray-800"><i data-lucide="user" class="lucide w-4 h-4"></i><span class="font-medium"><?php echo htmlspecialchars($username); ?></span></div>
          </div>
        </header>

        <main class="p-6 overflow-auto">
          <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
            <div id="cardTotal" class="rounded-xl shadow-md bg-white dark:bg-gray-800 p-5 transition transform hover:-translate-y-1">
              <div class="flex items-center justify-between"><div><div class="text-sm text-gray-500 dark:text-gray-400">Total Reports</div><div id="totalCount" class="text-3xl font-bold mt-1">0</div></div><div class="bg-gradient-to-tr from-blue-500 to-indigo-500 text-white p-3 rounded-lg"><i data-lucide="file-text" class="lucide w-6 h-6"></i></div></div>
              <div class="mt-3 text-xs text-gray-500 dark:text-gray-400">Updated just now</div>
            </div>
            <div id="cardResolved" class="rounded-xl shadow-md bg-white dark:bg-gray-800 p-5 transition transform hover:-translate-y-1">
              <div class="flex items-center justify-between"><div><div class="text-sm text-gray-500 dark:text-gray-400">Resolved Cases</div><div id="resolvedCount" class="text-3xl font-bold mt-1 text-green-500">0</div></div><div class="bg-green-600 text-white p-3 rounded-lg"><i data-lucide="check-circle" class="lucide w-6 h-6"></i></div></div>
              <div class="mt-3 text-xs text-gray-500 dark:text-gray-400">Resolution rate</div>
            </div>
            <div id="cardPending" class="rounded-xl shadow-md bg-white dark:bg-gray-800 p-5 transition transform hover:-translate-y-1">
              <div class="flex items-center justify-between"><div><div class="text-sm text-gray-500 dark:text-gray-400">Pending Reports</div><div id="pendingCount" class="text-3xl font-bold mt-1 text-yellow-400">0</div></div><div class="bg-yellow-500 text-white p-3 rounded-lg"><i data-lucide="clock" class="lucide w-6 h-6"></i></div></div>
              <div class="mt-3 text-xs text-gray-500 dark:text-gray-400">Awaiting verification</div>
            </div>
          </section>

          <section class="bg-transparent">
            <div class="flex items-center justify-between mb-4"><h2 class="text-lg font-semibold">Verified Reports</h2><div class="text-sm text-gray-500 dark:text-gray-400">Showing recent verified items</div></div>
            <div class="overflow-x-auto rounded-lg shadow border border-gray-200 dark:border-gray-800">
              <table id="reportsTable" class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                <thead class="bg-gray-50 dark:bg-gray-900"><tr><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">ID</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Item</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">User</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Verification Date</th><th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Actions</th></tr></thead>
                <tbody id="reportsTbody" class="bg-white dark:bg-gray-800 divide-y divide-gray-100 dark:divide-gray-700">
                  <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Loading...</td></tr>
                </tbody>
              </table>
            </div>
          </section>
        </main>
      </div>
    </div>

    <script>
      if (window.lucide) lucide.createIcons();
      const htmlEl = document.documentElement;
      const themeToggle = document.getElementById('themeToggle');
      const menuToggle = document.getElementById('menuToggle');
      const sidebar = document.getElementById('sidebar');
      const collapseBtn = document.getElementById('collapseBtn');

      const savedTheme = localStorage.getItem('b2u-theme');
      if (savedTheme === 'dark') { htmlEl.classList.add('dark'); themeToggle.checked = true; }
      themeToggle.addEventListener('change', () => { if (themeToggle.checked) { htmlEl.classList.add('dark'); localStorage.setItem('b2u-theme','dark'); } else { htmlEl.classList.remove('dark'); localStorage.setItem('b2u-theme','light'); } });
      menuToggle.addEventListener('click', () => sidebar.classList.toggle('-translate-x-full'));
      collapseBtn.addEventListener('click', () => { if (sidebar.classList.contains('w-64')) { sidebar.classList.remove('w-64'); sidebar.classList.add('w-20'); } else { sidebar.classList.remove('w-20'); sidebar.classList.add('w-64'); } });
      function applyInitialSidebarState(){ if (window.innerWidth < 1024) sidebar.classList.add('-translate-x-full'); else sidebar.classList.remove('-translate-x-full'); }
      applyInitialSidebarState(); window.addEventListener('resize', applyInitialSidebarState);

      // Fetch and render reports
      async function loadReports(){
        const res = await fetch('api/get_reports.php');
        const data = await res.json();
        renderStats(data);
        renderTable(data);
      }

      function renderStats(data){
        const total = data.length;
        const resolved = data.filter(r => (r.status || '').toLowerCase() === 'verified' || r.verified === true).length;
        const pending = data.filter(r => !r.verified && (r.status || '').toLowerCase() !== 'verified').length;
        document.getElementById('totalCount').textContent = total;
        document.getElementById('resolvedCount').textContent = resolved;
        document.getElementById('pendingCount').textContent = pending;
      }

      function renderTable(data){
        const tbody = document.getElementById('reportsTbody');
        tbody.innerHTML = '';
        if (!data.length) {
          tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No reports</td></tr>';
          return;
        }
        data.forEach(r => {
          const tr = document.createElement('tr');
          tr.className = 'hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors';
          const verified = r.verified || (r.status && r.status.toLowerCase() === 'verified');
          const verDate = r.verified_at || '';
          tr.innerHTML = `
            <td class="px-4 py-3">${escapeHtml(r.id)}</td>
            <td class="px-4 py-3">${escapeHtml(r.item_name || r.description || '')}</td>
            <td class="px-4 py-3">${verified ? '<span class="inline-block bg-green-100 text-green-800 text-xs px-2 py-1 rounded">Verified</span>' : '<span class="inline-block bg-yellow-100 text-yellow-800 text-xs px-2 py-1 rounded">Pending</span>'}</td>
            <td class="px-4 py-3">${escapeHtml(r.created_by || '')}</td>
            <td class="px-4 py-3">${escapeHtml(verDate)}</td>
            <td class="px-4 py-3 text-center space-x-2">
              <button data-id="${escapeHtml(r.id)}" class="verifyBtn inline-flex items-center gap-2 px-3 py-1 rounded bg-green-600 text-white text-sm hover:opacity-90 transition">Verify</button>
              <button data-id="${escapeHtml(r.id)}" class="deleteBtn inline-flex items-center gap-2 px-3 py-1 rounded bg-red-600 text-white text-sm hover:opacity-90 transition">Delete</button>
              <button data-id="${escapeHtml(r.id)}" class="mailBtn inline-flex items-center gap-2 px-3 py-1 rounded bg-blue-600 text-white text-sm hover:opacity-90 transition">Mail</button>
            </td>
          `;
          tbody.appendChild(tr);
        });

        // add event listeners
        document.querySelectorAll('.verifyBtn').forEach(b => b.addEventListener('click', onVerify));
        document.querySelectorAll('.deleteBtn').forEach(b => b.addEventListener('click', onDelete));
        document.querySelectorAll('.mailBtn').forEach(b => b.addEventListener('click', onMail));
      }

      function escapeHtml(s){ if (!s && s !== 0) return ''; return String(s).replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

      async function onVerify(e){ const id = e.currentTarget.dataset.id; if(!confirm('Mark as verified?')) return; const res = await fetch('api/verify_report.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({id})}); const j = await res.json(); if (j.ok) { await loadReports(); } else { alert('Error: '+(j.error||'unknown')); } }
      async function onDelete(e){ const id = e.currentTarget.dataset.id; if(!confirm('Delete this report?')) return; const res = await fetch('api/delete_report.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({id})}); const j = await res.json(); if (j.ok) { await loadReports(); } else { alert('Error: '+(j.error||'unknown')); } }
      async function onMail(e){ const id = e.currentTarget.dataset.id; const res = await fetch('api/send_mail.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({id})}); const j = await res.json(); if (j.ok) { alert('Mail (stub) sent.'); } else { alert('Error sending mail'); } }

      loadReports().catch(err => { console.error(err); const tbody = document.getElementById('reportsTbody'); tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-red-500">Failed to load</td></tr>'; });
    </script>
  </body>
</html>
