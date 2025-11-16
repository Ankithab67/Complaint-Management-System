<?php
require_once __DIR__ . '/auth.php';
logout();
// redirect to home after logout
header('Location: /LandF/index.php');
exit;
