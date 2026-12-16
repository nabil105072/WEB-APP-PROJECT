
<?php

require_once __DIR__ . '/../config/database.php';

// Generate a payment reference
function generatePaymentReference()
{
    return 'PAY-' . date('Ymd') . '-' .
           strtoupper(bin2hex(random_bytes(6)));
}

// Record a dummy payment
function recordPayment(
    $pdo,
    $order_id,
    $payment_method,
    $payment_amount,
    $payment_status = 'pending'
) {
    $allowed_statuses = [
        'pending',
        'successful',
        'failed'
    ];

    if (!in_array($payment_status, $allowed_statuses, true)) {
        throw new InvalidArgumentException('Invalid payment status.');
    }

    if (!is_numeric($payment_amount) || $payment_amount < 0) {
        throw new InvalidArgumentException('Invalid payment amount.');
    }

    $payment_reference = generatePaymentReference();

    $payment_paid_at = $payment_status === 'successful'
        ? date('Y-m-d H:i:s')
        : null;

    $sql = "INSERT INTO payments (
                order_id,
                payment_reference,
                payment_method,
                payment_amount,
                payment_status,
                payment_paid_at
            ) VALUES (
                :order_id,
                :payment_reference,
                :payment_method,
                :payment_amount,
                :payment_status,
                :payment_paid_at
            )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'order_id' => $order_id,
        'payment_reference' => $payment_reference,
        'payment_method' => $payment_method,
        'payment_amount' => $payment_amount,
        'payment_status' => $payment_status,
        'payment_paid_at' => $payment_paid_at
    ]);

    return (int) $pdo->lastInsertId();
}
