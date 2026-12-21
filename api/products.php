<?php
/**
 * Tutu Marketplace — Live Product Catalog JSON Endpoint (AJAX / Fetch)
 * Connects Member 2's front-end directly to Member 1 & 5's MySQL schema.sql.
 *
 * Supported GET parameters:
 *   - id           (int)    Single product lookup
 *   - q            (string) Keyword search (name, description, category, SKU)
 *   - category     (string) Category name filter (or "all")
 *   - min_price    (float)  Minimum price in RM
 *   - max_price    (float)  Maximum price in RM
 *   - in_stock     (1/true) Only products with stock_quantity > 0
 *   - customisable (1/true) Only customisable products
 *   - sort         (string) bestsellers | price-asc | price-desc | name-asc | stock-desc
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$dbConfigPath = __DIR__ . '/../config/database.php';

if (!file_exists($dbConfigPath)) {
    http_response_code(503);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Database configuration not found. Copy config/database.example.php to config/database.php.'
    ]);
    exit;
}

require_once $dbConfigPath;

try {
    $conditions = [
        "p.product_status = 'active'",
        "c.category_status = 'active'"
    ];
    $params = [];

    // Single product lookup (?id=1)
    if (isset($_GET['id']) && $_GET['id'] !== '') {
        $productId = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if ($productId === false || $productId <= 0) {
            http_response_code(400);
            echo json_encode([
                'status'  => 'error',
                'message' => 'Invalid product ID.'
            ]);
            exit;
        }
        $conditions[] = 'p.product_id = :product_id';
        $params['product_id'] = $productId;
    }

    // Keyword search (?q=...)
    $query = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
    if ($query !== '') {
        $like = '%' . mb_substr($query, 0, 100) . '%';
        $conditions[] = '(p.product_name LIKE :q_name OR p.product_desc LIKE :q_desc OR c.category_name LIKE :q_cat OR EXISTS (
            SELECT 1 FROM product_variants pv_s
            WHERE pv_s.product_id = p.product_id
              AND pv_s.status_variant = \'active\'
              AND pv_s.sku LIKE :q_sku
        ))';
        $params['q_name'] = $like;
        $params['q_desc'] = $like;
        $params['q_cat']  = $like;
        $params['q_sku']  = $like;
    }

    // Category filter (?category=...)
    $category = isset($_GET['category']) ? trim((string) $_GET['category']) : '';
    if ($category !== '' && strtolower($category) !== 'all') {
        $conditions[] = 'c.category_name = :category_name';
        $params['category_name'] = $category;
    }

    // Price range filter (?min_price=...&max_price=...)
    if (isset($_GET['min_price']) && $_GET['min_price'] !== '') {
        $minPrice = filter_var($_GET['min_price'], FILTER_VALIDATE_FLOAT);
        if ($minPrice === false || $minPrice < 0) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid minimum price.']);
            exit;
        }
        $conditions[] = 'p.product_price >= :min_price';
        $params['min_price'] = $minPrice;
    }

    if (isset($_GET['max_price']) && $_GET['max_price'] !== '') {
        $maxPrice = filter_var($_GET['max_price'], FILTER_VALIDATE_FLOAT);
        if ($maxPrice === false || $maxPrice < 0 || $maxPrice > 99999.99) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid maximum price.']);
            exit;
        }
        $conditions[] = 'p.product_price <= :max_price';
        $params['max_price'] = $maxPrice;
    }

    // Customisable toggle (?customisable=true)
    if (isset($_GET['customisable']) && in_array(strtolower((string) $_GET['customisable']), ['1', 'true'], true)) {
        $conditions[] = 'p.is_customisable = 1';
    }

    // In-stock filter via HAVING
    $having = '';
    if (isset($_GET['in_stock']) && in_array(strtolower((string) $_GET['in_stock']), ['1', 'true'], true)) {
        $having = 'HAVING total_stock > 0';
    }

    // Whitelisted ORDER BY (prevents SQL injection)
    $sort = isset($_GET['sort']) ? (string) $_GET['sort'] : 'bestsellers';
    $orderMap = [
        'bestsellers' => 'sales_count DESC, p.product_id ASC',
        'price-asc'   => 'p.product_price ASC, p.product_id ASC',
        'price-desc'  => 'p.product_price DESC, p.product_id ASC',
        'name-asc'    => 'p.product_name ASC',
        'stock-desc'  => 'total_stock DESC, p.product_id ASC',
        'rating-desc' => 'sales_count DESC, p.product_id ASC'
    ];
    $orderBy = $orderMap[$sort] ?? $orderMap['bestsellers'];

    $whereSql = implode(' AND ', $conditions);

    // Main Product Query with aggregated variant stock & real confirmed order sales
    $sql = "
        SELECT
            p.product_id,
            p.category_id,
            c.category_name,
            p.product_name,
            p.product_desc,
            p.product_price,
            p.product_image,
            p.is_customisable,
            p.product_status,
            COALESCE(SUM(CASE WHEN v.status_variant = 'active' THEN v.stock_quantity ELSE 0 END), 0) AS total_stock,
            MIN(CASE WHEN v.status_variant = 'active' THEN v.sku ELSE NULL END) AS primary_sku,
            MIN(CASE WHEN v.status_variant = 'active' THEN v.variant_id ELSE NULL END) AS default_variant_id,
            COALESCE(sales.units_sold, 0) AS sales_count
        FROM products p
        INNER JOIN categories c
            ON p.category_id = c.category_id
        LEFT JOIN product_variants v
            ON p.product_id = v.product_id
        LEFT JOIN (
            SELECT
                pv.product_id,
                SUM(oi.quantity) AS units_sold
            FROM order_items oi
            INNER JOIN orders o
                ON oi.order_id = o.order_id
            INNER JOIN product_variants pv
                ON oi.variant_id = pv.variant_id
            WHERE o.order_status IN ('confirmed', 'processing', 'shipped', 'delivered')
            GROUP BY pv.product_id
        ) AS sales
            ON p.product_id = sales.product_id
        WHERE {$whereSql}
        GROUP BY
            p.product_id,
            p.category_id,
            c.category_name,
            p.product_name,
            p.product_desc,
            p.product_price,
            p.product_image,
            p.is_customisable,
            p.product_status,
            sales.units_sold
        {$having}
        ORDER BY {$orderBy}
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch active variants for all returned products in one query (no N+1)
    $variantsByProduct = [];
    if (!empty($rows)) {
        $productIds = array_map(static fn($r) => (int) $r['product_id'], $rows);
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));

        $vSql = "
            SELECT
                variant_id,
                product_id,
                sku,
                colour,
                design,
                additional_price,
                stock_quantity
            FROM product_variants
            WHERE status_variant = 'active'
              AND product_id IN ({$placeholders})
            ORDER BY variant_id ASC
        ";
        $vStmt = $pdo->prepare($vSql);
        $vStmt->execute($productIds);

        foreach ($vStmt->fetchAll(PDO::FETCH_ASSOC) as $v) {
            $pid = (int) $v['product_id'];
            $variantsByProduct[$pid][] = [
                'variant_id'       => (int) $v['variant_id'],
                'sku'              => (string) $v['sku'],
                'colour'           => (string) ($v['colour'] ?? ''),
                'design'           => (string) ($v['design'] ?? ''),
                'additional_price' => (float) $v['additional_price'],
                'stock_quantity'   => (int) $v['stock_quantity']
            ];
        }
    }

    $products = [];
    foreach ($rows as $row) {
        $pid = (int) $row['product_id'];
        $stock = (int) $row['total_stock'];
        $products[] = [
            'id'                 => $pid,
            'category_id'        => (int) $row['category_id'],
            'category'           => (string) $row['category_name'],
            'sku'                => (string) ($row['primary_sku'] ?? ('TUTU-' . str_pad((string) $pid, 3, '0', STR_PAD_LEFT))),
            'default_variant_id' => $row['default_variant_id'] !== null ? (int) $row['default_variant_id'] : null,
            'name'               => (string) $row['product_name'],
            'description'        => (string) ($row['product_desc'] ?? ''),
            'price'              => (float) $row['product_price'],
            'stock'              => $stock,
            'image'              => (string) ($row['product_image'] ?? ''),
            'customisable'       => (bool) ((int) $row['is_customisable'] === 1),
            'is_available'       => $row['product_status'] === 'active' && $stock > 0,
            'sales_count'        => (int) $row['sales_count'],
            'variants'           => $variantsByProduct[$pid] ?? []
        ];
    }

    echo json_encode([
        'status'   => 'success',
        'source'   => 'mysql',
        'count'    => count($products),
        'products' => $products
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    error_log('[api/products.php] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Unable to load products right now. Please try again later.'
    ]);
}
