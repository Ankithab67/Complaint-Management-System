<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Page Links Test</h2>";

// List of pages to check
$pages = [
    'login.php',
    'register.php',
    'dashboard.php',
    'view_complaints.php',
    'upcoming_reminders.php',
    'config.php'
];

echo "<h3>File Existence Check:</h3>";
foreach ($pages as $page) {
    if (file_exists($page)) {
        echo "✅ {$page} exists<br>";
        echo "Full path: " . realpath($page) . "<br>";
        echo "Permissions: " . substr(sprintf('%o', fileperms($page)), -4) . "<br><br>";
    } else {
        echo "❌ {$page} does not exist<br><br>";
    }
}

// Get the current URL base
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
$baseURL = $protocol . $host . dirname($_SERVER['PHP_SELF']);

echo "<h3>Current Configuration:</h3>";
echo "Base URL: " . $baseURL . "<br>";
echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "Script Filename: " . $_SERVER['SCRIPT_FILENAME'] . "<br>";
echo "PHP_SELF: " . $_SERVER['PHP_SELF'] . "<br><br>";

echo "<h3>Test Links:</h3>";
foreach ($pages as $page) {
    echo "<a href='{$page}' target='_blank'>{$page}</a><br>";
}

// Create .htaccess file to ensure proper URL handling
$htaccess = <<<EOT
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteBase /final/
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [L]
</IfModule>
EOT;

file_put_contents('.htaccess', $htaccess);
echo "<br><h3>.htaccess file created/updated</h3>";

?> 