<?php
require __DIR__ . '/bootstrap.php';

if (!is_post()) { redirect('../signup.html'); }

$name = post('name');
$email = strtolower((string)post('email'));
$password = post('password');
$confirm = post('confirm');

if (!$name || !$email || !$password || !$confirm) { redirect('../signup.html?err=missing'); }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { redirect('../signup.html?err=email'); }
if ($password !== $confirm) { redirect('../signup.html?err=nomatch'); }
if (strlen($password) < 6) { redirect('../signup.html?err=weak'); }

$pdo = db();

$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
if ($stmt->fetch()) { redirect('../signup.html?err=exists'); }

$hash = password_hash($password, PASSWORD_DEFAULT);
$ins = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
$ins->execute([$name, $email, $hash]);

$_SESSION['user_id'] = (int)$pdo->lastInsertId();
$_SESSION['user_name'] = $name;
$_SESSION['user_email'] = $email;

redirect('../index.php?msg=signedup');
?>


