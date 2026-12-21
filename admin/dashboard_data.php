<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_auth.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function sendDashboardError(int $statusCode, string $message): void
{
    http_response_code($statusCode);
    echo json_encode([
        'status' => 'error',
        'message' => $message
    ]);
    exit;
}

function isValidDashboardDate($value): bool
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    return $date instanceof DateTimeImmutable
        && $date->format('Y-m-d') === $value;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    sendDashboardError(405, 'This endpoint only accepts GET requests.');
}

requireAdmin($pdo, true);

$from = $_GET['from'] ?? date('Y-m-d', strtotime('-29 days'));
$to = $_GET['to'] ?? date('Y-m-d');
$categoryValue = $_GET['category_id'] ?? 'all';

if (!isValidDashboardDate($from) || !isValidDashboardDate($to)) {
    sendDashboardError(400, 'Enter valid start and end dates.');
}

if ($from > $to) {
    sendDashboardError(400, 'The start date must be on or before the end date.');
}

if (
    !is_string($categoryValue) ||
    ($categoryValue !== 'all' &&
        filter_var($categoryValue, FILTER_VALIDATE_INT) === false)
) {
    sendDashboardError(400, 'Choose a valid product category.');
}

$dateConditions = [
    'o.order_createdat >= :from_date',
    'o.order_createdat < :to_date'
];
$paymentCondition = "EXISTS (
    SELECT 1
    FROM payments pay
    WHERE pay.order_id = o.order_id
      AND pay.payment_status = 'successful'
)";
$dateParams = [
    'from_date' => $from . ' 00:00:00',
    'to_date' => (new DateTimeImmutable($to))
        ->modify('+1 day')
        ->format('Y-m-d') . ' 00:00:00'
];

$categoryId = $categoryValue === 'all' ? null : (int) $categoryValue;
$salesConditions = array_merge($dateConditions, [$paymentCondition]);
$salesParams = $dateParams;

if ($categoryId !== null) {
    $salesConditions[] = 'p.category_id = :category_id';
    $salesParams['category_id'] = $categoryId;
}

$salesWhereSql = implode(' AND ', $salesConditions);
$categoryWhereSql = implode(
    ' AND ',
    array_merge($dateConditions, [$paymentCondition])
);

try {
    $categories = $pdo->query(
        'SELECT category_id, category_name
         FROM categories
         ORDER BY category_name'
    )->fetchAll(PDO::FETCH_ASSOC);
    $categoryIds = array_map(
        static function (array $category): int {
            return (int) $category['category_id'];
        },
        $categories
    );

    if ($categoryId !== null && !in_array($categoryId, $categoryIds, true)) {
        sendDashboardError(400, 'Choose an existing product category.');
    }

    $summaryStmt = $pdo->prepare(
        "SELECT COUNT(DISTINCT o.order_id) AS transactions,
                COALESCE(SUM(oi.subtotal), 0) AS total_sales
         FROM orders o
         INNER JOIN order_items oi ON oi.order_id = o.order_id
         INNER JOIN product_variants v ON v.variant_id = oi.variant_id
         INNER JOIN products p ON p.product_id = v.product_id
         WHERE {$salesWhereSql}"
    );
    $summaryStmt->execute($salesParams);
    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

    $memberCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE user_role = 'customer'"
    )->fetchColumn();

    $productCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM products WHERE product_status = 'active'"
    )->fetchColumn();

    $lowStockCount = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM (
             SELECT p.product_id
             FROM products p
             LEFT JOIN product_variants v
                 ON v.product_id = p.product_id
                AND v.status_variant = 'active'
             WHERE p.product_status = 'active'
             GROUP BY p.product_id
             HAVING COALESCE(SUM(v.stock_quantity), 0) <= 5
         ) AS low_stock_products"
    )->fetchColumn();

    $salesByDateStmt = $pdo->prepare(
        "SELECT DATE(o.order_createdat) AS sales_date,
                SUM(oi.subtotal) AS sales
         FROM orders o
         INNER JOIN order_items oi ON oi.order_id = o.order_id
         INNER JOIN product_variants v ON v.variant_id = oi.variant_id
         INNER JOIN products p ON p.product_id = v.product_id
         WHERE {$salesWhereSql}
         GROUP BY DATE(o.order_createdat)
         ORDER BY sales_date"
    );
    $salesByDateStmt->execute($salesParams);
    $salesOverTime = $salesByDateStmt->fetchAll(PDO::FETCH_ASSOC);

    $salesByCategoryStmt = $pdo->prepare(
        "SELECT c.category_name,
                SUM(oi.subtotal) AS sales
         FROM orders o
         INNER JOIN order_items oi ON oi.order_id = o.order_id
         INNER JOIN product_variants v ON v.variant_id = oi.variant_id
         INNER JOIN products p ON p.product_id = v.product_id
         INNER JOIN categories c ON c.category_id = p.category_id
         WHERE {$categoryWhereSql}
         GROUP BY c.category_id, c.category_name
         ORDER BY sales DESC, c.category_name"
    );
    $salesByCategoryStmt->execute($dateParams);
    $salesByCategory = $salesByCategoryStmt->fetchAll(PDO::FETCH_ASSOC);

    $topProductsStmt = $pdo->prepare(
        "SELECT oi.product_name,
                SUM(oi.subtotal) AS sales
         FROM orders o
         INNER JOIN order_items oi ON oi.order_id = o.order_id
         INNER JOIN product_variants v ON v.variant_id = oi.variant_id
         INNER JOIN products p ON p.product_id = v.product_id
         WHERE {$salesWhereSql}
         GROUP BY oi.product_name
         ORDER BY sales DESC, oi.product_name
         LIMIT 5"
    );
    $topProductsStmt->execute($salesParams);
    $topProducts = $topProductsStmt->fetchAll(PDO::FETCH_ASSOC);

    $toChartRows = static function (array $rows, string $labelKey): array {
        $chartRows = [];

        foreach ($rows as $row) {
            $chartRows[] = [
                'label' => (string) $row[$labelKey],
                'sales' => (float) $row['sales']
            ];
        }

        return $chartRows;
    };

    echo json_encode([
        'status' => 'success',
        'summary' => [
            'total_sales' => (float) $summary['total_sales'],
            'transactions' => (int) $summary['transactions'],
            'members' => $memberCount,
            'products' => $productCount,
            'low_stock_products' => $lowStockCount
        ],
        'categories' => array_map(
            static function (array $category): array {
                return [
                    'id' => (int) $category['category_id'],
                    'name' => (string) $category['category_name']
                ];
            },
            $categories
        ),
        'charts' => [
            'sales_over_time' => $toChartRows($salesOverTime, 'sales_date'),
            'sales_by_category' => $toChartRows($salesByCategory, 'category_name'),
            'top_products' => $toChartRows($topProducts, 'product_name')
        ]
    ], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (PDOException $e) {
    error_log($e->getMessage());
    sendDashboardError(
        500,
        'Dashboard data could not be loaded. Please try again later.'
    );
}
