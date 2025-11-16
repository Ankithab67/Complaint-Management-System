// Basic interactions for landing page
document.addEventListener('DOMContentLoaded', function(){
  const toggle = document.getElementById('themeToggle');
  // simple theme toggle that toggles a .dark class (for future use)
  toggle && toggle.addEventListener('change', function(){
    if(this.checked) document.body.classList.add('dark');
    else document.body.classList.remove('dark');
  });

  // make links with .btn-link open report.php (server side) -- nothing fancy
  document.querySelectorAll('.btn-link').forEach(a=>{
    a.addEventListener('click', function(e){
      // allow normal navigation
    });
  });
  
  // account dropdown
  const acctBtn = document.querySelector('.acct-btn');
  const acctMenu = document.querySelector('.acct-menu');
  if(acctBtn){
    acctBtn.addEventListener('click', function(e){
      e.stopPropagation();
      acctMenu && acctMenu.classList.toggle('open');
    });
    document.addEventListener('click', function(){
      acctMenu && acctMenu.classList.remove('open');
    });
  }

  // confirmation handling for forms with .confirm-action
  document.querySelectorAll('form.confirm-action').forEach(function(f){
    f.addEventListener('submit', function(e){
      var msg = f.getAttribute('data-message') || 'Are you sure?';
      if(!confirm(msg)){
        e.preventDefault();
      }
    });
  });
});
