function showTab(tabName) {
  const tabs = document.querySelectorAll('.tab-content');
  const buttons = document.querySelectorAll('.tab-button');
  tabs.forEach(tab => tab.classList.remove('active'));
  buttons.forEach(btn => btn.classList.remove('active'));
  document.getElementById(tabName).classList.add('active');
  event.target.classList.add('active');
}

document.addEventListener('DOMContentLoaded', () => {
  const studentSignupForm = document.getElementById('studentSignupForm');
  const studentLoginForm = document.getElementById('studentLoginForm');
  const committeeSignupForm = document.getElementById('committeeSignupForm');
  const committeeLoginForm = document.getElementById('committeeLoginForm');

  // After student signup, show login form
  studentSignupForm.addEventListener('submit', (e) => {
    e.preventDefault();
    alert("Signed up successfully. Please login.");
    studentSignupForm.style.display = "none";
    studentLoginForm.style.display = "block";
  });

  // After committee signup, show login form
  committeeSignupForm.addEventListener('submit', (e) => {
    e.preventDefault();
    alert("Signed up successfully. Please login.");
    committeeSignupForm.style.display = "none";
    committeeLoginForm.style.display = "block";
  });

  // Forgot Password for student
  const forgotStudent = document.getElementById('forgotStudent');
  const forgotStudentBox = document.getElementById('studentForgotBox');

  forgotStudent.addEventListener('click', () => {
    forgotStudentBox.style.display = 'block';
  });
});
