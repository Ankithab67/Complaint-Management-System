<?php require __DIR__ . '/php/bootstrap.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Signup | Back2U</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="theme-dark">
    <?php include __DIR__ . '/includes/nav.php'; ?>
    <main>
        <section class="form-wrap">
            <form class="card form" id="signupForm" autocomplete="on" method="post" action="php/signup.php">
                <h2 class="form-title">Create account</h2>
                <label class="form-label" for="name">Full name</label>
                <input id="name" name="name" type="text" class="input" placeholder="Jane Doe" required>
                <label class="form-label" for="email">Email</label>
                <input id="email" name="email" type="email" class="input" placeholder="you@example.com" required>
                <label class="form-label" for="password">Password</label>
                <div class="input-group">
                    <input id="password" name="password" type="password" class="input" placeholder="Create a password" minlength="6" required>
                    <button type="button" class="icon-btn" data-toggle="password" aria-label="Show password">👁️</button>
                </div>
                <label class="form-label" for="confirm">Confirm password</label>
                <div class="input-group">
                    <input id="confirm" name="confirm" type="password" class="input" placeholder="Repeat password" minlength="6" required>
                    <button type="button" class="icon-btn" data-toggle="confirm" aria-label="Show password">👁️</button>
                </div>
                <button class="btn btn-primary btn-lg" type="submit">Create account</button>
                <p class="muted small">Already have an account? <a href="login.php">Login</a></p>
            </form>
        </section>
    </main>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/auth.js"></script>
</body>
</html>


