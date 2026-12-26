<?php
require_once __DIR__ . '/_auth.php';

$message = $_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);
$messageType = 'success';
$allowedStatuses = ['pending', 'processing', 'shipped', 'delivered'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    $rawId = $_POST['order_id'] ?? null;
    $rawStatus = $_POST['status'] ?? null;
    $orderId = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
    $status = is_string($rawStatus) ? $rawStatus : '';

    if (!admin_csrf_valid($token)) {
        $message = 'Your request could not be verified. Please try again.';
        $messageType = 'danger';
    } elseif ($orderId === false || $orderId === null || $orderId < 1 || !in_array($status, $allowedStatuses, true)) {
        $message = 'Choose a valid order and status.';
        $messageType = 'danger';
    } else {
        $stmt = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$status, $orderId]);
        $existsStmt = $conn->prepare('SELECT id FROM orders WHERE id = ?');
        $existsStmt->execute([$orderId]);

        if ($existsStmt->fetchColumn()) {
            $_SESSION['admin_notice'] = 'Order status updated.';
            header('Location: orders.php');
            exit;
        }

        $message = 'Order not found.';
        $messageType = 'danger';
    }
}

$orders = $conn->query(
    'SELECT orders.id, orders.shipping_name, orders.shipping_email, orders.shipping_phone,
            orders.shipping_address, orders.total_amount, orders.status, orders.created_at,
            users.name AS account_name, payments.payment_method, payments.status AS payment_status
     FROM orders
     INNER JOIN users ON users.id = orders.user_id
     LEFT JOIN payments ON payments.order_id = orders.id
     ORDER BY orders.created_at DESC, orders.id DESC'
)->fetchAll(PDO::FETCH_ASSOC);

$itemsByOrder = [];
if ($orders) {
    $orderIds = [];
    foreach ($orders as $order) {
        $orderIds[] = (int) $order['id'];
    }
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $stmt = $conn->prepare(
        'SELECT order_id, product_name, unit_price, quantity
         FROM order_items
         WHERE order_id IN (' . $placeholders . ')
         ORDER BY order_id, id'
    );
    $stmt->execute($orderIds);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $itemsByOrder[$item['order_id']][] = $item;
    }
}

admin_render_header('Orders');
?>
<h1 class="mb-4">Manage Orders</h1>

<?php if ($message !== ''): ?>
    <div class="alert alert-<?php echo admin_h($messageType); ?>" role="alert"><?php echo admin_h($message); ?></div>
<?php endif; ?>

<section class="card shadow-sm p-4">
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    <th>Order</th><th>Customer / Delivery</th><th>Items</th>
                    <th>Total</th><th>Payment</th><th>Status</th><th>Update</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>
                            <strong>#<?php echo (int) $order['id']; ?></strong><br>
                            <small><?php echo admin_h($order['created_at']); ?></small>
                        </td>
                        <td>
                            <?php echo admin_h($order['shipping_name']); ?><br>
                            <small>
                                <?php echo admin_h($order['shipping_email']); ?><br>
                                <?php echo admin_h($order['shipping_phone']); ?><br>
                                <?php echo nl2br(admin_h($order['shipping_address'])); ?>
                            </small>
                        </td>
                        <td>
                            <?php foreach ($itemsByOrder[$order['id']] ?? [] as $item): ?>
                                <?php echo admin_h($item['product_name']); ?>
                                × <?php echo (int) $item['quantity']; ?><br>
                            <?php endforeach; ?>
                        </td>
                        <td>Rs. <?php echo number_format((float) $order['total_amount'], 2); ?></td>
                        <td>
                            <?php echo admin_h($order['payment_method'] ?? 'N/A'); ?><br>
                            <small><?php echo admin_h($order['payment_status'] ?? 'N/A'); ?></small>
                        </td>
                        <td><?php echo admin_h($order['status']); ?></td>
                        <td>
                            <form method="post" action="orders.php" class="d-flex gap-2">
                                <input type="hidden" name="csrf_token" value="<?php echo admin_h($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                                <select name="status" class="form-select form-select-sm" aria-label="Order status">
                                    <?php foreach ($allowedStatuses as $statusOption): ?>
                                        <option value="<?php echo admin_h($statusOption); ?>"
                                            <?php echo $order['status'] === $statusOption ? 'selected' : ''; ?>>
                                            <?php echo ucfirst($statusOption); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-sm btn-primary">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$orders): ?>
                    <tr><td colspan="7" class="text-center">No orders found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_render_footer(); ?>
