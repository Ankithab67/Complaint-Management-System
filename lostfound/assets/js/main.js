document.addEventListener('DOMContentLoaded', () => {
  // theme toggle restore
  const themeToggle = document.getElementById('themeToggle');
  if (themeToggle) {
    const saved = localStorage.getItem('themeDark');
    if (saved !== null) document.body.classList.toggle('theme-dark', saved === '1');
    themeToggle.checked = localStorage.getItem('themeDark') !== '0';
    themeToggle.addEventListener('change', () => {
      const on = themeToggle.checked;
      document.body.classList.toggle('theme-dark', on);
      localStorage.setItem('themeDark', on ? '1' : '0');
    });
  }

  // Signup
  const signup = document.getElementById('signupForm');
  if (signup) {
    signup.addEventListener('submit', (e) => {
      e.preventDefault();
      const data = {
        id: Date.now(),
        name: signup.name.value.trim(),
        email: signup.email.value.trim(),
        password: signup.password.value // NOTE: for demo only — don't store plaintext in production
      };
      const users = JSON.parse(localStorage.getItem('back2u_users') || '[]');
      users.push(data);
      localStorage.setItem('back2u_users', JSON.stringify(users));
      // optional data-redirect attribute on the form (e.g. <form id="signupForm" data-redirect="/lostfound/index.html">)
      // Prefer an explicit data-redirect on the form. Fall back to a relative path
      // so the redirect works both when using WAMP (http://localhost/lostfound)
      // and when using a dev server like Live Server (e.g. http://127.0.0.1:5500/lostfound/).
      const redirect = signup.dataset.redirect || './';
      // notify user then redirect
      alert('Account saved locally. You will be redirected to the home page.');
      signup.reset();
      // small delay so the user sees the message
      setTimeout(() => { window.location.href = redirect; }, 200);
    });
  }

  // Report (AJAX submit) — form can provide a data-api attribute or we fall back to the default API
  const report = document.getElementById('reportForm');
  if (report) {
    report.addEventListener('submit', async (e) => {
      e.preventDefault();
      // allow the form to opt-in to a specific API path via data-api attribute (e.g. data-api="/lostfound/api/save_page.php")
      // Use a relative API path so it works the same under WAMP or a static dev server
      const url = report.dataset.api || './api/save_report.php';
      const fd = new FormData(report);

      try {
        const res = await fetch(url, { method: 'POST', body: fd });
        if (!res.ok) {
          const txt = await res.text().catch(() => '');
          alert('Server error: ' + res.status + ' ' + res.statusText + '\n' + txt);
          return;
        }

        const contentType = res.headers.get('content-type') || '';
        if (!contentType.includes('application/json')) {
          // server returned HTML / empty / non-json — show helpful message
          const txt = await res.text().catch(() => '');
          alert('Network error: server did not return JSON.\n' + (txt || '(empty response)') + '\nMake sure you are running this page on a PHP-enabled server (WAMP/XAMPP) so the API endpoint is available.');
          return;
        }

        const json = await res.json();
        if (json.ok) {
          alert('Report saved on server (id: ' + json.id + ').');
          report.reset();
        } else {
          alert('Save failed: ' + (json.error || 'unknown'));
        }
      } catch (err) {
        alert('Network error: ' + (err && err.message ? err.message : err));
      }
    });
  }

  function fileToBase64(file){
    return new Promise((res, rej) => {
      const r = new FileReader();
      r.onload = () => res(r.result);
      r.onerror = rej;
      r.readAsDataURL(file);
    });
  }
});


