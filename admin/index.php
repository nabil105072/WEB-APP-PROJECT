<?php

require_once __DIR__ . '/../includes/admin_auth.php';
requireAdmin($pdo);

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
$today = date('Y-m-d');
$defaultStart = date('Y-m-d', strtotime('-29 days'));
require __DIR__ . '/_header.php';

?>
<div class="admin-page-heading">
    <div>
        <p class="admin-eyebrow">Marketplace management</p>
        <h1>Dashboard</h1>
        <p>Live sales and store activity from the marketplace database.</p>
    </div>
</div>

<section class="admin-panel admin-filters" aria-labelledby="filtersTitle">
    <div>
        <h2 id="filtersTitle">Report filters</h2>
        <p>Choose a date range and category to scope the report.</p>
    </div>
    <form id="dashboardFilters" class="filter-form">
        <label>
            From
            <input type="date" name="from" id="fromDate"
                   value="<?= htmlspecialchars($defaultStart, ENT_QUOTES, 'UTF-8') ?>"
                   required>
        </label>
        <label>
            To
            <input type="date" name="to" id="toDate"
                   value="<?= htmlspecialchars($today, ENT_QUOTES, 'UTF-8') ?>"
                   required>
        </label>
        <label>
            Category
            <select name="category_id" id="categoryId">
                <option value="all">All categories</option>
            </select>
        </label>
        <button type="submit" class="admin-button">Apply filters</button>
    </form>
</section>

<p id="dashboardMessage" class="dashboard-message" role="status" aria-live="polite">
    Loading dashboard data...
</p>

<section class="summary-grid" aria-label="Store totals">
    <article class="summary-card">
        <span>Total sales</span>
        <strong id="totalSales">--</strong>
        <small>Successful payments, product totals</small>
    </article>
    <article class="summary-card">
        <span>Transactions</span>
        <strong id="transactionCount">--</strong>
        <small>Orders with successful payments</small>
    </article>
    <article class="summary-card">
        <span>Members</span>
        <strong id="memberCount">--</strong>
        <small>Registered customer accounts</small>
    </article>
    <article class="summary-card">
        <span>Active products</span>
        <strong id="productCount">--</strong>
        <small>Currently listed products</small>
    </article>
    <article class="summary-card summary-card-warning">
        <span>Low-stock products</span>
        <strong id="lowStockCount">--</strong>
        <small>Five or fewer active variant units</small>
    </article>
</section>

<section class="chart-grid" aria-label="Sales reports">
    <article class="admin-panel chart-panel">
        <div class="chart-heading">
            <div>
                <h2>Sales over time</h2>
                <p>Daily product sales from successful orders.</p>
            </div>
        </div>
        <div class="chart-container">
            <canvas id="salesChart" aria-label="Daily sales chart" role="img"></canvas>
            <p class="chart-empty" id="salesEmpty" hidden>No sales found for these filters.</p>
        </div>
    </article>

    <article class="admin-panel chart-panel">
        <div class="chart-heading">
            <div>
                <h2>Sales by category</h2>
                <p>Category comparison for the selected date range.</p>
            </div>
        </div>
        <div class="chart-container">
            <canvas id="categoryChart" aria-label="Sales by category chart" role="img"></canvas>
            <p class="chart-empty" id="categoryEmpty" hidden>No category sales found.</p>
        </div>
    </article>

    <article class="admin-panel chart-panel chart-panel-wide">
        <div class="chart-heading">
            <div>
                <h2>Top-selling products</h2>
                <p>Top five products by sales for the selected filters.</p>
            </div>
        </div>
        <div class="chart-container chart-container-short">
            <canvas id="productChart" aria-label="Top-selling products chart" role="img"></canvas>
            <p class="chart-empty" id="productEmpty" hidden>No product sales found.</p>
        </div>
    </article>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>
<script src="../js/admin-dashboard.js"></script>
<?php require __DIR__ . '/_footer.php'; ?>
