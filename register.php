<?php
session_start();
require_once __DIR__ . '/config/database.php';

$message = '';
$messageType = '';
$name = '';
$email = '';
$phone = '';
$address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nameInput = $_POST['name'] ?? null;
    $emailInput = $_POST['email'] ?? null;
    $passwordInput = $_POST['password'] ?? null;
    $phoneInput = $_POST['phone'] ?? null;
    $addressInput = $_POST['address'] ?? null;

    $name = is_string($nameInput) ? trim($nameInput) : '';
    $email = is_string($emailInput) ? trim($emailInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';
    $phone = is_string($phoneInput) ? trim($phoneInput) : '';
    $address = is_string($addressInput) ? trim($addressInput) : '';

    if (
        $name === ''
        || strlen($name) > 150
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        || strlen($email) > 254
        || strlen($password) < 8
        || strlen($phone) > 20
    ) {
        $message = 'Enter valid details. Password must be at least 8 characters.';
        $messageType = 'danger';
    } else {
        $check = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);

        if ($check->fetch(PDO::FETCH_ASSOC)) {
            $message = 'This email is already registered.';
            $messageType = 'danger';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                'INSERT INTO users (name, email, password, phone, address)
                 VALUES (?, ?, ?, ?, ?)'
            );

            try {
                $stmt->execute([
                    $name,
                    $email,
                    $hashedPassword,
                    $phone !== '' ? $phone : null,
                    $address !== '' ? $address : null,
                ]);
                $message = 'Registration successful! You can now login.';
                $messageType = 'success';
                $name = '';
                $email = '';
                $phone = '';
                $address = '';
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }

                $message = 'This email is already registered.';
                $messageType = 'danger';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | ShopEase</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <header class="shop-topbar">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">ShopEase</a>
            <a class="shop-topbar-link" href="login.php">Already a member? <span>Sign in</span></a>
        </div>
    </header>

    <main class="auth-main auth-main-register">
        <div class="container">
            <div class="auth-layout">
                <section class="auth-intro" aria-label="About ShopEase">
                    <p class="auth-eyebrow">A BETTER WAY TO FIND YOUR FAVOURITES</p>
                    <h1 aria-label="Make room for everyday good.">Make room for<span>everyday good.</span></h1>
                    <p class="auth-intro-copy">Create an account to make everyday shopping feel a little easier.</p>
                    <div class="auth-benefits">
                        <div class="auth-benefit">
                            <span class="auth-benefit-number">01</span>
                            <div><strong>All your picks together</strong><span>Keep the products you love in one place.</span></div>
                        </div>
                        <div class="auth-benefit">
                            <span class="auth-benefit-number">02</span>
                            <div><strong>Checkout with ease</strong><span>Move from basket to order in a few steps.</span></div>
                        </div>
                    </div>
                </section>

                <section class="auth-card" aria-labelledby="register-heading">
                    <div class="auth-card-heading">
                        <p class="auth-card-eyebrow">JOIN SHOPEASE</p>
                        <h2 id="register-heading">Create your account</h2>
                        <p>It only takes a moment to get started.</p>
                    </div>

                    <?php if ($message !== ''): ?>
                        <div class="alert alert-<?php echo $messageType; ?>" role="alert">
                            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="register.php">
                        <div class="mb-3">
                            <label for="name" class="form-label">Full name</label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                class="form-control auth-input"
                                maxlength="150"
                                placeholder="Your name"
                                value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"
                                autocomplete="name"
                                required
                            >
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email address</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control auth-input"
                                maxlength="254"
                                placeholder="you@example.com"
                                value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                                autocomplete="email"
                                required
                            >
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control auth-input"
                                minlength="8"
                                placeholder="At least 8 characters"
                                autocomplete="new-password"
                                required
                            >
                            <small class="auth-field-hint">Use at least 8 characters.</small>
                        </div>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="phone" class="form-label">Phone <span class="auth-optional">(optional)</span></label>
                                <input
                                    type="tel"
                                    id="phone"
                                    name="phone"
                                    class="form-control auth-input"
                                    maxlength="20"
                                    placeholder="Phone number"
                                    value="<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>"
                                    autocomplete="tel"
                                >
                            </div>
                            <div class="col-sm-6">
                                <label for="address" class="form-label">Address <span class="auth-optional">(optional)</span></label>
                                <textarea
                                    id="address"
                                    name="address"
                                    class="form-control auth-input"
                                    rows="1"
                                    placeholder="Delivery address"
                                    autocomplete="street-address"
                                ><?php echo htmlspecialchars($address, ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>
                        </div>
                        <button type="submit" class="auth-submit mt-4">Create account</button>
                    </form>

                    <p class="auth-switch">Already have an account? <a href="login.php">Sign in</a></p>
                </section>
            </div>
        </div>
    </main>
    <footer class="auth-footer">&copy; 2026 ShopEase <span aria-hidden="true">&middot;</span> Discover More. Shop Better. Live Happier.</footer>
</body>
</html>
