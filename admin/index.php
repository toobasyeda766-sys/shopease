<?php
require_once __DIR__ . '/_auth.php';

$lowStockLimit = 5;
$statsStmt = $conn->prepare(
    "SELECT
        (SELECT COUNT(*) FROM products) AS product_count,
        (SELECT COUNT(*) FROM users WHERE role = 'customer') AS customer_count,
        (SELECT COUNT(*) FROM orders) AS order_count,
        (SELECT COALESCE(SUM(total_amount), 0) FROM orders) AS revenue,
        (SELECT COUNT(*) FROM products WHERE stock <= :stock_limit) AS low_stock_count"
);
$statsStmt->bindValue(':stock_limit', $lowStockLimit, PDO::PARAM_INT);
$statsStmt->execute();
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

$recentOrders = $conn->query(
    'SELECT id, shipping_name, total_amount, status, created_at
     FROM orders
     ORDER BY created_at DESC, id DESC
     LIMIT 5'
)->fetchAll(PDO::FETCH_ASSOC);

$lowStockStmt = $conn->prepare(
    'SELECT id, name, stock
     FROM products
     WHERE stock <= :stock_limit
     ORDER BY stock ASC, name ASC
     LIMIT 5'
);
$lowStockStmt->bindValue(':stock_limit', $lowStockLimit, PDO::PARAM_INT);
$lowStockStmt->execute();
$lowStockProducts = $lowStockStmt->fetchAll(PDO::FETCH_ASSOC);

$orderStatusClasses = [
    'pending' => 'warning',
    'processing' => 'info',
    'shipped' => 'primary',
    'delivered' => 'success',
];

admin_render_header('Dashboard');
?>
<div class="admin-dashboard">
    <header class="admin-dashboard-heading">
        <div>
            <p class="admin-dashboard-eyebrow">SHOP MANAGEMENT</p>
            <h1>Admin Dashboard</h1>
            <p class="admin-dashboard-intro">A live overview of your store activity and inventory.</p>
        </div>
        <a href="products.php" class="btn btn-dark">Manage products <span aria-hidden="true">&rarr;</span></a>
    </header>

    <section class="row g-3 mb-4" aria-label="Store overview">
        <div class="col-12 col-sm-6 col-xl-3">
            <article class="card admin-stat-card admin-stat-products h-100">
                <div class="card-body">
                    <p class="admin-stat-label">Total Products</p>
                    <p class="admin-stat-value"><?php echo number_format((int) $stats['product_count']); ?></p>
                    <a href="products.php" class="admin-stat-link">Manage inventory <span aria-hidden="true">&rarr;</span></a>
                </div>
            </article>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <article class="card admin-stat-card admin-stat-customers h-100">
                <div class="card-body">
                    <p class="admin-stat-label">Registered Customers</p>
                    <p class="admin-stat-value"><?php echo number_format((int) $stats['customer_count']); ?></p>
                    <p class="admin-stat-note">Customer accounts</p>
                </div>
            </article>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <article class="card admin-stat-card admin-stat-orders h-100">
                <div class="card-body">
                    <p class="admin-stat-label">Total Orders</p>
                    <p class="admin-stat-value"><?php echo number_format((int) $stats['order_count']); ?></p>
                    <a href="orders.php" class="admin-stat-link">Review orders <span aria-hidden="true">&rarr;</span></a>
                </div>
            </article>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <article class="card admin-stat-card admin-stat-revenue h-100">
                <div class="card-body">
                    <p class="admin-stat-label">Total Revenue</p>
                    <p class="admin-stat-value admin-stat-currency">
                        Rs. <?php echo number_format((float) $stats['revenue'], 2); ?>
                    </p>
                    <p class="admin-stat-note">Value of all placed orders</p>
                </div>
            </article>
        </div>
    </section>

    <section class="row g-4 mb-4">
        <div class="col-12 col-xl-7">
            <div class="card admin-panel h-100">
                <div class="card-body">
                    <div class="admin-panel-heading">
                        <div>
                            <p class="admin-dashboard-eyebrow">LATEST ACTIVITY</p>
                            <h2>Recent Orders</h2>
                        </div>
                        <a href="orders.php" class="admin-panel-link">All orders <span aria-hidden="true">&rarr;</span></a>
                    </div>
                    <div class="table-responsive">
                        <table class="table admin-dashboard-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Order</th>
                                    <th scope="col">Customer</th>
                                    <th scope="col">Date</th>
                                    <th scope="col">Total</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <?php
                                    $orderStatus = (string) $order['status'];
                                    $statusClass = $orderStatusClasses[$orderStatus] ?? 'secondary';
                                    ?>
                                    <tr>
                                        <td><a class="admin-order-link" href="orders.php">#<?php echo (int) $order['id']; ?></a></td>
                                        <td><?php echo admin_h($order['shipping_name']); ?></td>
                                        <td><time datetime="<?php echo admin_h($order['created_at']); ?>"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></time></td>
                                        <td>Rs. <?php echo number_format((float) $order['total_amount'], 2); ?></td>
                                        <td>
                                            <span class="badge text-bg-<?php echo admin_h($statusClass); ?>">
                                                <?php echo admin_h(ucfirst($orderStatus)); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$recentOrders): ?>
                                    <tr>
                                        <td colspan="5" class="admin-empty-state">No orders yet. New orders will appear here.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="card admin-panel h-100">
                <div class="card-body">
                    <div class="admin-panel-heading">
                        <div>
                            <p class="admin-dashboard-eyebrow">INVENTORY ALERT</p>
                            <h2>Low Stock Products</h2>
                        </div>
                        <span class="badge rounded-pill text-bg-warning">
                            <?php echo number_format((int) $stats['low_stock_count']); ?>
                        </span>
                    </div>
                    <p class="admin-panel-description">Products with 5 or fewer units in stock.</p>
                    <?php if ($lowStockProducts): ?>
                        <ul class="admin-low-stock-list">
                            <?php foreach ($lowStockProducts as $product): ?>
                                <li>
                                    <a href="products.php?edit=<?php echo (int) $product['id']; ?>">
                                        <?php echo admin_h($product['name']); ?>
                                    </a>
                                    <span class="badge <?php echo (int) $product['stock'] === 0 ? 'text-bg-danger' : 'text-bg-warning'; ?>">
                                        <?php echo (int) $product['stock']; ?> left
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="admin-empty-state">All products have more than 5 units in stock.</p>
                    <?php endif; ?>
                    <?php if ((int) $stats['low_stock_count'] > count($lowStockProducts)): ?>
                        <p class="admin-panel-footnote">
                            Showing 5 of <?php echo number_format((int) $stats['low_stock_count']); ?> low-stock products.
                        </p>
                    <?php endif; ?>
                    <a href="products.php" class="admin-panel-link admin-inventory-link">Manage inventory <span aria-hidden="true">&rarr;</span></a>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3" aria-label="Admin tools">
        <div class="col-12 col-md-6">
            <a href="categories.php" class="admin-tool-link">
                <span><strong>Manage Categories</strong><small>Organize your product collections</small></span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
        <div class="col-12 col-md-6">
            <a href="payments.php" class="admin-tool-link">
                <span><strong>View Payments</strong><small>Review payment records and statuses</small></span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </section>
</div>
<?php admin_render_footer(); ?>
