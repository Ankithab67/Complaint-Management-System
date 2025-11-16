<?php
require __DIR__ . '/bootstrap.php';

if (!is_post()) { redirect('../login.php'); }

$email = strtolower((string)post('email'));
$password = post('password');
if (!$email || !$password) { redirect('../login.php?err=missing'); }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { redirect('../login.php?err=email'); }

$pdo = db();
$stmt = $pdo->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();
if (!$user || !password_verify($password, $user['password_hash'])) { redirect('../login.php?err=invalid'); }

$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_email'] = $user['email'];

redirect('../index.php?msg=loggedin');
?>


