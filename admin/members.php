<?php

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/admin_functions.php';
requireAdmin($pdo);

$pageTitle = 'Members';
$activePage = 'members';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdminPost();

    $action = adminPostString('action');
    if ($action === 'delete_member') {
        $deleteMemberId = filter_var(
            $_POST['user_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($deleteMemberId === false || $deleteMemberId <= 0) {
            $error = 'Choose a valid member account to delete.';
        } else {
            try {
                $pdo->beginTransaction();
                $memberStmt = $pdo->prepare(
                    "SELECT user_name, user_email, user_contact,
                            user_status, created_at
                     FROM users
                     WHERE user_id = :user_id
                       AND user_role = 'customer'
                     FOR UPDATE"
                );
                $memberStmt->execute(['user_id' => $deleteMemberId]);
                $oldMember = $memberStmt->fetch(PDO::FETCH_ASSOC);

                if (!$oldMember) {
                    throw new RuntimeException('That member account could not be found.');
                }

                $dependencyChecks = [
                    'order history' => 'SELECT COUNT(*) FROM orders WHERE user_id = :user_id',
                    'customisation history' => 'SELECT COUNT(*) FROM customisations WHERE user_id = :user_id',
                    'audit history' => "SELECT COUNT(*)
                        FROM audit_logs
                        WHERE entity_type = 'user' AND entity_id = :user_id"
                ];

                foreach ($dependencyChecks as $recordType => $query) {
                    $dependencyStmt = $pdo->prepare($query);
                    $dependencyStmt->execute(['user_id' => $deleteMemberId]);
                    if ((int) $dependencyStmt->fetchColumn() > 0) {
                        throw new RuntimeException(
                            'This member has ' . $recordType .
                            ' and cannot be permanently deleted. Deactivate the account instead.'
                        );
                    }
                }

                recordAdminAudit(
                    $pdo,
                    'member_deleted',
                    'user',
                    (int) $deleteMemberId,
                    $oldMember,
                    null
                );
                $deleteStmt = $pdo->prepare(
                    "DELETE FROM users
                     WHERE user_id = :user_id
                       AND user_role = 'customer'"
                );
                $deleteStmt->execute(['user_id' => $deleteMemberId]);
                $pdo->commit();
                header('Location: members.php?deleted=1');
                exit;
            } catch (RuntimeException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = $e->getMessage();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($e->getMessage());
                $error = 'Member could not be deleted because it may still be linked to marketplace records.';
            }
        }
    } else {
        $memberId = filter_var($_POST['user_id'] ?? '', FILTER_VALIDATE_INT);
        $newStatus = adminPostString('user_status');

        if ($memberId === false || $memberId <= 0) {
            $error = 'Choose a valid member account.';
        } elseif (!in_array($newStatus, ['active', 'inactive'], true)) {
            $error = 'Choose a valid account status.';
        } else {
            try {
                $pdo->beginTransaction();
                $memberStmt = $pdo->prepare(
                    "SELECT user_name, user_email, user_status
                     FROM users
                     WHERE user_id = :user_id
                       AND user_role = 'customer'
                     FOR UPDATE"
                );
                $memberStmt->execute(['user_id' => $memberId]);
                $oldMember = $memberStmt->fetch(PDO::FETCH_ASSOC);

                if (!$oldMember) {
                    $pdo->rollBack();
                    $error = 'That member account could not be found.';
                } elseif ($oldMember['user_status'] === $newStatus) {
                    $pdo->rollBack();
                    $error = 'The member already has that status.';
                } else {
                    $updateStmt = $pdo->prepare(
                        "UPDATE users
                         SET user_status = :user_status
                         WHERE user_id = :user_id
                           AND user_role = 'customer'"
                    );
                    $updateStmt->execute([
                        'user_status' => $newStatus,
                        'user_id' => $memberId
                    ]);
                    recordAdminAudit(
                        $pdo,
                        'member_status_updated',
                        'user',
                        (int) $memberId,
                        ['user_status' => $oldMember['user_status']],
                        ['user_status' => $newStatus]
                    );
                    $pdo->commit();
                    header('Location: members.php?saved=1');
                    exit;
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($e->getMessage());
                $error = 'Member status could not be updated.';
            }
        }
    }
}

$search = isset($_GET['q']) && is_string($_GET['q'])
    ? mb_substr(trim($_GET['q']), 0, 100)
    : '';
$status = $_GET['status'] ?? 'all';
if (!is_string($status) || !in_array($status, ['all', 'active', 'inactive'], true)) {
    $status = 'all';
}
$pageValue = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = max(1, (int) ($pageValue ?: 1));
$pageSize = 10;
$conditions = [
    "user_role = 'customer'",
    '(user_name LIKE :name_search OR user_email LIKE :email_search)'
];
$params = [
    'name_search' => '%' . $search . '%',
    'email_search' => '%' . $search . '%'
];

if ($status !== 'all') {
    $conditions[] = 'user_status = :status';
    $params['status'] = $status;
}

$whereSql = implode(' AND ', $conditions);
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM users WHERE {$whereSql}"
);
$countStmt->execute($params);
$totalMembers = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalMembers / $pageSize));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $pageSize;

$membersStmt = $pdo->prepare(
    "SELECT user_id, user_name, user_email, user_contact,
            user_status, created_at
     FROM users
     WHERE {$whereSql}
     ORDER BY created_at DESC, user_id DESC
     LIMIT :limit OFFSET :offset"
);
foreach ($params as $key => $value) {
    $membersStmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
}
$membersStmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
$membersStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$membersStmt->execute();
$members = $membersStmt->fetchAll(PDO::FETCH_ASSOC);

$pageQuery = ['q' => $search, 'status' => $status];
require __DIR__ . '/_header.php';
?>
<div class="admin-page-heading">
    <div>
        <p class="admin-eyebrow">Customer accounts</p>
        <h1>Members</h1>
        <p>Search member details, change account status, or delete accounts without order, customisation, or audit history.</p>
    </div>
</div>

<?php if (isset($_GET['saved'])): ?>
    <p class="admin-notice" role="status">Member status updated.</p>
<?php endif; ?>
<?php if (isset($_GET['deleted'])): ?>
    <p class="admin-notice" role="status">Member account deleted.</p>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <p class="admin-notice admin-notice-error" role="alert"><?= adminEscape($error) ?></p>
<?php endif; ?>

<section class="admin-panel admin-table-panel">
    <form method="get" class="member-filters">
        <label>
            Search name or email
            <input name="q" maxlength="100" value="<?= adminEscape($search) ?>">
        </label>
        <label>
            Account status
            <select name="status">
                <option value="all"<?= $status === 'all' ? ' selected' : '' ?>>All</option>
                <option value="active"<?= $status === 'active' ? ' selected' : '' ?>>Active</option>
                <option value="inactive"<?= $status === 'inactive' ? ' selected' : '' ?>>Inactive</option>
            </select>
        </label>
        <button type="submit" class="admin-button">Filter members</button>
    </form>

    <p class="table-result-count"><?= number_format($totalMembers) ?> member account(s)</p>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Contact</th>
                    <th>Status</th>
                    <th>Registered</th>
                    <th><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($members as $member): ?>
                    <tr>
                        <td><?= adminEscape($member['user_name']) ?></td>
                        <td><?= adminEscape($member['user_email']) ?></td>
                        <td><?= adminEscape($member['user_contact'] ?? '') ?></td>
                        <td><span class="status-badge"><?= adminEscape($member['user_status']) ?></span></td>
                        <td><?= adminEscape($member['created_at']) ?></td>
                        <td>
                            <form method="post" class="inline-action-form">
                                <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="user_id" value="<?= (int) $member['user_id'] ?>">
                                <input type="hidden" name="user_status"
                                       value="<?= $member['user_status'] === 'active' ? 'inactive' : 'active' ?>">
                                <button type="submit" class="admin-secondary-button">
                                    <?= $member['user_status'] === 'active' ? 'Deactivate' : 'Reactivate' ?>
                                </button>
                            </form>
                            <form method="post" class="inline-action-form"
                                  onsubmit="return confirm('Permanently delete this member account? Addresses and cart data will also be removed; order or customisation history prevents deletion.')">
                                <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="delete_member">
                                <input type="hidden" name="user_id" value="<?= (int) $member['user_id'] ?>">
                                <button type="submit" class="admin-delete-button">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$members): ?>
                    <tr><td colspan="6">No members match these filters.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Member result pages">
            <?php if ($currentPage > 1): ?>
                <a href="?<?= http_build_query($pageQuery + ['page' => $currentPage - 1]) ?>">Previous</a>
            <?php endif; ?>
            <span>Page <?= $currentPage ?> of <?= $totalPages ?></span>
            <?php if ($currentPage < $totalPages): ?>
                <a href="?<?= http_build_query($pageQuery + ['page' => $currentPage + 1]) ?>">Next</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
