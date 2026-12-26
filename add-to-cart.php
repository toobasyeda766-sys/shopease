<?php
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: products.php');
    exit;
}

$submittedToken = $_POST['csrf_token'] ?? null;
if (
    !is_string($submittedToken)
    || empty($_SESSION['csrf_token'])
    || !hash_equals($_SESSION['csrf_token'], $submittedToken)
) {
    $_SESSION['cart_message'] = 'Your request could not be verified. Please try again.';
    header('Location: products.php');
    exit;
}

$rawProductId = $_POST['product_id'] ?? null;
$rawQuantity = $_POST['quantity'] ?? null;
$productId = is_string($rawProductId) ? filter_var($rawProductId, FILTER_VALIDATE_INT) : false;
$quantity = is_string($rawQuantity) ? filter_var($rawQuantity, FILTER_VALIDATE_INT) : false;
$userId = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);

if (
    $productId === false || $productId === null || $productId < 1
    || $quantity === false || $quantity === null || $quantity < 1
    || $userId === false || $userId < 1
) {
    $_SESSION['cart_message'] = 'Invalid product or quantity.';
    header('Location: products.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare('SELECT id, stock FROM products WHERE id = ? FOR UPDATE');
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        $conn->rollBack();
        $_SESSION['cart_message'] = 'That product is no longer available.';
        header('Location: products.php');
        exit;
    }

    if ((int) $product['stock'] < $quantity) {
        $conn->rollBack();
        $_SESSION['cart_message'] = 'There is not enough stock for that quantity.';
        header('Location: products.php');
        exit;
    }

    $stmt = $conn->prepare(
        'INSERT INTO cart (user_id) VALUES (?)
         ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
    );
    $stmt->execute([$userId]);
    $cartId = (int) $conn->lastInsertId();

    $stmt = $conn->prepare(
        'SELECT quantity FROM cart_items WHERE cart_id = ? AND product_id = ?'
    );
    $stmt->execute([$cartId, $productId]);
    $existingItem = $stmt->fetch(PDO::FETCH_ASSOC);
    $newQuantity = $quantity + ($existingItem ? (int) $existingItem['quantity'] : 0);

    if ($newQuantity > (int) $product['stock']) {
        $conn->rollBack();
        $_SESSION['cart_message'] = 'Requested quantity exceeds available stock.';
        header('Location: cart.php');
        exit;
    }

    if ($existingItem) {
        $stmt = $conn->prepare(
            'UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND product_id = ?'
        );
        $stmt->execute([$newQuantity, $cartId, $productId]);
    } else {
        $stmt = $conn->prepare(
            'INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)'
        );
        $stmt->execute([$cartId, $productId, $quantity]);
    }

    $conn->commit();
    header('Location: cart.php');
    exit;
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log('ShopEase add-to-cart failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to update your cart. Please try again.');
}
