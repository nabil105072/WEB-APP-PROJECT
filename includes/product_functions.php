<?php

require_once __DIR__ . '/../config/database.php';

//Retrieve all active products
function getAllProducts($pdo)
{
    $sql = "SELECT p.*, c.category_name
            FROM products p
            JOIN categories c
                ON p.category_id = c.category_id
            WHERE p.product_status = 'active'
              AND c.category_status = 'active'
            ORDER BY p.product_id";

    $stmt = $pdo->query($sql);
    
    return $stmt->fetchAll();
}

//Retrieve a specific products ony
function getProductById($pdo, $product_id)
{
    $sql = "SELECT p.*, c.category_name
            FROM products p
            JOIN categories c
                ON p.category_id = c.category_id
            WHERE p.product_id = :product_id
              AND p.product_status = 'active'
              AND c.category_status = 'active'";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'product_id' => $product_id
    ]);

    return $stmt->fetch();
}

// Retrieve variants of a specific product
function getProductVariants($pdo, $product_id)
{
    $sql = "SELECT v.*,
                   p.product_price + v.additional_price AS selling_price
            FROM product_variants v
            JOIN products p
                ON v.product_id = p.product_id
            JOIN categories c
                ON p.category_id = c.category_id
            WHERE v.product_id = :product_id
              AND v.status_variant = 'active'
              AND p.product_status = 'active'
              AND c.category_status = 'active'
            ORDER BY v.variant_id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'product_id' => $product_id
    ]);

    return $stmt->fetchAll();
}