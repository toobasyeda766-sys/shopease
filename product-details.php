<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$rawProductId = $_GET['id'] ?? null;
$productId = is_string($rawProductId)
    ? filter_var($rawProductId, FILTER_VALIDATE_INT)
    : false;
$product = null;
$productImages = [];
$imageCredits = [];
$error = null;

if ($productId === false || $productId === null || $productId < 1) {
    http_response_code(400);
    $error = 'Invalid product ID.';
} else {
    $stmt = $conn->prepare(
        'SELECT products.id, products.name, products.description, products.price,
                products.image, products.stock, categories.name AS category_name
         FROM products
         INNER JOIN categories ON products.category_id = categories.id
         WHERE products.id = :id'
    );
    $stmt->execute(['id' => $productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        http_response_code(404);
        $error = 'Product not found.';
    } else {
        $imageStmt = $conn->prepare(
            'SELECT image, alt_text, attribution, source_url
             FROM product_images
             WHERE product_id = :product_id
             ORDER BY sort_order, id'
        );
        $imageStmt->execute(['product_id' => (int) $product['id']]);
        $galleryImages = $imageStmt->fetchAll(PDO::FETCH_ASSOC);
        $primaryImage = [
            'image' => $product['image'],
            'alt_text' => $product['name'],
            'attribution' => null,
            'source_url' => null,
        ];

        foreach ($galleryImages as $image) {
            if ($image['image'] === $product['image']) {
                $primaryImage = $image;
            } else {
                $productImages[] = $image;
            }

            if (
                !empty($image['attribution'])
                && !empty($image['source_url'])
                && !isset($imageCredits[$image['attribution']])
            ) {
                $imageCredits[$image['attribution']] = $image;
            }
        }

        array_unshift($productImages, $primaryImage);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Details | ShopEase</title>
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
                    <a class="nav-link" href="products.php">Products</a>
                    <a class="nav-link" href="cart.php">Cart</a>
                    <a class="nav-link" href="login.php">Login</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="container my-5">
        <?php if ($error !== null): ?>
            <div class="alert alert-warning text-center" role="alert">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="text-center">
                <a href="products.php" class="btn btn-outline-dark">Back to Products</a>
            </div>
        <?php else: ?>
            <div class="row align-items-center">
                <div class="col-md-6 mb-4">
                    <div class="product-gallery">
                        <div class="product-gallery-main rounded shadow-sm">
                            <img
                                id="productGalleryMain"
                                src="assets/images/<?php echo htmlspecialchars($productImages[0]['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                class="product-detail-img"
                                alt="<?php echo htmlspecialchars($productImages[0]['alt_text'], ENT_QUOTES, 'UTF-8'); ?>"
                            >
                        </div>
                        <?php if (count($productImages) > 1): ?>
                            <div class="product-gallery-thumbnails" role="group" aria-label="More product photos">
                                <?php foreach ($productImages as $index => $image): ?>
                                    <button
                                        type="button"
                                        class="product-gallery-thumbnail<?php echo $index === 0 ? ' is-active' : ''; ?>"
                                        data-image="assets/images/<?php echo htmlspecialchars($image['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-alt="<?php echo htmlspecialchars($image['alt_text'], ENT_QUOTES, 'UTF-8'); ?>"
                                        aria-label="Show photo <?php echo $index + 1; ?> of <?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                        aria-pressed="<?php echo $index === 0 ? 'true' : 'false'; ?>"
                                    >
                                        <img
                                            src="assets/images/<?php echo htmlspecialchars($image['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                            alt=""
                                        >
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php foreach ($imageCredits as $credit): ?>
                            <p class="product-image-credit">
                                <?php echo htmlspecialchars($credit['attribution'], ENT_QUOTES, 'UTF-8'); ?>.
                                <a href="<?php echo htmlspecialchars($credit['source_url'], ENT_QUOTES, 'UTF-8'); ?>"
                                    target="_blank" rel="noopener noreferrer">View source</a>
                            </p>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <h1><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p class="text-muted">
                        Category:
                        <?php echo htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                    <h2 class="h3 text-primary my-3">
                        Rs. <?php echo number_format((float) $product['price'], 2); ?>
                    </h2>
                    <p><?php echo htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>Available Stock:</strong> <?php echo (int) $product['stock']; ?></p>

                    <?php if ((int) $product['stock'] > 0): ?>
                        <form action="add-to-cart.php" method="post">
                            <input type="hidden" name="csrf_token"
                                value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn btn-primary btn-lg">Add to Cart</button>
                        </form>
                    <?php else: ?>
                        <button class="btn btn-secondary" disabled>Out of Stock</button>
                    <?php endif; ?>

                    <div class="mt-4">
                        <a href="products.php" class="btn btn-outline-dark">Back to Products</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <footer class="bg-dark text-white text-center p-3">
        <p class="mb-0">&copy; 2026 ShopEase | Discover More. Shop Better. Live Happier.<br>Proudly Serving Karachi, Pakistan &#10084;&#65039;</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php if (count($productImages) > 1): ?>
        <script>
            document.querySelectorAll('.product-gallery-thumbnail').forEach(function (thumbnail) {
                thumbnail.addEventListener('click', function () {
                    var mainImage = document.getElementById('productGalleryMain');
                    var thumbnails = document.querySelectorAll('.product-gallery-thumbnail');

                    mainImage.src = this.dataset.image;
                    mainImage.alt = this.dataset.alt;
                    thumbnails.forEach(function (item) {
                        item.classList.remove('is-active');
                        item.setAttribute('aria-pressed', 'false');
                    });
                    this.classList.add('is-active');
                    this.setAttribute('aria-pressed', 'true');
                });
            });
        </script>
    <?php endif; ?>
</body>
</html>
