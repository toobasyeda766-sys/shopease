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

$customerStmt = $conn->prepare('SELECT name, email, phone, address FROM users WHERE id = ?');
$customerStmt->execute([$userId]);
$customer = $customerStmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

$shippingName = $customer['name'];
$shippingEmail = $customer['email'];
$shippingPhone = $customer['phone'] ?? '';
$shippingAddress = $customer['address'] ?? '';
$paymentMethod = 'cod';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nameInput = $_POST['shipping_name'] ?? null;
    $emailInput = $_POST['shipping_email'] ?? null;
    $phoneInput = $_POST['shipping_phone'] ?? null;
    $addressInput = $_POST['shipping_address'] ?? null;
    $paymentInput = $_POST['payment_method'] ?? null;
    $submittedToken = $_POST['csrf_token'] ?? null;

    $shippingName = is_string($nameInput) ? trim($nameInput) : '';
    $shippingEmail = is_string($emailInput) ? trim($emailInput) : '';
    $shippingPhone = is_string($phoneInput) ? trim($phoneInput) : '';
    $shippingAddress = is_string($addressInput) ? trim($addressInput) : '';
    $paymentMethod = is_string($paymentInput) ? $paymentInput : '';

    if (
        !is_string($submittedToken)
        || !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        $error = 'Your request could not be verified. Please try again.';
    } elseif (
        $shippingName === ''
        || strlen($shippingName) > 150
        || filter_var($shippingEmail, FILTER_VALIDATE_EMAIL) === false
        || strlen($shippingEmail) > 254
        || $shippingPhone === ''
        || strlen($shippingPhone) > 20
        || $shippingAddress === ''
        || strlen($shippingAddress) > 60000
    ) {
        $error = 'Enter a valid name, email, phone number, and shipping address.';
    } elseif (!in_array($paymentMethod, ['cod', 'simulated'], true)) {
        $error = 'Choose a valid payment method.';
    } else {
        try {
            $conn->beginTransaction();

            $stmt = $conn->prepare('SELECT id FROM cart WHERE user_id = ? FOR UPDATE');
            $stmt->execute([$userId]);
            $cart = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$cart) {
                $conn->rollBack();
                $error = 'Your cart is empty.';
            } else {
                $stmt = $conn->prepare(
                    'SELECT cart_items.product_id, cart_items.quantity, products.name,
                            products.price, products.stock
                     FROM cart_items
                     INNER JOIN products ON products.id = cart_items.product_id
                     WHERE cart_items.cart_id = ?
                     ORDER BY products.id
                     FOR UPDATE'
                );
                $stmt->execute([$cart['id']]);
                $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (!$orderItems) {
                    $conn->rollBack();
                    $error = 'Your cart is empty.';
                } else {
                    $totalCents = 0;
                    foreach ($orderItems as $item) {
                        if ((int) $item['quantity'] < 1 || (int) $item['stock'] < (int) $item['quantity']) {
                            $error = 'Some items no longer have enough stock. Please review your cart.';
                            break;
                        }

                        $priceParts = explode('.', (string) $item['price'], 2);
                        $fraction = str_pad($priceParts[1] ?? '', 2, '0');
                        $unitPriceCents = ((int) $priceParts[0] * 100) + (int) substr($fraction, 0, 2);
                        $totalCents += $unitPriceCents * (int) $item['quantity'];
                    }

                    if ($totalCents > 9999999999) {
                        $error = 'The order total is too large to process.';
                    }

                    if ($error !== '') {
                        $conn->rollBack();
                    } else {
                        $totalAmount = sprintf('%d.%02d', intdiv($totalCents, 100), $totalCents % 100);
                        $stmt = $conn->prepare(
                            'INSERT INTO orders
                                (user_id, shipping_name, shipping_email, shipping_phone,
                                 shipping_address, total_amount, status)
                             VALUES (?, ?, ?, ?, ?, ?, ?)'
                        );
                        $stmt->execute([
                            $userId,
                            $shippingName,
                            $shippingEmail,
                            $shippingPhone,
                            $shippingAddress,
                            $totalAmount,
                            'pending',
                        ]);
                        $orderId = (int) $conn->lastInsertId();

                        $insertItem = $conn->prepare(
                            'INSERT INTO order_items
                                (order_id, product_id, product_name, unit_price, quantity)
                             VALUES (?, ?, ?, ?, ?)'
                        );
                        $decreaseStock = $conn->prepare(
                            'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?'
                        );

                        foreach ($orderItems as $item) {
                            $insertItem->execute([
                                $orderId,
                                $item['product_id'],
                                $item['name'],
                                $item['price'],
                                $item['quantity'],
                            ]);
                            $decreaseStock->execute([
                                $item['quantity'],
                                $item['product_id'],
                                $item['quantity'],
                            ]);

                            if ($decreaseStock->rowCount() !== 1) {
                                throw new PDOException('Product stock changed during checkout.');
                            }
                        }

                        $paymentStatus = $paymentMethod === 'simulated' ? 'simulated' : 'pending';
                        $paymentName = $paymentMethod === 'simulated' ? 'simulated' : 'cash_on_delivery';
                        $stmt = $conn->prepare(
                            'INSERT INTO payments (order_id, amount, currency, payment_method, status)
                             VALUES (?, ?, ?, ?, ?)'
                        );
                        $stmt->execute([$orderId, $totalAmount, 'PKR', $paymentName, $paymentStatus]);

                        $stmt = $conn->prepare('DELETE FROM cart_items WHERE cart_id = ?');
                        $stmt->execute([$cart['id']]);

                        $conn->commit();
                        header('Location: order-confirmation.php?id=' . $orderId);
                        exit;
                    }
                }
            }
        } catch (PDOException $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log('ShopEase checkout failed: ' . $e->getMessage());
            http_response_code(500);
            $error = 'Checkout could not be completed. Please try again.';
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
        'SELECT products.name, products.price, products.image, products.stock,
                cart_items.quantity
         FROM cart_items
         INNER JOIN products ON products.id = cart_items.product_id
         WHERE cart_items.cart_id = ?
         ORDER BY cart_items.id'
    );
    $stmt->execute([$cart['id']]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as $item) {
        $priceParts = explode('.', (string) $item['price'], 2);
        $fraction = str_pad($priceParts[1] ?? '', 2, '0');
        $unitPriceCents = ((int) $priceParts[0] * 100) + (int) substr($fraction, 0, 2);
        $totalCents += $unitPriceCents * (int) $item['quantity'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | ShopEase</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">ShopEase</a>
            <div class="d-flex align-items-center gap-3">
                <a href="about.php" class="link-light text-decoration-none">About</a>
                <a href="cart.php" class="btn btn-outline-light">Back to Cart</a>
            </div>
        </div>
    </nav>

    <main class="container my-5">
        <h1 class="mb-4">Checkout</h1>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if ($items): ?>
            <div class="row g-4">
                <section class="col-lg-7" aria-labelledby="shipping-heading">
                    <div class="card shadow-sm p-4">
                        <h2 id="shipping-heading" class="h4 mb-3">Shipping Details</h2>
                        <form method="post" action="checkout.php">
                            <input type="hidden" name="csrf_token"
                                value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="mb-3">
                                <label for="shipping_name" class="form-label">Full Name</label>
                                <input type="text" id="shipping_name" name="shipping_name" class="form-control"
                                    maxlength="150" value="<?php echo htmlspecialchars($shippingName, ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="shipping_email" class="form-label">Email</label>
                                <input type="email" id="shipping_email" name="shipping_email" class="form-control"
                                    maxlength="254" value="<?php echo htmlspecialchars($shippingEmail, ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="shipping_phone" class="form-label">Phone</label>
                                <input type="tel" id="shipping_phone" name="shipping_phone" class="form-control"
                                    maxlength="20" value="<?php echo htmlspecialchars($shippingPhone, ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="shipping_address" class="form-label">Shipping Address</label>
                                <textarea id="shipping_address" name="shipping_address" class="form-control"
                                    rows="4" required><?php echo htmlspecialchars($shippingAddress, ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>
                            <fieldset class="mb-4">
                                <legend class="form-label">Payment Method</legend>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method"
                                        id="payment-cod" value="cod" <?php echo $paymentMethod === 'cod' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="payment-cod">Cash on Delivery</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method"
                                        id="payment-simulated" value="simulated" <?php echo $paymentMethod === 'simulated' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="payment-simulated">
                                        Simulated payment (no real charge)
                                    </label>
                                </div>
                            </fieldset>
                            <button type="submit" class="btn btn-primary btn-lg w-100">Place Order</button>
                        </form>
                    </div>
                </section>

                <section class="col-lg-5" aria-labelledby="summary-heading">
                    <div class="card shadow-sm p-4">
                        <h2 id="summary-heading" class="h4 mb-3">Order Summary</h2>
                        <?php foreach ($items as $item): ?>
                            <?php
                            $priceParts = explode('.', (string) $item['price'], 2);
                            $fraction = str_pad($priceParts[1] ?? '', 2, '0');
                            $unitPriceCents = ((int) $priceParts[0] * 100) + (int) substr($fraction, 0, 2);
                            $subtotalCents = $unitPriceCents * (int) $item['quantity'];
                            ?>
                            <div class="d-flex justify-content-between gap-3 border-bottom py-2">
                                <span>
                                    <?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>
                                    × <?php echo (int) $item['quantity']; ?>
                                </span>
                                <span>Rs. <?php echo number_format($subtotalCents / 100, 2); ?></span>
                            </div>
                        <?php endforeach; ?>
                        <div class="d-flex justify-content-between mt-3">
                            <strong>Total</strong>
                            <strong>Rs. <?php echo number_format($totalCents / 100, 2); ?></strong>
                        </div>
                        <p class="small text-muted mt-3 mb-0">
                            Simulated payments do not process or store real payment details.
                        </p>
                    </div>
                </section>
            </div>
        <?php else: ?>
            <div class="alert alert-info">Your shopping cart is empty.</div>
            <a href="products.php" class="btn btn-primary">Continue Shopping</a>
        <?php endif; ?>
    </main>
</body>
</html>
