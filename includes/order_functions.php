<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/inventory_functions.php';

function generateOrderNumber()
{
    return 'TUTU-' . date('Ymd') . '-' .
            strtoupper(bin2hex(random_bytes(6)));
}

// Retrieve all orders belonging to a customer
function getUserOrders($pdo, $user_id)
{
    $sql = "SELECT *
            FROM orders
            WHERE user_id = :user_id
            ORDER BY order_createdat DESC";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'user_id' => $user_id
    ]);

    return $stmt->fetchAll();
}

// Retrieve a specific customer order
function getOrderById($pdo, $order_id, $user_id)
{
    $sql = "SELECT *
            FROM orders
            WHERE order_id = :order_id   //mostimportantsecurity
            AND user_id = :user_id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'order_id' => $order_id,
        'user_id' => $user_id
    ]);

    return $stmt->fetch();
}

// Retrieve items belonging to a customer order
function getOrderItems($pdo, $order_id, $user_id)
{
    $sql = "SELECT oi.*
            FROM order_items oi
            JOIN orders o
                ON oi.order_id = o.order_id
            WHERE oi.order_id = :order_id
              AND o.user_id = :user_id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'order_id' => $order_id,
        'user_id' => $user_id
    ]);

    return $stmt->fetchAll();
}


function createOrder(
    $pdo,
    $user_id,
    $recipient_name,
    $recipient_contact,
    $recipient_address,
    $subtotal,
    $delivery_fee
) {
    $order_num = generateOrderNumber();
    $total_amount = round($subtotal + $delivery_fee, 2);

    $sql = "INSERT INTO orders (
                user_id,
                order_num,
                recipient_name,
                recipient_contact,
                recipient_address,
                subtotal,
                delivery_fee,
                total_amount,
                order_status
            ) VALUES (
                :user_id,
                :order_num,
                :recipient_name,
                :recipient_contact,
                :recipient_address,
                :subtotal,
                :delivery_fee,
                :total_amount,
                'pending'
            )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'user_id' => $user_id,
        'order_num' => $order_num,
        'recipient_name' => $recipient_name,
        'recipient_contact' => $recipient_contact,
        'recipient_address' => $recipient_address,
        'subtotal' => $subtotal,
        'delivery_fee' => $delivery_fee,
        'total_amount' => $total_amount
    ]);

    return (int) $pdo->lastInsertId();
}


function createOrderItem(
    $pdo,
    $order_id,
    $variant_id,
    $product_name,
    $variant,
    $unit_price,
    $quantity,
    $customisation_id = null,
    $customisation = null,
    $customisation_charge = 0.00
) {
    if (!is_int($quantity) || $quantity <= 0) {
        throw new InvalidArgumentException('Invalid quantity.');
    }

    if ($unit_price < 0 || $customisation_charge < 0) {
        throw new InvalidArgumentException('Invalid price.');
    }

    $subtotal = round(
        ($unit_price + $customisation_charge) * $quantity,
        2
    );

    $sql = "INSERT INTO order_items (
                order_id,
                customisation_id,
                variant_id,
                product_name,
                variant,
                customisation,
                unit_price,
                customisation_charge,
                quantity,
                subtotal
            ) VALUES (
                :order_id,
                :customisation_id,
                :variant_id,
                :product_name,
                :variant,
                :customisation,
                :unit_price,
                :customisation_charge,
                :quantity,
                :subtotal
            )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'order_id' => $order_id,
        'customisation_id' => $customisation_id,
        'variant_id' => $variant_id,
        'product_name' => $product_name,
        'variant' => $variant,
        'customisation' => $customisation,
        'unit_price' => $unit_price,
        'customisation_charge' => $customisation_charge,
        'quantity' => $quantity,
        'subtotal' => $subtotal
    ]);

    return (int) $pdo->lastInsertId();
}

