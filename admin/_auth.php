<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$adminUserId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
if ($adminUserId === false || $adminUserId === null || $adminUserId < 1) {
    header('Location: login.php');
    exit;
}

$stmt = $conn->prepare('SELECT id, name, role FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$adminUserId]);
$adminUser = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$adminUser || $adminUser['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$_SESSION['role'] = $adminUser['role'];
$_SESSION['user_name'] = $adminUser['name'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function admin_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function admin_csrf_valid($token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function admin_render_header(string $title): void
{
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo admin_h($title); ?> | ShopEase Admin</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="../assets/css/style.css">
    </head>
    <body class="bg-light">
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
            <div class="container">
                <a class="navbar-brand fw-bold" href="index.php">ShopEase Admin</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav"
                    aria-controls="adminNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="adminNav">
                    <div class="navbar-nav me-auto">
                        <a class="nav-link" href="index.php">Dashboard</a>
                        <a class="nav-link" href="products.php">Products</a>
                        <a class="nav-link" href="categories.php">Categories</a>
                        <a class="nav-link" href="orders.php">Orders</a>
                        <a class="nav-link" href="payments.php">Payments</a>
                    </div>
                    <span class="navbar-text me-3"><?php echo admin_h($GLOBALS['adminUser']['name']); ?></span>
                    <form method="post" action="logout.php">
                        <input type="hidden" name="csrf_token"
                            value="<?php echo admin_h($_SESSION['csrf_token']); ?>">
                        <button class="btn btn-outline-light btn-sm" type="submit">Log out</button>
                    </form>
                </div>
            </div>
        </nav>
        <main class="container my-4">
    <?php
}

function admin_render_footer(): void
{
    ?>
        </main>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
}
