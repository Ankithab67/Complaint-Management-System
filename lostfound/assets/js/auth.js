(function(){
	function toggleFor(button){
		const input = button.dataset.toggle;
		const field = document.getElementById(input);
		if(!field) return;
		if(field.type === 'password'){
			field.type = 'text';
			button.setAttribute('aria-label','Hide password');
		}else{
			field.type = 'password';
			button.setAttribute('aria-label','Show password');
		}
	}

	document.querySelectorAll('.icon-btn[data-toggle]').forEach(function(btn){
		btn.addEventListener('click', function(){ toggleFor(btn); });
	});

	const signupForm = document.getElementById('signupForm');
	if(signupForm){
		signupForm.addEventListener('submit', function(e){
			const data = new FormData(signupForm);
			if(data.get('password') !== data.get('confirm')){
				e.preventDefault();
				alert('Passwords do not match');
			}
			// allow normal submit to PHP when valid
		});
	}

	const loginForm = document.getElementById('loginForm');
	if(loginForm){
		loginForm.addEventListener('submit', function(){
			// allow normal submit to PHP
		});
	}
})();


