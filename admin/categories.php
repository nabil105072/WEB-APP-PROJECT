<?php

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/admin_functions.php';
requireAdmin($pdo);

$pageTitle = 'Categories';
$activePage = 'categories';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdminPost();

    $categoryId = filter_var(
        $_POST['category_id'] ?? '0',
        FILTER_VALIDATE_INT
    );
    $name = adminPostString('category_name');
    $description = adminPostString('category_desc');
    $status = adminPostString('category_status');

    if ($categoryId === false || $categoryId < 0) {
        $error = 'Choose a valid category.';
    } elseif ($name === '' || mb_strlen($name) > 100) {
        $error = 'Category name is required and must be 100 characters or fewer.';
    } elseif (mb_strlen($description) > 2000) {
        $error = 'Category description must be 2000 characters or fewer.';
    } elseif (!in_array($status, ['active', 'inactive'], true)) {
        $error = 'Choose a valid category status.';
    } else {
        try {
            $pdo->beginTransaction();

            if ($categoryId > 0) {
                $findStmt = $pdo->prepare(
                    'SELECT category_name, category_desc, category_status
                     FROM categories
                     WHERE category_id = :category_id
                     FOR UPDATE'
                );
                $findStmt->execute(['category_id' => $categoryId]);
                $oldCategory = $findStmt->fetch(PDO::FETCH_ASSOC);

                if (!$oldCategory) {
                    $pdo->rollBack();
                    $error = 'That category no longer exists.';
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE categories
                         SET category_name = :name,
                             category_desc = :description,
                             category_status = :status
                         WHERE category_id = :category_id'
                    );
                    $stmt->execute([
                        'name' => $name,
                        'description' => $description,
                        'status' => $status,
                        'category_id' => $categoryId
                    ]);
                    recordAdminAudit(
                        $pdo,
                        'category_updated',
                        'category',
                        (int) $categoryId,
                        $oldCategory,
                        [
                            'category_name' => $name,
                            'category_desc' => $description,
                            'category_status' => $status
                        ]
                    );
                    $pdo->commit();
                    header('Location: categories.php?saved=1');
                    exit;
                }
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO categories (
                        category_name,
                        category_desc,
                        category_status
                    ) VALUES (
                        :name,
                        :description,
                        :status
                    )'
                );
                $stmt->execute([
                    'name' => $name,
                    'description' => $description,
                    'status' => $status
                ]);
                $categoryId = (int) $pdo->lastInsertId();
                recordAdminAudit(
                    $pdo,
                    'category_created',
                    'category',
                    $categoryId,
                    null,
                    [
                        'category_name' => $name,
                        'category_desc' => $description,
                        'category_status' => $status
                    ]
                );
                $pdo->commit();
                header('Location: categories.php?saved=1');
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $error = 'Category could not be saved. Check that its name is unique.';
        }
    }
}

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editCategory = null;
if ($editId) {
    $editStmt = $pdo->prepare(
        'SELECT category_id, category_name, category_desc, category_status
         FROM categories
         WHERE category_id = :category_id'
    );
    $editStmt->execute(['category_id' => $editId]);
    $editCategory = $editStmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$categories = $pdo->query(
    'SELECT category_id, category_name, category_desc, category_status,
            category_createdat
     FROM categories
     ORDER BY category_name'
)->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/_header.php';
?>
<div class="admin-page-heading">
    <div>
        <p class="admin-eyebrow">Catalogue</p>
        <h1>Categories</h1>
        <p>Create, update, or deactivate product categories.</p>
    </div>
</div>

<?php if (isset($_GET['saved'])): ?>
    <p class="admin-notice" role="status">Category saved.</p>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <p class="admin-notice admin-notice-error" role="alert"><?= adminEscape($error) ?></p>
<?php endif; ?>

<section class="admin-panel admin-form-panel">
    <h2><?= $editCategory ? 'Edit category' : 'Add category' ?></h2>
    <form method="post" class="admin-form">
        <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="category_id" value="<?= adminEscape($editCategory['category_id'] ?? 0) ?>">
        <label>
            Category name
            <input name="category_name" maxlength="100" required
                   value="<?= adminEscape($editCategory['category_name'] ?? '') ?>">
        </label>
        <label>
            Description
            <textarea name="category_desc" maxlength="2000" rows="3"><?= adminEscape($editCategory['category_desc'] ?? '') ?></textarea>
        </label>
        <label>
            Status
            <select name="category_status">
                <option value="active"<?= ($editCategory['category_status'] ?? 'active') === 'active' ? ' selected' : '' ?>>Active</option>
                <option value="inactive"<?= ($editCategory['category_status'] ?? '') === 'inactive' ? ' selected' : '' ?>>Inactive</option>
            </select>
        </label>
        <div class="admin-form-actions">
            <button type="submit" class="admin-button">Save category</button>
            <?php if ($editCategory): ?>
                <a class="admin-secondary-button" href="categories.php">Cancel edit</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="admin-panel admin-table-panel">
    <h2>All categories</h2>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?= adminEscape($category['category_name']) ?></td>
                        <td><?= adminEscape($category['category_desc'] ?? '') ?></td>
                        <td><span class="status-badge"><?= adminEscape($category['category_status']) ?></span></td>
                        <td><?= adminEscape($category['category_createdat']) ?></td>
                        <td><a href="categories.php?edit=<?= (int) $category['category_id'] ?>">Edit</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$categories): ?>
                    <tr><td colspan="5">No categories have been created.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
