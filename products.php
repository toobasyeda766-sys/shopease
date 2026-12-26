<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$cartMessage = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);

$activeCategory = null;
$categoryError = '';
$categoryRequested = array_key_exists('category', $_GET);

if ($categoryRequested) {
    $categoryParam = $_GET['category'];
    $categoryId = is_string($categoryParam)
        ? filter_var($categoryParam, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;

    if ($categoryId === false) {
        http_response_code(400);
        $categoryError = 'Invalid category selection.';
    } else {
        $categoryStmt = $conn->prepare('SELECT id, name FROM categories WHERE id = :id');
        $categoryStmt->execute(['id' => $categoryId]);
        $activeCategory = $categoryStmt->fetch(PDO::FETCH_ASSOC);

        if (!$activeCategory) {
            http_response_code(404);
            $categoryError = 'The selected category could not be found.';
        }
    }
}

$sql = 'SELECT products.id, products.name, products.description, products.price,
               products.image, products.stock, categories.name AS category_name
        FROM products
        INNER JOIN categories ON products.category_id = categories.id';

if ($categoryError !== '') {
    $products = [];
} else {
    if ($activeCategory) {
        $sql .= ' WHERE products.category_id = :category_id';
    }
    $sql .= ' ORDER BY products.id DESC';

    $stmt = $conn->prepare($sql);
    if ($activeCategory) {
        $stmt->bindValue(':category_id', (int) $activeCategory['id'], PDO::PARAM_INT);
    }
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products | ShopEase</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">ShopEase</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu"
                aria-controls="navbarMenu" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarMenu">
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="index.php">Home</a>
                    <a class="nav-link" href="about.php">About</a>
                    <a class="nav-link active" aria-current="page" href="products.php">Products</a>
                    <a class="nav-link" href="cart.php">Cart</a>
                    <a class="nav-link" href="login.php">Login</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="container my-5">
        <h1 class="text-center mb-4">
            <?php echo $activeCategory ? htmlspecialchars($activeCategory['name'], ENT_QUOTES, 'UTF-8') : 'Our Products'; ?>
        </h1>
        <?php if ($categoryError !== ''): ?>
            <div class="alert alert-warning" role="alert">
                <?php echo htmlspecialchars($categoryError, ENT_QUOTES, 'UTF-8'); ?>
                <a href="products.php" class="alert-link">Browse all products</a>.
            </div>
        <?php endif; ?>
        <?php if ($cartMessage !== ''): ?>
            <div class="alert alert-info" role="status">
                <?php echo htmlspecialchars($cartMessage, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        <div class="row">
            <?php if ($products): ?>
                <?php foreach ($products as $product): ?>
                    <div class="col-md-4 col-sm-6 mb-4">
                        <article class="card h-100 shadow-sm">
                            <img
                                src="assets/images/<?php echo htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                class="card-img-top product-img"
                                alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"
                            >
                            <div class="card-body d-flex flex-column">
                                <h2 class="card-title h5">
                                    <?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>
                                </h2>
                                <p class="text-muted mb-2">
                                    <?php echo htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                                <p>
                                    <?php echo htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                                <h3 class="h5 text-primary">
                                    Rs. <?php echo number_format((float) $product['price'], 2); ?>
                                </h3>
                                <p>Stock: <?php echo (int) $product['stock']; ?></p>
                                <a
                                    href="product-details.php?id=<?php echo (int) $product['id']; ?>"
                                    class="btn btn-primary w-100"
                                >View Details</a>
                                <?php if ((int) $product['stock'] > 0): ?>
                                    <form action="add-to-cart.php" method="post">
                                        <input type="hidden" name="csrf_token"
                                            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="btn btn-success w-100 mt-2">Add to Cart</button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" class="btn btn-secondary w-100 mt-2" disabled>Out of Stock</button>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-center">No products available.</p>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-dark text-white text-center p-3">
        <p class="mb-0">&copy; 2026 ShopEase | Discover More. Shop Better. Live Happier.<br>Proudly Serving Karachi, Pakistan &#10084;&#65039;</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
