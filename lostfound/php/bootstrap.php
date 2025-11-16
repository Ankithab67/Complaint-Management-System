<?php
session_start();

$configPath = __DIR__ . '/config.php';
if (!file_exists($configPath)) {
	http_response_code(500);
	exit('Missing config.php. Copy php/config.sample.php to php/config.php and set DB credentials.');
}
$cfg = require $configPath;

function db(): PDO {
	static $pdo = null;
	global $cfg;
	if ($pdo === null) {
		$dsn = 'mysql:host=' . $cfg['db_host'] . ';dbname=' . $cfg['db_name'] . ';charset=' . $cfg['db_charset'];
		$options = [
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
			PDO::ATTR_EMULATE_PREPARES => false,
		];
		$pdo = new PDO($dsn, $cfg['db_user'], $cfg['db_pass'], $options);
	}
	return $pdo;
}

function redirect(string $url): void { header('Location: ' . $url); exit; }
function post(string $key, ?string $default = null): ?string { return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default; }
function is_post(): bool { return strtoupper($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }

?>


