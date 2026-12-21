<?php

$pageTitle = $pageTitle ?? 'Administrator';
$activePage = $activePage ?? '';
$adminName = htmlspecialchars(
    $_SESSION['user_name'] ?? 'Administrator',
    ENT_QUOTES,
    'UTF-8'
);
$csrfToken = htmlspecialchars(
    $_SESSION['csrf_token'],
    ENT_QUOTES,
    'UTF-8'
);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | Tutu Marketplace</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body class="admin-page">
    <header class="admin-header">
        <a class="admin-brand" href="index.php">Tutu Marketplace <span>Admin</span></a>
        <nav class="admin-nav" aria-label="Administrator navigation">
            <a href="index.php"<?= $activePage === 'dashboard' ? ' aria-current="page"' : '' ?>>Dashboard</a>
            <a href="products.php"<?= $activePage === 'products' ? ' aria-current="page"' : '' ?>>Products</a>
            <a href="categories.php"<?= $activePage === 'categories' ? ' aria-current="page"' : '' ?>>Categories</a>
            <a href="members.php"<?= $activePage === 'members' ? ' aria-current="page"' : '' ?>>Members</a>
            <a href="orders.php"<?= $activePage === 'orders' ? ' aria-current="page"' : '' ?>>Orders</a>
            <a href="audit_logs.php"<?= $activePage === 'audit' ? ' aria-current="page"' : '' ?>>Audit log</a>
        </nav>
        <div class="admin-header-actions">
            <span>Hi, <?= $adminName ?></span>
            <a href="../index.php">Storefront</a>
            <form method="post" action="../logout.php">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <button type="submit">Log out</button>
            </form>
        </div>
    </header>
    <main class="admin-main">
