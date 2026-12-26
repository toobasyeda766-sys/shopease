<?php
require_once __DIR__ . '/config/database.php';

$featuredStmt = $conn->query(
    'SELECT products.id, products.name, products.price, products.image,
            categories.name AS category_name
     FROM products
     INNER JOIN categories ON products.category_id = categories.id
     ORDER BY products.id DESC
     LIMIT 4'
);
$featuredProducts = $featuredStmt->fetchAll(PDO::FETCH_ASSOC);

$categoriesStmt = $conn->query(
    'SELECT categories.id, categories.name, COUNT(products.id) AS product_count
     FROM categories
     LEFT JOIN products ON products.category_id = categories.id
     GROUP BY categories.id, categories.name
     ORDER BY categories.name'
);
$categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);
$categoryIdsByName = array_column($categories, 'id', 'name');

$bestSellersStmt = $conn->query(
    'SELECT products.id, products.name, products.price, products.image,
            categories.name AS category_name, SUM(order_items.quantity) AS units_sold
     FROM order_items
     INNER JOIN products ON order_items.product_id = products.id
     INNER JOIN categories ON products.category_id = categories.id
     GROUP BY products.id, products.name, products.price, products.image, categories.name
     ORDER BY units_sold DESC, products.id DESC
     LIMIT 4'
);
$bestSellers = $bestSellersStmt->fetchAll(PDO::FETCH_ASSOC);

function renderProductCard(array $product, string $badge): void
{
    $productId = (int) $product['id'];
    $productName = htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8');
    $categoryName = htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8');
    $imageName = htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8');
    $badgeText = htmlspecialchars($badge, ENT_QUOTES, 'UTF-8');
    ?>
    <div class="col">
        <article class="card home-product-card h-100">
            <a href="product-details.php?id=<?php echo $productId; ?>" class="home-product-image-link">
                <img
                    src="assets/images/<?php echo $imageName; ?>"
                    class="home-product-image"
                    alt="<?php echo $productName; ?>"
                    loading="lazy"
                >
            </a>
            <div class="card-body d-flex flex-column">
                <span class="home-product-badge"><?php echo $badgeText; ?></span>
                <p class="home-product-category"><?php echo $categoryName; ?></p>
                <h3 class="home-product-name"><?php echo $productName; ?></h3>
                <p class="home-product-price">Rs. <?php echo number_format((float) $product['price'], 2); ?></p>
                <a href="product-details.php?id=<?php echo $productId; ?>" class="home-product-link mt-auto">
                    View product <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </article>
    </div>
    <?php
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Shop everyday essentials, electronics, fashion, home appliances, and beauty products at ShopEase.">
    <title>ShopEase | Everyday shopping, made easy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=fullscreen-pexels-slideshow-1">
</head>
<body id="top" class="home-page">
    <nav class="navbar navbar-expand-lg navbar-dark homepage-navbar">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">ShopEase</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu"
                aria-controls="navbarMenu" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarMenu">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link active" aria-current="page" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="products.php">Products</a></li>
                    <li class="nav-item"><a class="nav-link" href="cart.php">Cart</a></li>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main>
        <section class="hero-section" aria-label="Featured ShopEase collections">
            <div id="homeHeroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel"
                data-bs-interval="2000" data-bs-pause="false">
                <div class="carousel-indicators">
                    <button type="button" data-bs-target="#homeHeroCarousel" data-bs-slide-to="0"
                        class="active" aria-current="true" aria-label="Show shopping"></button>
                    <button type="button" data-bs-target="#homeHeroCarousel" data-bs-slide-to="1"
                        aria-label="Show fashion"></button>
                    <button type="button" data-bs-target="#homeHeroCarousel" data-bs-slide-to="2"
                        aria-label="Show shopping bags"></button>
                    <button type="button" data-bs-target="#homeHeroCarousel" data-bs-slide-to="3"
                        aria-label="Show beauty"></button>
                    <button type="button" data-bs-target="#homeHeroCarousel" data-bs-slide-to="4"
                        aria-label="Show deals"></button>
                    <button type="button" data-bs-target="#homeHeroCarousel" data-bs-slide-to="5"
                        aria-label="Show more shopping"></button>
                </div>
                <div class="carousel-inner">
                    <div class="carousel-item active hero-slide hero-slide-shopping" aria-roledescription="slide" aria-label="1 of 6">
                        <div class="hero-content">
                            <p class="hero-eyebrow">WELCOME TO SHOPEASE</p>
                            <h1>Shop smart.<br>Live better.</h1>
                            <p class="hero-copy">Discover everyday favorites for your home, style, and routine.</p>
                            <a href="products.php" class="hero-cta">Explore products <span aria-hidden="true">&rarr;</span></a>
                        </div>
                    </div>
                    <div class="carousel-item hero-slide hero-slide-fashion" aria-roledescription="slide" aria-label="2 of 6">
                        <div class="hero-content">
                            <p class="hero-eyebrow">FIND YOUR EVERYDAY STYLE</p>
                            <h2>Fresh looks.<br>Just for you.</h2>
                            <p class="hero-copy">Explore fashion and accessories for every day.</p>
                            <a href="products.php<?php echo isset($categoryIdsByName['Fashion']) ? '?category=' . (int) $categoryIdsByName['Fashion'] : ''; ?>" class="hero-cta">
                                Shop fashion <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>
                    <div class="carousel-item hero-slide hero-slide-bags" aria-roledescription="slide" aria-label="3 of 6">
                        <div class="hero-content">
                            <p class="hero-eyebrow">A LITTLE SOMETHING SPECIAL</p>
                            <h2>Find a new<br>favorite today.</h2>
                            <p class="hero-copy">Browse useful picks and thoughtful gifts for every occasion.</p>
                            <a href="products.php" class="hero-cta">Browse all picks <span aria-hidden="true">&rarr;</span></a>
                        </div>
                    </div>
                    <div class="carousel-item hero-slide hero-slide-beauty" aria-roledescription="slide" aria-label="4 of 6">
                        <div class="hero-content">
                            <p class="hero-eyebrow">A MOMENT FOR YOU</p>
                            <h2>Everyday care.<br>Everyday glow.</h2>
                            <p class="hero-copy">Find your beauty and self-care essentials.</p>
                            <a href="products.php<?php echo isset($categoryIdsByName['Beauty']) ? '?category=' . (int) $categoryIdsByName['Beauty'] : ''; ?>" class="hero-cta">
                                Shop beauty <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>
                    <div class="carousel-item hero-slide hero-slide-sale" aria-roledescription="slide" aria-label="5 of 6">
                        <div class="hero-content">
                            <p class="hero-eyebrow">GOOD FINDS, ALL IN ONE PLACE</p>
                            <h2>Something great<br>is waiting.</h2>
                            <p class="hero-copy">Make your next everyday find with ShopEase.</p>
                            <a href="products.php" class="hero-cta">Start exploring <span aria-hidden="true">&rarr;</span></a>
                        </div>
                    </div>
                    <div class="carousel-item hero-slide hero-slide-cart" aria-roledescription="slide" aria-label="6 of 6">
                        <div class="hero-content">
                            <p class="hero-eyebrow">SHOP YOUR WAY</p>
                            <h2>More to love.<br>Easy to find.</h2>
                            <p class="hero-copy">Explore the collections and find what fits your day.</p>
                            <a href="products.php" class="hero-cta">View all products <span aria-hidden="true">&rarr;</span></a>
                        </div>
                    </div>
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#homeHeroCarousel"
                    data-bs-slide="prev" aria-label="Previous slide">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#homeHeroCarousel"
                    data-bs-slide="next" aria-label="Next slide">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                </button>
            </div>
        </section>

        <section class="home-section container" id="featured-products">
            <div class="home-section-heading">
                <p class="section-eyebrow">A GOOD PLACE TO START</p>
                <h2>Featured Products</h2>
                <p>Everyday favourites to make your next find a little easier.</p>
            </div>
            <?php if ($featuredProducts): ?>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
                    <?php foreach ($featuredProducts as $product): ?>
                        <?php renderProductCard($product, 'Featured'); ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="home-empty-state">Products are being added. Please check back soon.</p>
            <?php endif; ?>
            <div class="home-section-action">
                <a href="products.php" class="text-link">View all products <span aria-hidden="true">&rarr;</span></a>
            </div>
        </section>

        <section class="category-section">
            <div class="container home-section">
                <div class="home-section-heading">
                    <p class="section-eyebrow">BROWSE YOUR WAY</p>
                    <h2>Shop by Category</h2>
                    <p>Find what you need, one collection at a time.</p>
                </div>
                <?php if ($categories): ?>
                    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
                        <?php foreach ($categories as $index => $category): ?>
                            <div class="col">
                                <a class="category-tile" href="products.php?category=<?php echo (int) $category['id']; ?>">
                                    <span class="category-number"><?php echo sprintf('%02d', $index + 1); ?></span>
                                    <span class="category-name"><?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="category-count">
                                        <?php echo (int) $category['product_count']; ?>
                                        <?php echo (int) $category['product_count'] === 1 ? 'product' : 'products'; ?>
                                    </span>
                                    <span class="category-arrow" aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="home-empty-state">Categories are being prepared. Please check back soon.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="home-section container" id="best-sellers">
            <div class="home-section-heading">
                <p class="section-eyebrow">CUSTOMER FAVOURITES</p>
                <h2>Best Selling Products</h2>
                <p>Popular picks, ranked by the quantities customers have ordered.</p>
            </div>
            <?php if ($bestSellers): ?>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
                    <?php foreach ($bestSellers as $product): ?>
                        <?php renderProductCard($product, number_format((int) $product['units_sold']) . ' sold'); ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="home-empty-panel">
                    <p>Sales favourites will appear here as orders come in.</p>
                    <a href="products.php" class="text-link">Explore all products <span aria-hidden="true">&rarr;</span></a>
                </div>
            <?php endif; ?>
        </section>

        <section class="benefits-section">
            <div class="container">
                <div class="row row-cols-1 row-cols-md-3 g-4">
                    <div class="col">
                        <article class="benefit-item">
                            <span class="benefit-number">01</span>
                            <h2>Thoughtful finds</h2>
                            <p>Browse a considered selection of products across everyday categories.</p>
                        </article>
                    </div>
                    <div class="col">
                        <article class="benefit-item">
                            <span class="benefit-number">02</span>
                            <h2>Simple shopping</h2>
                            <p>Explore products, manage your cart, and place an order in a few steps.</p>
                        </article>
                    </div>
                    <div class="col">
                        <article class="benefit-item">
                            <span class="benefit-number">03</span>
                            <h2>Clear checkout</h2>
                            <p>Review your order total and choose an available checkout option.</p>
                        </article>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="home-footer">
        <div class="shop-marquee">
            <div class="shop-marquee-track" aria-hidden="true">
                <div class="shop-marquee-group">
                    <span><span class="shop-marquee-symbol">&#x1F4CD;</span>Karachi, Pakistan</span>
                    <span><span class="shop-marquee-symbol shop-marquee-heart">&#x2764;</span>Discover More. Shop Better. Live Happier.</span>
                </div>
                <div class="shop-marquee-group">
                    <span><span class="shop-marquee-symbol">&#x1F4CD;</span>Karachi, Pakistan</span>
                    <span><span class="shop-marquee-symbol shop-marquee-heart">&#x2764;</span>Discover More. Shop Better. Live Happier.</span>
                </div>
            </div>
            <p class="visually-hidden">Karachi, Pakistan. Discover More. Shop Better. Live Happier.</p>
        </div>
        <div class="container">
            <div class="row gy-4">
                <div class="col-lg-5">
                    <a class="footer-brand" href="index.php">ShopEase</a>
                    <p class="footer-description">Discover More. Shop Better. Live Happier.</p>
                    <p class="footer-location"><span aria-hidden="true">&#x1F4CD;</span> Karachi, Pakistan</p>
                    <a class="footer-location-link" href="https://www.google.com/maps/search/?api=1&amp;query=Karachi%2C%20Pakistan"
                        target="_blank" rel="noopener noreferrer">
                        View Location <span aria-hidden="true">&#8599;</span>
                    </a>
                </div>
                <div class="col-6 col-lg-3">
                    <h2 class="footer-heading">Explore</h2>
                    <ul class="footer-links">
                        <li><a href="products.php">All products</a></li>
                        <li><a href="#featured-products">Featured products</a></li>
                        <li><a href="#best-sellers">Best sellers</a></li>
                        <li><a href="about.php">About ShopEase</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-4">
                    <h2 class="footer-heading">Shopping information</h2>
                    <ul class="footer-links">
                        <li><a href="cart.php">Your cart</a></li>
                        <li><a href="login.php">Sign in</a></li>
                        <li><a href="register.php">Create an account</a></li>
                    </ul>
                    <p class="footer-note">Simulated payment is for demonstration only. No real payment is processed.</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> ShopEase | Discover More. Shop Better. Live Happier.<br>Proudly Serving Karachi, Pakistan &#10084;&#65039;</p>
                <a href="#top" class="footer-top-link">Back to top &uarr;</a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
