
<?php

require_once __DIR__ . '/../config/database.php';

// Retrieve available stock
function getStockQuantity($pdo, $variant_id)
{
    $sql = "SELECT stock_quantity
            FROM product_variants
            WHERE variant_id = :variant_id
              AND status_variant = 'active'";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'variant_id' => $variant_id
    ]);

    $stock = $stmt->fetchColumn();

    return $stock === false ? 0 : (int) $stock;
}

// Check whether sufficient stock is available
function checkStockAvailability($pdo, $variant_id, $quantity)
{
    if (!is_int($quantity) || $quantity <= 0) {
        return false;
    }

    return getStockQuantity($pdo, $variant_id) >= $quantity;
}

// Deduct stock during checkout
function deductStock($pdo, $variant_id, $quantity)
{
    if (!is_int($quantity) || $quantity <= 0) {
        return false;
    }

    $sql = "UPDATE product_variants
            SET stock_quantity = stock_quantity - :quantity
            WHERE variant_id = :variant_id
              AND stock_quantity >= :required_quantity
              AND status_variant = 'active'";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'quantity' => $quantity,
        'variant_id' => $variant_id,
        'required_quantity' => $quantity
    ]);

    return $stmt->rowCount() === 1;
}
