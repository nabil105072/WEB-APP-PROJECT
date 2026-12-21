<?php

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/admin_functions.php';
requireAdmin($pdo);

function saveAdminProductImage(array $file): string
{
    if (
        !isset($file['error']) ||
        !is_int($file['error']) ||
        $file['error'] !== UPLOAD_ERR_OK
    ) {
        throw new RuntimeException('Choose a valid product image to upload.');
    }

    if (
        !isset($file['size'], $file['tmp_name']) ||
        !is_int($file['size']) ||
        !is_string($file['tmp_name']) ||
        (int) $file['size'] < 1 ||
        (int) $file['size'] > 2 * 1024 * 1024 ||
        !is_uploaded_file($file['tmp_name'])
    ) {
        throw new RuntimeException('Product images must be no larger than 2 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if (
        !is_string($mimeType) ||
        !isset($extensions[$mimeType]) ||
        getimagesize($file['tmp_name']) === false
    ) {
        throw new RuntimeException('Use a JPG, PNG, or WebP product image.');
    }

    $directory = __DIR__ . '/../uploads/products';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The product image folder could not be created.');
    }

    if (!is_writable($directory)) {
        throw new RuntimeException('The product image folder is not writable.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('The product image could not be saved.');
    }

    return 'uploads/products/' . $filename;
}

function removeNewProductImage(?string $relativePath): void
{
    if ($relativePath === null) {
        return;
    }

    $absolutePath = __DIR__ . '/../' . $relativePath;
    if (is_file($absolutePath) && !unlink($absolutePath)) {
        error_log('Could not remove an unused product image: ' . $absolutePath);
    }
}

$pageTitle = 'Products';
$activePage = 'products';
$error = '';
$categoryRows = $pdo->query(
    'SELECT category_id, category_name, category_status
     FROM categories
     ORDER BY category_name'
)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdminPost();

    $action = adminPostString('action');
    if ($action === 'delete_product') {
        $deleteProductId = filter_var(
            $_POST['product_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($deleteProductId === false || $deleteProductId <= 0) {
            $error = 'Choose a valid product to delete.';
        } else {
            $removeImageAfterCommit = false;
            try {
                $pdo->beginTransaction();
                $productStmt = $pdo->prepare(
                    'SELECT category_id, product_name, product_desc,
                            product_price, product_image, product_status
                     FROM products
                     WHERE product_id = :product_id
                     FOR UPDATE'
                );
                $productStmt->execute(['product_id' => $deleteProductId]);
                $product = $productStmt->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    throw new RuntimeException('That product no longer exists.');
                }

                $variantStmt = $pdo->prepare(
                    'SELECT variant_id, sku, colour, design,
                            additional_price, stock_quantity, status_variant
                     FROM product_variants
                     WHERE product_id = :product_id
                     FOR UPDATE'
                );
                $variantStmt->execute(['product_id' => $deleteProductId]);
                $variants = $variantStmt->fetchAll(PDO::FETCH_ASSOC);

                $dependencyChecks = [
                    'cart_items' => 'SELECT COUNT(*)
                        FROM cart_items ci
                        INNER JOIN product_variants v ON v.variant_id = ci.variant_id
                        WHERE v.product_id = :product_id',
                    'order_items' => 'SELECT COUNT(*)
                        FROM order_items oi
                        INNER JOIN product_variants v ON v.variant_id = oi.variant_id
                        WHERE v.product_id = :product_id',
                    'customisations' => 'SELECT COUNT(*)
                        FROM customisations c
                        INNER JOIN product_variants v ON v.variant_id = c.variant_id
                        WHERE v.product_id = :product_id'
                ];

                foreach ($dependencyChecks as $query) {
                    $dependencyStmt = $pdo->prepare($query);
                    $dependencyStmt->execute(['product_id' => $deleteProductId]);
                    if ((int) $dependencyStmt->fetchColumn() > 0) {
                        throw new RuntimeException(
                            'This product is used by a cart, order, or customisation. Deactivate it instead.'
                        );
                    }
                }

                if (
                    is_string($product['product_image']) &&
                    preg_match(
                        '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
                        $product['product_image']
                    ) === 1
                ) {
                    $imageUsageStmt = $pdo->prepare(
                        'SELECT COUNT(*)
                         FROM products
                         WHERE product_image = :image
                           AND product_id <> :product_id'
                    );
                    $imageUsageStmt->execute([
                        'image' => $product['product_image'],
                        'product_id' => $deleteProductId
                    ]);
                    $removeImageAfterCommit = (int) $imageUsageStmt->fetchColumn() === 0;
                }

                recordAdminAudit(
                    $pdo,
                    'product_deleted',
                    'product',
                    (int) $deleteProductId,
                    [
                        'product' => $product,
                        'variants' => $variants
                    ],
                    null
                );

                $deleteVariantsStmt = $pdo->prepare(
                    'DELETE FROM product_variants WHERE product_id = :product_id'
                );
                $deleteVariantsStmt->execute(['product_id' => $deleteProductId]);

                $deleteProductStmt = $pdo->prepare(
                    'DELETE FROM products WHERE product_id = :product_id'
                );
                $deleteProductStmt->execute(['product_id' => $deleteProductId]);
                $pdo->commit();

                if ($removeImageAfterCommit) {
                    removeNewProductImage($product['product_image']);
                }

                header('Location: products.php?deleted=1');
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
                $error = 'Product could not be deleted because it may still be linked to marketplace records.';
            }
        }
    } else {
        $productId = filter_var($_POST['product_id'] ?? '0', FILTER_VALIDATE_INT);
        $variantId = filter_var($_POST['variant_id'] ?? '0', FILTER_VALIDATE_INT);
        $categoryId = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);
        $name = adminPostString('product_name');
        $description = adminPostString('product_desc');
        $price = adminPostString('product_price');
        $productStatus = adminPostString('product_status');
        $sku = adminPostString('sku');
        $colour = adminPostString('colour');
        $design = adminPostString('design');
        $additionalPrice = adminPostString('additional_price');
        $stock = adminPostString('stock_quantity');
        $variantStatus = adminPostString('status_variant');

        $validPrice = preg_match('/^\d{1,5}(?:\.\d{1,2})?$/', $price) === 1
            && (float) $price > 0
            && (float) $price <= 99999.99;
        $validAdditionalPrice = preg_match(
            '/^\d{1,5}(?:\.\d{1,2})?$/',
            $additionalPrice
        ) === 1 && (float) $additionalPrice <= 99999.99;
        $validStock = preg_match('/^\d{1,4}$/', $stock) === 1
            && (int) $stock <= 9999;
        $categoryExists = false;
        $selectedCategoryStatus = null;
        foreach ($categoryRows as $categoryRow) {
            if ((int) $categoryRow['category_id'] === $categoryId) {
                $selectedCategoryStatus = $categoryRow['category_status'];
                $categoryExists = $selectedCategoryStatus === 'active' || $productId > 0;
                break;
            }
        }

        if ($productId === false || $productId < 0 || $variantId === false || $variantId < 0) {
            $error = 'Choose a valid product and variant.';
        } elseif ($categoryId === false || !$categoryExists) {
            $error = 'Choose an existing active category.';
        } elseif (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            $error = 'Product name must be between 3 and 100 characters.';
        } elseif (mb_strlen($description) < 20 || mb_strlen($description) > 1000) {
            $error = 'Product description must be between 20 and 1000 characters.';
        } elseif (!$validPrice) {
            $error = 'Enter a price greater than RM 0 and no higher than RM 99,999.99.';
        } elseif (!in_array($productStatus, ['active', 'inactive'], true)) {
            $error = 'Choose a valid product status.';
        } elseif ($sku === '' || mb_strlen($sku) > 100) {
            $error = 'SKU is required and must be 100 characters or fewer.';
        } elseif (mb_strlen($colour) > 50 || mb_strlen($design) > 100) {
            $error = 'Variant colour or design is too long.';
        } elseif (!$validAdditionalPrice) {
            $error = 'Variant additional price must be between RM 0 and RM 99,999.99.';
        } elseif (!$validStock) {
            $error = 'Stock must be a whole number between 0 and 9,999.';
        } elseif (!in_array($variantStatus, ['active', 'inactive'], true)) {
            $error = 'Choose a valid variant status.';
        } elseif (
            $productId === 0 &&
            (!isset($_FILES['product_image']) ||
                $_FILES['product_image']['error'] === UPLOAD_ERR_NO_FILE)
        ) {
            $error = 'Upload an image for a new product.';
        } else {
            $newImagePath = null;
            try {
                if (
                    isset($_FILES['product_image']) &&
                    $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE
                ) {
                    $newImagePath = saveAdminProductImage($_FILES['product_image']);
                }

                $pdo->beginTransaction();

                $oldProduct = null;
                $oldVariant = null;
                if ($productId > 0) {
                    $productStmt = $pdo->prepare(
                        'SELECT category_id, product_name, product_desc,
                                product_price, product_image, product_status
                         FROM products
                         WHERE product_id = :product_id
                         FOR UPDATE'
                    );
                    $productStmt->execute(['product_id' => $productId]);
                    $oldProduct = $productStmt->fetch(PDO::FETCH_ASSOC);

                    if (!$oldProduct) {
                        throw new RuntimeException('That product no longer exists.');
                    }

                    if (
                        $categoryId !== (int) $oldProduct['category_id'] &&
                        $selectedCategoryStatus === 'inactive'
                    ) {
                        throw new RuntimeException(
                            'Products cannot be moved into an inactive category.'
                        );
                    }

                    if ($variantId > 0) {
                        $variantStmt = $pdo->prepare(
                            'SELECT sku, colour, design, additional_price,
                                    stock_quantity, status_variant
                             FROM product_variants
                             WHERE variant_id = :variant_id
                               AND product_id = :product_id
                             FOR UPDATE'
                        );
                        $variantStmt->execute([
                            'variant_id' => $variantId,
                            'product_id' => $productId
                        ]);
                        $oldVariant = $variantStmt->fetch(PDO::FETCH_ASSOC);

                        if (!$oldVariant) {
                            throw new RuntimeException('That variant does not belong to this product.');
                        }
                    }
                }

                $imagePath = $newImagePath
                    ?? ($oldProduct['product_image'] ?? null);

                if ($productId > 0) {
                    $productStmt = $pdo->prepare(
                        'UPDATE products
                         SET category_id = :category_id,
                             product_name = :name,
                             product_desc = :description,
                             product_price = :price,
                             product_image = :image,
                             product_status = :status
                         WHERE product_id = :product_id'
                    );
                    $productStmt->execute([
                        'category_id' => $categoryId,
                        'name' => $name,
                        'description' => $description,
                        'price' => $price,
                        'image' => $imagePath,
                        'status' => $productStatus,
                        'product_id' => $productId
                    ]);
                } else {
                    $productStmt = $pdo->prepare(
                        'INSERT INTO products (
                            category_id, product_name, product_desc,
                            product_price, product_image, product_status
                        ) VALUES (
                            :category_id, :name, :description,
                            :price, :image, :status
                        )'
                    );
                    $productStmt->execute([
                        'category_id' => $categoryId,
                        'name' => $name,
                        'description' => $description,
                        'price' => $price,
                        'image' => $imagePath,
                        'status' => $productStatus
                    ]);
                    $productId = (int) $pdo->lastInsertId();
                }

                $variantValues = [
                    'sku' => $sku,
                    'colour' => $colour,
                    'design' => $design,
                    'additional_price' => $additionalPrice,
                    'stock_quantity' => (int) $stock,
                    'status_variant' => $variantStatus
                ];

                if ($variantId > 0) {
                    $variantStmt = $pdo->prepare(
                        'UPDATE product_variants
                         SET sku = :sku,
                             colour = :colour,
                             design = :design,
                             additional_price = :additional_price,
                             stock_quantity = :stock_quantity,
                             status_variant = :status_variant
                         WHERE variant_id = :variant_id
                           AND product_id = :product_id'
                    );
                    $variantStmt->execute($variantValues + [
                        'variant_id' => $variantId,
                        'product_id' => $productId
                    ]);
                } else {
                    $variantStmt = $pdo->prepare(
                        'INSERT INTO product_variants (
                            product_id, sku, colour, design,
                            additional_price, stock_quantity, status_variant
                        ) VALUES (
                            :product_id, :sku, :colour, :design,
                            :additional_price, :stock_quantity, :status_variant
                        )'
                    );
                    $variantStmt->execute($variantValues + [
                        'product_id' => $productId
                    ]);
                    $variantId = (int) $pdo->lastInsertId();
                }

                $oldValues = $oldProduct === null
                    ? null
                    : [
                        'product' => $oldProduct,
                        'variant' => $oldVariant
                    ];
                recordAdminAudit(
                    $pdo,
                    $oldProduct === null ? 'product_created' : 'product_updated',
                    'product',
                    (int) $productId,
                    $oldValues,
                    [
                        'product' => [
                            'category_id' => $categoryId,
                            'product_name' => $name,
                            'product_desc' => $description,
                            'product_price' => $price,
                            'product_image' => $imagePath,
                            'product_status' => $productStatus
                        ],
                        'variant' => $variantValues
                    ]
                );

                $pdo->commit();
                header('Location: products.php?saved=1');
                exit;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                removeNewProductImage($newImagePath);
                error_log($e->getMessage());
                $error = 'Product could not be saved. Check that the SKU is unique.';
            } catch (RuntimeException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                removeNewProductImage($newImagePath);
                $error = $e->getMessage();
            }
        }
    }
}

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editProduct = null;
$editVariants = [];
$selectedVariant = null;
$creatingVariant = false;
if ($editId) {
    $editStmt = $pdo->prepare(
        'SELECT product_id, category_id, product_name, product_desc,
                product_price, product_image, product_status
         FROM products
         WHERE product_id = :product_id'
    );
    $editStmt->execute(['product_id' => $editId]);
    $editProduct = $editStmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($editProduct) {
        $variantStmt = $pdo->prepare(
            'SELECT variant_id, sku, colour, design, additional_price,
                    stock_quantity, status_variant
             FROM product_variants
             WHERE product_id = :product_id
             ORDER BY variant_id'
        );
        $variantStmt->execute(['product_id' => $editId]);
        $editVariants = $variantStmt->fetchAll(PDO::FETCH_ASSOC);
        $requestedVariant = filter_input(INPUT_GET, 'variant', FILTER_VALIDATE_INT);
        $creatingVariant = isset($_GET['new_variant'])
            && $_GET['new_variant'] === '1';

        if (!$creatingVariant) {
            foreach ($editVariants as $variant) {
                if (
                    (int) $variant['variant_id'] === (int) $requestedVariant
                ) {
                    $selectedVariant = $variant;
                    break;
                }
            }
            $selectedVariant = $selectedVariant ?? ($editVariants[0] ?? null);
        }
    }
}

$search = isset($_GET['q']) && is_string($_GET['q'])
    ? trim($_GET['q'])
    : '';
$listStmt = $pdo->prepare(
    "SELECT p.product_id, p.product_name, p.product_price,
            p.product_status, c.category_name,
            COALESCE(SUM(
                CASE WHEN v.status_variant = 'active'
                     THEN v.stock_quantity ELSE 0 END
            ), 0) AS total_stock
     FROM products p
     INNER JOIN categories c ON c.category_id = p.category_id
     LEFT JOIN product_variants v ON v.product_id = p.product_id
     WHERE p.product_name LIKE :search
     GROUP BY p.product_id, p.product_name, p.product_price,
              p.product_status, c.category_name
     ORDER BY p.product_name"
);
$listStmt->execute(['search' => '%' . mb_substr($search, 0, 100) . '%']);
$products = $listStmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/_header.php';
?>
<div class="admin-page-heading">
    <div>
        <p class="admin-eyebrow">Catalogue</p>
        <h1>Products</h1>
        <p>Add or update products, variants and stock. Products referenced by carts, orders or customisations must be deactivated instead of deleted.</p>
    </div>
</div>

<?php if (isset($_GET['saved'])): ?>
    <p class="admin-notice" role="status">Product saved.</p>
<?php endif; ?>
<?php if (isset($_GET['deleted'])): ?>
    <p class="admin-notice" role="status">Product and its unused variants were deleted.</p>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <p class="admin-notice admin-notice-error" role="alert"><?= adminEscape($error) ?></p>
<?php endif; ?>

<section class="admin-panel admin-form-panel">
    <h2><?= !$editProduct ? 'Add product' : ($creatingVariant ? 'Add product variant' : 'Edit product and variant') ?></h2>
    <?php if ($editProduct): ?>
        <nav class="variant-picker" aria-label="Choose a product variant">
            <?php foreach ($editVariants as $variant): ?>
                <a href="products.php?edit=<?= (int) $editId ?>&amp;variant=<?= (int) $variant['variant_id'] ?>"
                   <?= $selectedVariant && (int) $selectedVariant['variant_id'] === (int) $variant['variant_id'] ? 'aria-current="page"' : '' ?>>
                    <?= adminEscape($variant['sku']) ?>
                </a>
            <?php endforeach; ?>
            <a href="products.php?edit=<?= (int) $editId ?>&amp;new_variant=1"
               <?= $creatingVariant ? 'aria-current="page"' : '' ?>>
                Add variant
            </a>
        </nav>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="admin-form">
        <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="product_id" value="<?= adminEscape($editProduct['product_id'] ?? 0) ?>">
        <input type="hidden" name="variant_id" value="<?= adminEscape($selectedVariant['variant_id'] ?? 0) ?>">

        <label>
            Category
            <select name="category_id" required>
                <option value="">Choose category</option>
                <?php foreach ($categoryRows as $category): ?>
                    <option value="<?= (int) $category['category_id'] ?>"
                        <?= (int) ($editProduct['category_id'] ?? 0) === (int) $category['category_id'] ? 'selected' : '' ?>
                        <?= $category['category_status'] === 'inactive' &&
                            (int) ($editProduct['category_id'] ?? 0) !== (int) $category['category_id']
                                ? 'disabled'
                                : '' ?>>
                        <?= adminEscape($category['category_name']) ?><?= $category['category_status'] === 'inactive' ? ' (inactive)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Product name
            <input name="product_name" minlength="3" maxlength="100" required
                   value="<?= adminEscape($editProduct['product_name'] ?? '') ?>">
        </label>
        <label>
            Description
            <textarea name="product_desc" minlength="20" maxlength="1000" rows="4" required><?= adminEscape($editProduct['product_desc'] ?? '') ?></textarea>
        </label>
        <div class="admin-form-grid">
            <label>
                Base price (RM)
                <input name="product_price" type="number" min="0.01" max="99999.99"
                       step="0.01" required value="<?= adminEscape($editProduct['product_price'] ?? '') ?>">
            </label>
            <label>
                Product status
                <select name="product_status">
                    <option value="active"<?= ($editProduct['product_status'] ?? 'active') === 'active' ? ' selected' : '' ?>>Active</option>
                    <option value="inactive"<?= ($editProduct['product_status'] ?? '') === 'inactive' ? ' selected' : '' ?>>Inactive</option>
                </select>
            </label>
        </div>
        <label>
            Product image (JPG, PNG or WebP; maximum 2 MB)
            <input type="file" name="product_image"
                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                   <?= $editProduct ? '' : 'required' ?>>
            <?php if (!empty($editProduct['product_image'])): ?>
                <small>Current image: <?= adminEscape($editProduct['product_image']) ?></small>
            <?php endif; ?>
        </label>
        <fieldset class="admin-fieldset">
            <legend>Variant and stock</legend>
            <div class="admin-form-grid">
                <label>
                    SKU
                    <input name="sku" maxlength="100" required
                           value="<?= adminEscape($selectedVariant['sku'] ?? '') ?>">
                </label>
                <label>
                    Colour
                    <input name="colour" maxlength="50"
                           value="<?= adminEscape($selectedVariant['colour'] ?? '') ?>">
                </label>
                <label>
                    Design
                    <input name="design" maxlength="100"
                           value="<?= adminEscape($selectedVariant['design'] ?? '') ?>">
                </label>
                <label>
                    Additional price (RM)
                    <input name="additional_price" type="number" min="0" max="99999.99"
                           step="0.01" required value="<?= adminEscape($selectedVariant['additional_price'] ?? '0.00') ?>">
                </label>
                <label>
                    Stock quantity
                    <input name="stock_quantity" type="number" min="0" max="9999"
                           step="1" required value="<?= adminEscape($selectedVariant['stock_quantity'] ?? '0') ?>">
                </label>
                <label>
                    Variant status
                    <select name="status_variant">
                        <option value="active"<?= ($selectedVariant['status_variant'] ?? 'active') === 'active' ? ' selected' : '' ?>>Active</option>
                        <option value="inactive"<?= ($selectedVariant['status_variant'] ?? '') === 'inactive' ? ' selected' : '' ?>>Inactive</option>
                    </select>
                </label>
            </div>
        </fieldset>
        <div class="admin-form-actions">
            <button type="submit" class="admin-button">Save product</button>
            <?php if ($editProduct): ?>
                <a class="admin-secondary-button" href="products.php">Cancel edit</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="admin-panel admin-table-panel">
    <div class="table-heading">
        <h2>Products</h2>
        <form method="get" class="table-search">
            <label for="productSearch">Search by name</label>
            <input id="productSearch" name="q" value="<?= adminEscape($search) ?>" maxlength="100">
            <button type="submit" class="admin-secondary-button">Search</button>
        </form>
    </div>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Base price</th>
                    <th>Active stock</th>
                    <th>Status</th>
                    <th><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?= adminEscape($product['product_name']) ?></td>
                        <td><?= adminEscape($product['category_name']) ?></td>
                        <td>RM <?= number_format((float) $product['product_price'], 2) ?></td>
                        <td><?= (int) $product['total_stock'] ?></td>
                        <td><span class="status-badge"><?= adminEscape($product['product_status']) ?></span></td>
                        <td class="admin-row-actions">
                            <a href="products.php?edit=<?= (int) $product['product_id'] ?>">Edit</a>
                            <form method="post" class="inline-action-form"
                                  onsubmit="return confirm('Permanently delete this product if it has no cart, order, or customisation history?')">
                                <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="delete_product">
                                <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                                <button type="submit" class="admin-delete-button">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$products): ?>
                    <tr><td colspan="6">No matching products found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
