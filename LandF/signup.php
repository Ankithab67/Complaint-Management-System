<?php
require_once __DIR__ . '/auth.php';
if(is_logged_in()){
    header('Location: /LandF/index.php');
    exit;
}

$error = '';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
  $name = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $password2 = $_POST['password2'] ?? '';
  if(!$name || !$email || !$password){
    $error = 'Please fill all required fields.';
  } elseif($password !== $password2){
    $error = 'Passwords do not match.';
  } elseif(find_user_by_email($email)){
    $error = 'An account with that email already exists.';
  } else {
    // create user with default role 'user'
    $user = create_user($name, $email, $password);
    if($user){
      // ensure the stored user has a role property (default 'user')
      $users = load_users();
      foreach($users as &$u){
        if($u['email'] === $email){
          if(!isset($u['role'])) $u['role'] = 'user';
        }
      }
      save_users($users);

      login_user_session(array_merge($user, ['role' => 'user']));
      header('Location: /LandF/index.php');
      exit;
    } else {
      $error = 'Could not create account.';
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Signup — Back2U</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
  <header class="site-header">
    <div class="container nav-row">
      <a class="brand" href="index.php">Back2U</a>
    </div>
  </header>
  <main class="hero" style="min-height:70vh;padding-top:110px">
    <div class="auth-wrap">
      <form class="auth-box" method="post" action="">
        <h3 class="auth-title">Signup</h3>
        <?php if($error): ?><div class="auth-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <label>Name
          <input type="text" name="name" required>
        </label>
        <label>Email
          <input type="email" name="email" required>
        </label>
        <label>Password
          <input type="password" name="password" required>
        </label>
        <label>Confirm Password
          <input type="password" name="password2" required>
        </label>
        <button class="btn primary" type="submit">Signup</button>
        <div class="auth-footer">Already have an account? <a href="login.php">Login here</a></div>
      </form>
    </div>
  </main>
  <footer class="site-footer">
    <div class="container">© Back2U — Lost & Found</div>
  </footer>
</body>
</html>
