<?php

require_once __DIR__ . '/order_functions.php';
require_once __DIR__ . '/payment_functions.php';

// Retrieve customer cart items for checkout
function getCheckoutItems($pdo, $user_id)
{
    $sql = "SELECT
                ci.citem_id,
                ci.variant_id,
                ci.customisation_id,
                ci.quantity_citems,
                p.product_name,
                p.is_customisable,
                v.colour,
                v.design,
                v.stock_quantity,
                p.product_price + v.additional_price
                    AS unit_price,
                cu.custom_text,
                cu.artwork_path,
                cu.customisation_notes,
                COALESCE(cu.additional_charge, 0)
                    AS customisation_charge,
                p.product_status,
                v.status_variant,
                cat.category_status,
                cu.user_id AS customisation_owner,
                cu.variant_id AS customisation_variant
            FROM carts c
            JOIN cart_items ci
                ON c.cart_id = ci.cart_id
            JOIN product_variants v
                ON ci.variant_id = v.variant_id
            JOIN products p
                ON v.product_id = p.product_id
            JOIN categories cat
                ON p.category_id = cat.category_id
            LEFT JOIN customisations cu
                ON ci.customisation_id = cu.customisation_id
            WHERE c.user_id = :user_id
            ORDER BY v.variant_id, ci.citem_id
            FOR UPDATE";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'user_id' => $user_id
    ]);

    return $stmt->fetchAll();
}


function validateCheckoutItems($items, $user_id)
{
    if (empty($items)) {
        throw new RuntimeException('Shopping cart is empty.');
    }

    $subtotal_cents = 0;
    $required_stock = [];

    foreach ($items as $item) {

        $quantity = (int) $item['quantity_citems'];
        $variant_id = (int) $item['variant_id'];

        // Validate product availability
        if (
            $item['product_status'] !== 'active' ||
            $item['status_variant'] !== 'active' ||
            $item['category_status'] !== 'active'
        ) {
            throw new RuntimeException(
                'A product is no longer available.'
            );
        }

        // Validate quantity
        if ($quantity <= 0) {
            throw new RuntimeException('Invalid quantity.');
        }

        // Validate combined stock requirements
        $required_stock[$variant_id] =
            ($required_stock[$variant_id] ?? 0) + $quantity;

        if (
            $required_stock[$variant_id] >
            (int) $item['stock_quantity']
        ) {
            throw new RuntimeException(
                'Insufficient stock for ' .
                $item['product_name']
            );
        }

        // Validate customisation ownership
        if ($item['customisation_id'] !== null) {

            if (
                (int) $item['is_customisable'] !== 1 ||
                (int) $item['customisation_owner'] !== (int) $user_id ||
                (int) $item['customisation_variant'] !== $variant_id
            ) {
                throw new RuntimeException(
                    'Invalid product customisation.'
                );
            }
        }

        // Calculate prices in cents
        $unit_price = (int) round(
            $item['unit_price'] * 100
        );

        $customisation_charge = (int) round(
            $item['customisation_charge'] * 100
        );

        if ($unit_price < 0 || $customisation_charge < 0) {
            throw new RuntimeException('Invalid product price.');
        }

        $subtotal_cents +=
            ($unit_price + $customisation_charge) * $quantity;
    }

    return $subtotal_cents / 100;
}


function processCheckout(
    $pdo,
    $user_id,
    $recipient_name,
    $recipient_contact,
    $recipient_address
) {
    // Temporary delivery fee policy
    $delivery_fee = 0.00;
    $payment_method = 'dummy';

    if (
        trim($recipient_name) === '' ||
        trim($recipient_contact) === '' ||
        trim($recipient_address) === ''
    ) {
        throw new InvalidArgumentException(
            'Delivery information is required.'
        );
    }

    $pdo->beginTransaction();

    try {

        // 1. Lock the customer's cart
        $stmt = $pdo->prepare(
            "SELECT cart_id FROM carts
             WHERE user_id = :user_id
             FOR UPDATE"
        );

        $stmt->execute(['user_id' => $user_id]);
        $cart_id = $stmt->fetchColumn();

        if ($cart_id === false) {
            throw new RuntimeException('Cart not found.');
        }

        // 2. Retrieve and validate cart items
        $items = getCheckoutItems($pdo, $user_id);

        $subtotal = validateCheckoutItems(
            $items,
            $user_id
        );

        // 3. Calculate total amount
        $total_amount = round(
            $subtotal + $delivery_fee,
            2
        );

        // 4. Create order
        $order_id = createOrder(
            $pdo,
            $user_id,
            $recipient_name,
            $recipient_contact,
            $recipient_address,
            $subtotal,
            $delivery_fee
        );

        // 5. Create order items
        foreach ($items as $item) {

            $quantity = (int) $item['quantity_citems'];
            $variant_id = (int) $item['variant_id'];

            $variant = $item['colour'] . ' / ' .
                       $item['design'];

            $customisation = null;

            if ($item['customisation_id'] !== null) {
                $customisation = json_encode([
                    'text' => $item['custom_text'],
                    'artwork' => $item['artwork_path'],
                    'notes' => $item['customisation_notes']
                ], JSON_THROW_ON_ERROR);
            }

            createOrderItem(
                $pdo,
                $order_id,
                $variant_id,
                $item['product_name'],
                $variant,
                $item['unit_price'],
                $quantity,
                $item['customisation_id'],
                $customisation,
                $item['customisation_charge']
            );

            // 6. Deduct stock
            if (!deductStock(
                $pdo,
                $variant_id,
                $quantity
            )) {
                throw new RuntimeException(
                    'Insufficient stock.'
                );
            }
        }

        // 7. Record successful dummy payment
        $payment_id = recordPayment(
            $pdo,
            $order_id,
            $payment_method,
            $total_amount,
            'successful'
        );

        // 8. Confirm order
        $stmt = $pdo->prepare(
            "UPDATE orders
             SET order_status = 'confirmed'
             WHERE order_id = :order_id"
        );

        $stmt->execute([
            'order_id' => $order_id
        ]);

        // 9. Clear purchased cart items
        $stmt = $pdo->prepare(
            "DELETE FROM cart_items
             WHERE cart_id = :cart_id"
        );

        $stmt->execute([
            'cart_id' => $cart_id
        ]);
        
        // 10. Save all changes
        $pdo->commit();

        return [
            'success' => true,
            'order_id' => $order_id,
            'payment_id' => $payment_id,
            'total_amount' => $total_amount
        ];

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}
