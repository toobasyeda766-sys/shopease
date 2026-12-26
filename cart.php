<?php
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userId = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
if ($userId === false || $userId < 1) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? null;
    $action = $_POST['action'] ?? null;

    if (
        !is_string($submittedToken)
        || !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        $error = 'Your request could not be verified. Please try again.';
    } elseif (!is_string($action)) {
        $error = 'Invalid cart action.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM cart WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $cart = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cart) {
            $error = 'Your cart is empty.';
        } else {
            $rawItemId = $_POST['cart_item_id'] ?? null;
            $itemId = is_string($rawItemId) ? filter_var($rawItemId, FILTER_VALIDATE_INT) : false;

            if ($itemId === false || $itemId === null || $itemId < 1) {
                $error = 'Invalid cart item.';
            } elseif ($action === 'remove') {
                $stmt = $conn->prepare('DELETE FROM cart_items WHERE id = ? AND cart_id = ?');
                $stmt->execute([$itemId, $cart['id']]);
                if ($stmt->rowCount() > 0) {
                    header('Location: cart.php');
                    exit;
                }
                $error = 'Cart item not found.';
            } elseif ($action === 'update') {
                $rawQuantity = $_POST['quantity'] ?? null;
                $quantity = is_string($rawQuantity)
                    ? filter_var($rawQuantity, FILTER_VALIDATE_INT)
                    : false;

                if ($quantity === false || $quantity === null || $quantity < 1) {
                    $error = 'Enter a quantity of at least 1.';
                } else {
                    $stmt = $conn->prepare(
                        'SELECT products.stock
                         FROM cart_items
                         INNER JOIN products ON products.id = cart_items.product_id
                         WHERE cart_items.id = ? AND cart_items.cart_id = ?'
                    );
                    $stmt->execute([$itemId, $cart['id']]);
                    $item = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$item) {
                        $error = 'Cart item not found.';
                    } elseif ($quantity > (int) $item['stock']) {
                        $error = 'Requested quantity exceeds available stock.';
                    } else {
                        $stmt = $conn->prepare(
                            'UPDATE cart_items SET quantity = ? WHERE id = ? AND cart_id = ?'
                        );
                        $stmt->execute([$quantity, $itemId, $cart['id']]);
                        header('Location: cart.php');
                        exit;
                    }
                }
            } else {
                $error = 'Invalid cart action.';
            }
        }
    }
}

$stmt = $conn->prepare('SELECT id FROM cart WHERE user_id = ? LIMIT 1');
$stmt->execute([$userId]);
$cart = $stmt->fetch(PDO::FETCH_ASSOC);
$items = [];
$totalCents = 0;

if ($cart) {
    $stmt = $conn->prepare(
        'SELECT cart_items.id, cart_items.quantity, products.name, products.price,
                products.image, products.stock
         FROM cart_items
         INNER JOIN products ON products.id = cart_items.product_id
         WHERE cart_items.cart_id = ?
         ORDER BY cart_items.id'
    );
    $stmt->execute([$cart['id']]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | ShopEase</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark shop-topbar">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">ShopEase</a>
            <div class="shop-topbar-actions">
                <a href="about.php" class="shop-topbar-link">About</a>
                <a href="products.php" class="shop-topbar-button">Continue shopping</a>
            </div>
        </div>
    </nav>

    <main class="container cart-page">
        <header class="cart-page-heading">
            <div>
                <p class="cart-eyebrow">YOUR SELECTION</p>
                <h1>Shopping cart</h1>
                <p>Review your items before you head to checkout.</p>
            </div>
            <?php if ($items): ?>
                <span class="cart-item-count">
                    <?php echo count($items); ?> <?php echo count($items) === 1 ? 'product' : 'products'; ?>
                </span>
            <?php endif; ?>
        </header>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger cart-alert" role="alert">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if ($items): ?>
            <div class="row g-4 align-items-start">
                <section class="col-lg-8" aria-label="Cart items">
                    <div class="cart-panel">
                        <div class="cart-panel-heading">
                            <h2>Items in your cart</h2>
                            <span><?php echo count($items); ?> <?php echo count($items) === 1 ? 'item' : 'items'; ?></span>
                        </div>
                        <?php foreach ($items as $item): ?>
                            <?php
                            $unitPriceCents = (int) round((float) $item['price'] * 100);
                            $subtotalCents = $unitPriceCents * (int) $item['quantity'];
                            $totalCents += $subtotalCents;
                            ?>
                            <article class="cart-item-row">
                                <div class="cart-item-image-wrap">
                                    <img
                                        src="assets/images/<?php echo htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                        class="cart-item-image"
                                        alt="<?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                    >
                                </div>
                                <div class="cart-item-details">
                                    <h3><?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <p class="cart-item-unit-price">Rs. <?php echo number_format((float) $item['price'], 2); ?> each</p>
                                    <?php if ((int) $item['stock'] > 0): ?>
                                        <div class="cart-item-actions">
                                            <form action="cart.php" method="post" class="cart-quantity-form">
                                                <input type="hidden" name="csrf_token"
                                                    value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="cart_item_id" value="<?php echo (int) $item['id']; ?>">
                                                <label for="quantity-<?php echo (int) $item['id']; ?>">Qty</label>
                                                <input
                                                    type="number"
                                                    id="quantity-<?php echo (int) $item['id']; ?>"
                                                    name="quantity"
                                                    class="form-control cart-quantity"
                                                    min="1"
                                                    max="<?php echo (int) $item['stock']; ?>"
                                                    value="<?php echo (int) $item['quantity']; ?>"
                                                    required
                                                >
                                                <button type="submit" class="cart-update-button">Update</button>
                                            </form>
                                            <?php if ((int) $item['quantity'] > (int) $item['stock']): ?>
                                                <small class="cart-stock-warning">Only <?php echo (int) $item['stock']; ?> left in stock.</small>
                                            <?php endif; ?>
                                            <form action="cart.php" method="post">
                                                <input type="hidden" name="csrf_token"
                                                    value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="cart_item_id" value="<?php echo (int) $item['id']; ?>">
                                                <button type="submit" class="cart-remove-button">Remove item</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <p class="cart-stock-warning">Currently out of stock</p>
                                        <form action="cart.php" method="post">
                                            <input type="hidden" name="csrf_token"
                                                value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="cart_item_id" value="<?php echo (int) $item['id']; ?>">
                                            <button type="submit" class="cart-remove-button">Remove item</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                                <p class="cart-item-subtotal">Rs. <?php echo number_format($subtotalCents / 100, 2); ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
                <aside class="col-lg-4" aria-labelledby="cart-summary-heading">
                    <div class="cart-summary">
                        <h2 id="cart-summary-heading">Order summary</h2>
                        <div class="cart-summary-line">
                            <span>Subtotal</span>
                            <strong>Rs. <?php echo number_format($totalCents / 100, 2); ?></strong>
                        </div>
                        <p class="cart-summary-note">Review your delivery details at checkout.</p>
                        <a href="checkout.php" class="cart-checkout-button">Proceed to checkout <span aria-hidden="true">&rarr;</span></a>
                        <a href="products.php" class="cart-continue-link">Continue shopping</a>
                    </div>
                </aside>
            </div>
        <?php else: ?>
            <section class="cart-empty-state">
                <p class="cart-eyebrow">NOTHING HERE JUST YET</p>
                <h2>Your cart is waiting for something good.</h2>
                <p>Browse the collection and add your favourite finds to get started.</p>
                <a href="products.php" class="cart-checkout-button">Explore products <span aria-hidden="true">&rarr;</span></a>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
