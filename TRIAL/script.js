function showTab(role) {
    const tabs = document.querySelectorAll('.tab-content');
    const buttons = document.querySelectorAll('.tab-button');
  
    tabs.forEach(tab => tab.classList.remove('active'));
    buttons.forEach(btn => btn.classList.remove('active'));
  
    document.getElementById(role).classList.add('active');
    event.target.classList.add('active');
  }
  
  // Optional: Basic form validation messages (front-end only)
  document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      alert(`${form.querySelector('h3').innerText} submitted! (Front-end only)`);
    });
  });
  // --- Existing JS for tab switching and form alerts ---
function showTab(role) {
    const tabs = document.querySelectorAll('.tab-content');
    const buttons = document.querySelectorAll('.tab-button');
  
    tabs.forEach(tab => tab.classList.remove('active'));
    buttons.forEach(btn => btn.classList.remove('active'));
  
    document.getElementById(role).classList.add('active');
    event.target.classList.add('active');
  }
  
  document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      alert(`${form.querySelector('h3').innerText} submitted! (Front-end only)`);
    });
  });
  
  
  // --- JS for Complaint Submission Page ---
  document.addEventListener('DOMContentLoaded', function () {
    const complaintForm = document.getElementById('complaintForm');
    if (complaintForm) {
      complaintForm.addEventListener('submit', function (e) {
        e.preventDefault();
  
        const complaintId = document.getElementById('complaintId').value.trim();
        const usn = document.getElementById('usn').value.trim();
        const subject = document.getElementById('subject').value.trim();
        const department = document.getElementById('department').value;
        const status = document.getElementById('status').value;
        const msg = document.getElementById('msg');
  
        if (!complaintId || !usn || !subject || !department || !status) {
          msg.style.color = 'red';
          msg.textContent = 'Please fill in all fields.';
          return;
        }
  
        msg.style.color = 'green';
        msg.textContent = 'Complaint submitted successfully! (Front-end only)';
      });
    }
  });
  document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("complaintForm");
    if (form) {
      form.addEventListener("submit", function (e) {
        e.preventDefault();
        document.getElementById("msg").style.color = "green";
        document.getElementById("msg").textContent = "Complaint submitted successfully! (frontend only)";
      });
    }
  });