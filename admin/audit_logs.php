<?php

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/admin_functions.php';
requireAdmin($pdo);

$pageTitle = 'Audit Log';
$activePage = 'audit';
$pageValue = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = max(1, (int) ($pageValue ?: 1));
$pageSize = 20;
$totalEntries = (int) $pdo->query(
    'SELECT COUNT(*) FROM audit_logs'
)->fetchColumn();
$totalPages = max(1, (int) ceil($totalEntries / $pageSize));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $pageSize;

$entriesStmt = $pdo->prepare(
    'SELECT a.audit_id, a.action_type, a.entity_type, a.entity_id,
            a.old_values, a.new_values, a.created_at,
            u.user_name AS admin_name, u.user_email AS admin_email
     FROM audit_logs a
     INNER JOIN users u ON u.user_id = a.admin_user_id
     ORDER BY a.created_at DESC, a.audit_id DESC
     LIMIT :limit OFFSET :offset'
);
$entriesStmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
$entriesStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$entriesStmt->execute();
$entries = $entriesStmt->fetchAll(PDO::FETCH_ASSOC);

function formatAuditValues(?string $value): string
{
    if ($value === null || $value === '') {
        return '-';
    }

    $decoded = json_decode($value, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $formatted = json_encode(
            $decoded,
            JSON_PRETTY_PRINT |
            JSON_UNESCAPED_SLASHES |
            JSON_UNESCAPED_UNICODE |
            JSON_INVALID_UTF8_SUBSTITUTE
        );
        return is_string($formatted) ? $formatted : $value;
    }

    return $value;
}

require __DIR__ . '/_header.php';
?>
<div class="admin-page-heading">
    <div>
        <p class="admin-eyebrow">Accountability</p>
        <h1>Audit log</h1>
        <p>Review administrator changes to the store.</p>
    </div>
</div>

<section class="admin-panel admin-table-panel">
    <p class="table-result-count"><?= number_format($totalEntries) ?> recorded change(s)</p>
    <div class="table-scroll">
        <table class="admin-table audit-table">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Administrator</th>
                    <th>Action</th>
                    <th>Record</th>
                    <th>Before</th>
                    <th>After</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($entries as $entry): ?>
                    <tr>
                        <td><?= adminEscape($entry['created_at']) ?></td>
                        <td><?= adminEscape($entry['admin_name']) ?><br><small><?= adminEscape($entry['admin_email']) ?></small></td>
                        <td><?= adminEscape($entry['action_type']) ?></td>
                        <td><?= adminEscape($entry['entity_type']) ?> #<?= (int) $entry['entity_id'] ?></td>
                        <td><pre><?= adminEscape(formatAuditValues($entry['old_values'])) ?></pre></td>
                        <td><pre><?= adminEscape(formatAuditValues($entry['new_values'])) ?></pre></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$entries): ?>
                    <tr><td colspan="6">No administrator changes have been recorded.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Audit log result pages">
            <?php if ($currentPage > 1): ?>
                <a href="?page=<?= $currentPage - 1 ?>">Previous</a>
            <?php endif; ?>
            <span>Page <?= $currentPage ?> of <?= $totalPages ?></span>
            <?php if ($currentPage < $totalPages): ?>
                <a href="?page=<?= $currentPage + 1 ?>">Next</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
