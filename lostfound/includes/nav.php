<?php
require_once __DIR__ . '/../php/bootstrap.php';
$isLoggedIn = isset($_SESSION['user_id']);
$displayName = $isLoggedIn ? ($_SESSION['user_name'] ?? 'Account') : null;
?>
<header class="navbar">
	<div class="container nav-inner">
		<div class="brand">
			<a href="/lostfound/index.php" class="btn btn-link" style="padding:0">
				<span class="pin">📍</span>
				<span class="brand-name">Back2U</span>
			</a>
		</div>
		<nav class="nav-links">
			<a href="/lostfound/index.php" class="btn btn-link<?= basename($_SERVER['PHP_SELF'])==='index.php'?' active':'' ?>">Home</a>
			<a href="/lostfound/report.php" class="btn btn-link<?= basename($_SERVER['PHP_SELF'])==='report.php'?' active':'' ?>" id="nav-report">Report Item</a>
			<?php if($isLoggedIn): ?>
				<a href="/lostfound/my_reports.php" class="btn btn-link<?= basename($_SERVER['PHP_SELF'])==='my_reports.php'?' active':'' ?>" id="nav-myreports">My Reports</a>
			<?php endif; ?>
			<a href="#" class="btn btn-link" id="nav-listings">View Listings</a>
		</nav>
		<div class="nav-actions">
			<label class="switch">
				<input type="checkbox" id="themeToggle" checked>
				<span class="slider"></span>
			</label>
			<?php if(!$isLoggedIn): ?>
				<a href="/lostfound/login.php" class="btn btn-outline">Login</a>
				<a href="/lostfound/signup.php" class="btn btn-primary">Signup</a>
			<?php else: ?>
				<span class="btn btn-link" style="cursor:default;">👤 <?= htmlspecialchars($displayName) ?></span>
				<a href="/lostfound/php/logout.php" class="btn btn-outline">Logout</a>
			<?php endif; ?>
		</div>
	</div>
</header>


