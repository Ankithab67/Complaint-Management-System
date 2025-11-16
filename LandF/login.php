<?php
require_once __DIR__ . '/auth.php';
// if already logged in, redirect home
if(is_logged_in()){
    header('Location: /LandF/index.php');
    exit;
}

$error = '';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if(!$email || !$password){
        $error = 'Please enter email and password.';
    } else {
        $user = find_user_by_email($email);
        if(!$user || !password_verify($password, $user['password'])){
            $error = 'Invalid email or password.';
        } else {
      // ensure role exists
      if(!isset($user['role'])) $user['role'] = 'user';
      login_user_session($user);
            header('Location: /LandF/index.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Login — Back2U</title>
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
        <h3 class="auth-title">Login</h3>
        <?php if($error): ?><div class="auth-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <label>Email
          <input type="email" name="email" required>
        </label>
        <label>Password
          <input type="password" name="password" required>
        </label>
        <button class="btn primary" type="submit">Login</button>
        <div class="auth-footer">Don't have an account? <a href="signup.php">Signup here</a></div>
      </form>
    </div>
  </main>
  <footer class="site-footer">
    <div class="container">© Back2U — Lost & Found</div>
  </footer>
</body>
</html>
