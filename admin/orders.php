<?php

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/admin_functions.php';
requireAdmin($pdo);

$pageTitle = 'Orders';
$activePage = 'orders';
$error = '';
$orderStatuses = [
    'pending_payment',
    'confirmed',
    'processing',
    'completed',
    'cancelled',
    'failed'
];
$allowedTransitions = [
    'pending_payment' => ['confirmed', 'cancelled', 'failed'],
    'confirmed' => ['processing'],
    'processing' => ['completed'],
    'completed' => [],
    'cancelled' => [],
    'failed' => []
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdminPost();

    $orderId = filter_var($_POST['order_id'] ?? '', FILTER_VALIDATE_INT);
    $newStatus = adminPostString('order_status');

    if ($orderId === false || $orderId <= 0) {
        $error = 'Choose a valid order.';
    } elseif (!in_array($newStatus, $orderStatuses, true)) {
        $error = 'Choose a valid order status.';
    } else {
        try {
            $pdo->beginTransaction();
            $orderStmt = $pdo->prepare(
                'SELECT order_status
                 FROM orders
                 WHERE order_id = :order_id
                 FOR UPDATE'
            );
            $orderStmt->execute(['order_id' => $orderId]);
            $oldStatus = $orderStmt->fetchColumn();

            if ($oldStatus === false) {
                $pdo->rollBack();
                $error = 'That order could not be found.';
            } elseif (!in_array($newStatus, $allowedTransitions[$oldStatus] ?? [], true)) {
                $pdo->rollBack();
                $error = 'That order-status change is not allowed.';
            } else {
                if (in_array($newStatus, ['confirmed', 'failed'], true)) {
                    $paymentStmt = $pdo->prepare(
                        'SELECT payment_status
                         FROM payments
                         WHERE order_id = :order_id
                         ORDER BY payments_createdat DESC, payment_id DESC
                         LIMIT 1'
                    );
                    $paymentStmt->execute(['order_id' => $orderId]);
                    $paymentStatus = $paymentStmt->fetchColumn();
                    $requiredPaymentStatus = $newStatus === 'confirmed'
                        ? 'successful'
                        : 'failed';

                    if ($paymentStatus !== $requiredPaymentStatus) {
                        $pdo->rollBack();
                        $error = $newStatus === 'confirmed'
                            ? 'Only an order with a successful payment can be confirmed.'
                            : 'Only an order with a failed payment can be marked failed.';
                    }
                }

                if ($error === '') {
                    $updateStmt = $pdo->prepare(
                        'UPDATE orders
                         SET order_status = :order_status
                         WHERE order_id = :order_id'
                    );
                    $updateStmt->execute([
                        'order_status' => $newStatus,
                        'order_id' => $orderId
                    ]);
                    recordAdminAudit(
                        $pdo,
                        'order_status_updated',
                        'order',
                        (int) $orderId,
                        ['order_status' => $oldStatus],
                        ['order_status' => $newStatus]
                    );
                    $pdo->commit();
                    header('Location: orders.php?saved=1');
                    exit;
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $error = 'Order status could not be updated.';
        }
    }
}

$search = isset($_GET['q']) && is_string($_GET['q'])
    ? mb_substr(trim($_GET['q']), 0, 100)
    : '';
$status = $_GET['status'] ?? 'all';
if (
    !is_string($status) ||
    ($status !== 'all' && !in_array($status, $orderStatuses, true))
) {
    $status = 'all';
}
$pageValue = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = max(1, (int) ($pageValue ?: 1));
$pageSize = 10;
$conditions = [
    '(o.order_num LIKE :order_search OR u.user_name LIKE :name_search OR u.user_email LIKE :email_search)'
];
$params = [
    'order_search' => '%' . $search . '%',
    'name_search' => '%' . $search . '%',
    'email_search' => '%' . $search . '%'
];
if ($status !== 'all') {
    $conditions[] = 'o.order_status = :status';
    $params['status'] = $status;
}
$whereSql = implode(' AND ', $conditions);

$countStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM orders o
     INNER JOIN users u ON u.user_id = o.user_id
     WHERE {$whereSql}"
);
$countStmt->execute($params);
$totalOrders = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalOrders / $pageSize));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $pageSize;

$ordersStmt = $pdo->prepare(
    "SELECT o.order_id, o.order_num, o.order_status,
            o.total_amount, o.order_createdat,
            u.user_name, u.user_email,
            (SELECT GROUP_CONCAT(
                CONCAT(pay.payment_method, ': ', pay.payment_status)
                ORDER BY pay.payments_createdat DESC
                SEPARATOR ', '
            )
             FROM payments pay
             WHERE pay.order_id = o.order_id) AS payment_summary
     FROM orders o
     INNER JOIN users u ON u.user_id = o.user_id
     WHERE {$whereSql}
     ORDER BY o.order_createdat DESC, o.order_id DESC
     LIMIT :limit OFFSET :offset"
);
foreach ($params as $key => $value) {
    $ordersStmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
}
$ordersStmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
$ordersStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$ordersStmt->execute();
$orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

$detailId = filter_input(INPUT_GET, 'view', FILTER_VALIDATE_INT);
$orderDetail = null;
$orderItems = [];
$payments = [];
if ($detailId) {
    $detailStmt = $pdo->prepare(
        'SELECT o.*, u.user_name, u.user_email
         FROM orders o
         INNER JOIN users u ON u.user_id = o.user_id
         WHERE o.order_id = :order_id'
    );
    $detailStmt->execute(['order_id' => $detailId]);
    $orderDetail = $detailStmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($orderDetail) {
        $itemsStmt = $pdo->prepare(
            'SELECT product_name, variant, customisation,
                    unit_price, customisation_charge, quantity, subtotal
             FROM order_items
             WHERE order_id = :order_id
             ORDER BY order_item_id'
        );
        $itemsStmt->execute(['order_id' => $detailId]);
        $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

        $paymentsStmt = $pdo->prepare(
            'SELECT payment_reference, payment_method, payment_amount,
                    payment_status, payment_paid_at, payments_createdat
             FROM payments
             WHERE order_id = :order_id
             ORDER BY payments_createdat DESC, payment_id DESC'
        );
        $paymentsStmt->execute(['order_id' => $detailId]);
        $payments = $paymentsStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$pageQuery = ['q' => $search, 'status' => $status];
require __DIR__ . '/_header.php';
?>
<div class="admin-page-heading">
    <div>
        <p class="admin-eyebrow">Transactions</p>
        <h1>Orders</h1>
        <p>Review order details and apply only valid status transitions. Orders and their transaction history are retained.</p>
    </div>
</div>

<?php if (isset($_GET['saved'])): ?>
    <p class="admin-notice" role="status">Order status updated and recorded in the audit log.</p>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <p class="admin-notice admin-notice-error" role="alert"><?= adminEscape($error) ?></p>
<?php endif; ?>

<?php if ($orderDetail): ?>
    <section class="admin-panel admin-table-panel order-detail">
        <div class="table-heading">
            <h2>Order <?= adminEscape($orderDetail['order_num']) ?></h2>
            <a href="orders.php">Close details</a>
        </div>
        <dl class="order-facts">
            <div><dt>Member</dt><dd><?= adminEscape($orderDetail['user_name']) ?> (<?= adminEscape($orderDetail['user_email']) ?>)</dd></div>
            <div><dt>Status</dt><dd><?= adminEscape($orderDetail['order_status']) ?></dd></div>
            <div><dt>Placed</dt><dd><?= adminEscape($orderDetail['order_createdat']) ?></dd></div>
            <div><dt>Delivery recipient</dt><dd><?= adminEscape($orderDetail['recipient_name']) ?></dd></div>
            <div><dt>Contact</dt><dd><?= adminEscape($orderDetail['recipient_contact']) ?></dd></div>
            <div><dt>Address</dt><dd><?= nl2br(adminEscape($orderDetail['recipient_address'])) ?></dd></div>
            <div><dt>Subtotal</dt><dd>RM <?= number_format((float) $orderDetail['subtotal'], 2) ?></dd></div>
            <div><dt>Delivery fee</dt><dd>RM <?= number_format((float) $orderDetail['delivery_fee'], 2) ?></dd></div>
            <div><dt>Total</dt><dd>RM <?= number_format((float) $orderDetail['total_amount'], 2) ?></dd></div>
        </dl>

        <h3>Items</h3>
        <div class="table-scroll">
            <table class="admin-table">
                <thead><tr><th>Product</th><th>Variant</th><th>Quantity</th><th>Unit price</th><th>Subtotal</th></tr></thead>
                <tbody>
                    <?php foreach ($orderItems as $item): ?>
                        <tr>
                            <td><?= adminEscape($item['product_name']) ?></td>
                            <td><?= adminEscape($item['variant'] ?? '') ?></td>
                            <td><?= (int) $item['quantity'] ?></td>
                            <td>RM <?= number_format((float) $item['unit_price'], 2) ?></td>
                            <td>RM <?= number_format((float) $item['subtotal'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h3>Payments</h3>
        <div class="table-scroll">
            <table class="admin-table">
                <thead><tr><th>Reference</th><th>Method</th><th>Amount</th><th>Status</th><th>Paid at</th></tr></thead>
                <tbody>
                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td><?= adminEscape($payment['payment_reference']) ?></td>
                            <td><?= adminEscape($payment['payment_method']) ?></td>
                            <td>RM <?= number_format((float) $payment['payment_amount'], 2) ?></td>
                            <td><?= adminEscape($payment['payment_status']) ?></td>
                            <td><?= adminEscape($payment['payment_paid_at'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$payments): ?>
                        <tr><td colspan="5">No payment record.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php elseif (isset($_GET['view'])): ?>
    <p class="admin-notice admin-notice-error" role="alert">That order could not be found.</p>
<?php endif; ?>

<section class="admin-panel admin-table-panel">
    <form method="get" class="member-filters">
        <label>
            Search order or member
            <input name="q" maxlength="100" value="<?= adminEscape($search) ?>">
        </label>
        <label>
            Order status
            <select name="status">
                <option value="all"<?= $status === 'all' ? ' selected' : '' ?>>All statuses</option>
                <?php foreach ($orderStatuses as $orderStatus): ?>
                    <option value="<?= adminEscape($orderStatus) ?>"<?= $status === $orderStatus ? ' selected' : '' ?>>
                        <?= adminEscape(str_replace('_', ' ', ucfirst($orderStatus))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="admin-button">Filter orders</button>
    </form>

    <p class="table-result-count"><?= number_format($totalOrders) ?> order(s)</p>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr><th>Order</th><th>Member</th><th>Placed</th><th>Total</th><th>Payment</th><th>Status</th><th>Update status</th></tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><a href="orders.php?view=<?= (int) $order['order_id'] ?>"><?= adminEscape($order['order_num']) ?></a></td>
                        <td><?= adminEscape($order['user_name']) ?><br><small><?= adminEscape($order['user_email']) ?></small></td>
                        <td><?= adminEscape($order['order_createdat']) ?></td>
                        <td>RM <?= number_format((float) $order['total_amount'], 2) ?></td>
                        <td><?= adminEscape($order['payment_summary'] ?? 'No payment') ?></td>
                        <td><span class="status-badge"><?= adminEscape($order['order_status']) ?></span></td>
                        <td>
                            <?php $nextStatuses = $allowedTransitions[$order['order_status']] ?? []; ?>
                            <?php if ($nextStatuses): ?>
                                <form method="post" class="inline-action-form">
                                    <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                                    <select name="order_status" aria-label="Next status for <?= adminEscape($order['order_num']) ?>">
                                        <?php foreach ($nextStatuses as $nextStatus): ?>
                                            <option value="<?= adminEscape($nextStatus) ?>"><?= adminEscape(str_replace('_', ' ', ucfirst($nextStatus))) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="admin-secondary-button">Update</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted">Final status</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$orders): ?>
                    <tr><td colspan="7">No orders match these filters.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Order result pages">
            <?php if ($currentPage > 1): ?>
                <a href="?<?= http_build_query($pageQuery + ['page' => $currentPage - 1]) ?>">Previous</a>
            <?php endif; ?>
            <span>Page <?= $currentPage ?> of <?= $totalPages ?></span>
            <?php if ($currentPage < $totalPages): ?>
                <a href="?<?= http_build_query($pageQuery + ['page' => $currentPage + 1]) ?>">Next</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
