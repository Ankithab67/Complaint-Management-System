<?php require __DIR__ . '/php/bootstrap.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Back2U | Lost & Found</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="theme-dark">
    <?php include __DIR__ . '/includes/nav.php'; ?>

    <main>
        <section class="hero">
            <div class="container hero-inner">
                <h1 class="hero-title">Lost &amp; Found Management System</h1>
                <p class="hero-subtitle">Easily report and retrieve lost items with our system.</p>
                <div class="hero-cta">
                    <a href="<?php echo isset($_SESSION['user_id']) ? 'report.php' : 'login.php?next=report.php'; ?>" class="btn btn-primary btn-lg" id="cta-report">Report Item</a>
                    <a href="<?php echo isset($_SESSION['user_id']) ? 'my_reports.php' : 'login.php?next=my_reports.php'; ?>" class="btn btn-secondary btn-lg" id="cta-myreports" style="margin-left:12px">My Reports</a>
                </div>
            </div>
            <div class="hero-art" aria-hidden="true"></div>
        </section>

        <section class="features">
            <div class="container cards">
                <article class="card">
                    <h3 class="card-title">Easy Reporting</h3>
                    <p class="card-text">Quickly submit lost and found reports.</p>
                </article>
                <article class="card">
                    <h3 class="card-title">Verified Listings</h3>
                    <p class="card-text">Ensuring accurate and valid reports.</p>
                </article>
                <article class="card">
                    <h3 class="card-title">Secure System</h3>
                    <p class="card-text">Your data is safe and protected.</p>
                </article>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; <span id="year"></span> Back2U Lost &amp; Found</p>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
    <script>document.getElementById('year').textContent = new Date().getFullYear();</script>
</body>
</html>


