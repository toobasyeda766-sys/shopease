<?php
require_once __DIR__ . '/_auth.php';

$payments = $conn->query(
    'SELECT payments.id, payments.order_id, payments.amount, payments.currency,
            payments.payment_method, payments.transaction_reference, payments.status,
            payments.created_at, orders.shipping_name, orders.shipping_email
     FROM payments
     INNER JOIN orders ON orders.id = payments.order_id
     ORDER BY payments.created_at DESC, payments.id DESC'
)->fetchAll(PDO::FETCH_ASSOC);

admin_render_header('Payments');
?>
<h1 class="mb-4">Payment Records</h1>
<section class="card shadow-sm p-4">
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    <th>Payment</th><th>Order</th><th>Customer</th><th>Amount</th>
                    <th>Method</th><th>Status</th><th>Reference</th><th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td>#<?php echo (int) $payment['id']; ?></td>
                        <td>#<?php echo (int) $payment['order_id']; ?></td>
                        <td>
                            <?php echo admin_h($payment['shipping_name']); ?><br>
                            <small><?php echo admin_h($payment['shipping_email']); ?></small>
                        </td>
                        <td><?php echo admin_h($payment['currency']); ?> <?php echo number_format((float) $payment['amount'], 2); ?></td>
                        <td><?php echo admin_h($payment['payment_method']); ?></td>
                        <td><?php echo admin_h($payment['status']); ?></td>
                        <td><?php echo admin_h($payment['transaction_reference'] ?? 'None'); ?></td>
                        <td><?php echo admin_h($payment['created_at']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$payments): ?>
                    <tr><td colspan="8" class="text-center">No payment records found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <p class="small text-muted mb-0">
            Simulated payments are academic records only; no real payment data is collected or charged.
        </p>
    </div>
</section>
<?php admin_render_footer(); ?>
