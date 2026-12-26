<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? null;
    $emailInput = $_POST['email'] ?? null;
    $passwordInput = $_POST['password'] ?? null;
    $email = is_string($emailInput) ? trim($emailInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    if (
        !is_string($submittedToken)
        || !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        $error = 'Your request could not be verified. Please try again.';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false || $password === '') {
        $error = 'Invalid email or password.';
    } else {
        $stmt = $conn->prepare(
            'SELECT id, name, password, role FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: ' . ($user['role'] === 'admin' ? 'admin/index.php' : 'index.php'));
            exit;
        }

        $error = 'Invalid email or password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | ShopEase</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <header class="shop-topbar">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">ShopEase</a>
            <a class="shop-topbar-link" href="products.php">Continue shopping <span aria-hidden="true">&rarr;</span></a>
        </div>
    </header>

    <main class="auth-main">
        <div class="container">
            <div class="auth-layout">
                <section class="auth-intro" aria-label="ShopEase member benefits">
                    <p class="auth-eyebrow">YOUR EVERYDAY SHOPPING, SIMPLIFIED</p>
                    <h1>Welcome back.<span>Good to see you.</span></h1>
                    <p class="auth-intro-copy">Sign in to pick up where you left off and keep your favourite finds close.</p>
                    <div class="auth-benefits">
                        <div class="auth-benefit">
                            <span class="auth-benefit-number">01</span>
                            <div><strong>Your cart, ready</strong><span>Come back to the items you saved.</span></div>
                        </div>
                        <div class="auth-benefit">
                            <span class="auth-benefit-number">02</span>
                            <div><strong>A simpler checkout</strong><span>Your shopping journey in one place.</span></div>
                        </div>
                    </div>
                </section>

                <section class="auth-card" aria-labelledby="login-heading">
                    <div class="auth-card-heading">
                        <p class="auth-card-eyebrow">MEMBER SIGN IN</p>
                        <h2 id="login-heading">Sign in to your account</h2>
                        <p>Enter your email and password to continue.</p>
                    </div>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="login.php">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
                        >
                        <div class="mb-3">
                            <label for="email" class="form-label">Email address</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control auth-input"
                                placeholder="you@example.com"
                                value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                                autocomplete="email"
                                required
                            >
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control auth-input"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >
                        </div>
                        <button type="submit" class="auth-submit">Sign in</button>
                    </form>

                    <p class="auth-switch">New to ShopEase? <a href="register.php">Create an account</a></p>
                    <div class="auth-secondary-links">
                        <a href="admin/login.php">Admin login</a>
                        <a href="about.php">About ShopEase</a>
                    </div>
                </section>
            </div>
        </div>
    </main>
    <footer class="auth-footer">&copy; 2026 ShopEase <span aria-hidden="true">&middot;</span> Discover More. Shop Better. Live Happier.</footer>
</body>
</html>
