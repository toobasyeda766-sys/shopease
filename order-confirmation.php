<?php
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

$userId = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
$rawOrderId = $_GET['id'] ?? null;
$orderId = is_string($rawOrderId) ? filter_var($rawOrderId, FILTER_VALIDATE_INT) : false;
$order = null;
$items = [];

if ($userId !== false && $userId > 0 && $orderId !== false && $orderId !== null && $orderId > 0) {
    $stmt = $conn->prepare(
        'SELECT orders.id, orders.shipping_name, orders.shipping_email, orders.shipping_phone,
                orders.shipping_address, orders.total_amount, orders.status, orders.created_at,
                payments.payment_method, payments.status AS payment_status
         FROM orders
         LEFT JOIN payments ON payments.order_id = orders.id
         WHERE orders.id = ? AND orders.user_id = ?
         ORDER BY payments.id DESC
         LIMIT 1'
    );
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($order) {
        $stmt = $conn->prepare(
            'SELECT product_name, unit_price, quantity
             FROM order_items
             WHERE order_id = ?
             ORDER BY id'
        );
        $stmt->execute([$orderId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!$order) {
    http_response_code(404);
}

$paymentLabels = [
    'cash_on_delivery' => 'Cash on Delivery',
    'simulated' => 'Simulated payment (no real charge)',
];
$paymentLabel = $order
    ? ($paymentLabels[$order['payment_method']] ?? 'Payment method unavailable')
    : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation | ShopEase</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">ShopEase</a>
            <div class="d-flex align-items-center gap-3">
                <a href="about.php" class="link-light text-decoration-none">About</a>
                <a href="products.php" class="btn btn-outline-light">Continue Shopping</a>
            </div>
        </div>
    </nav>

    <main class="container my-5">
        <?php if (!$order): ?>
            <div class="alert alert-warning" role="alert">Order not found.</div>
            <a href="products.php" class="btn btn-primary">Back to Products</a>
        <?php else: ?>
            <div class="card shadow-sm p-4">
                <div class="alert alert-success" role="status">
                    <h1 class="h3">Thank you for your order!</h1>
                    <p class="mb-0">Order #<?php echo (int) $order['id']; ?> has been placed.</p>
                </div>

                <h2 class="h4 mt-2">Order Items</h2>
                <?php foreach ($items as $item): ?>
                    <?php
                    $priceParts = explode('.', (string) $item['unit_price'], 2);
                    $fraction = str_pad($priceParts[1] ?? '', 2, '0');
                    $unitPriceCents = ((int) $priceParts[0] * 100) + (int) substr($fraction, 0, 2);
                    $subtotalCents = $unitPriceCents * (int) $item['quantity'];
                    ?>
                    <div class="d-flex justify-content-between gap-3 border-bottom py-2">
                        <span>
                            <?php echo htmlspecialchars($item['product_name'], ENT_QUOTES, 'UTF-8'); ?>
                            × <?php echo (int) $item['quantity']; ?>
                        </span>
                        <span>Rs. <?php echo number_format($subtotalCents / 100, 2); ?></span>
                    </div>
                <?php endforeach; ?>

                <div class="d-flex justify-content-between mt-3">
                    <strong>Total</strong>
                    <strong>Rs. <?php echo number_format((float) $order['total_amount'], 2); ?></strong>
                </div>

                <h2 class="h4 mt-4">Delivery</h2>
                <p class="mb-1"><?php echo htmlspecialchars($order['shipping_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="mb-1"><?php echo htmlspecialchars($order['shipping_email'], ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="mb-1"><?php echo htmlspecialchars($order['shipping_phone'], ENT_QUOTES, 'UTF-8'); ?></p>
                <p><?php echo nl2br(htmlspecialchars($order['shipping_address'], ENT_QUOTES, 'UTF-8')); ?></p>

                <h2 class="h4 mt-2">Payment</h2>
                <p class="mb-1"><?php echo htmlspecialchars($paymentLabel, ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="mb-1">
                    Payment status:
                    <?php echo htmlspecialchars($order['payment_status'] ?? 'unavailable', ENT_QUOTES, 'UTF-8'); ?>
                </p>
                <p class="mb-0">
                    Order status: <?php echo htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8'); ?>
                </p>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
