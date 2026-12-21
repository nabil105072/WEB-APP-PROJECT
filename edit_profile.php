
<?php

require_once __DIR__ . '/includes/auth_functions.php';

header('Cache-Control: no-store');

// Require an authenticated user.
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];
$errors = [];

// Retrieve current customer information.
$stmt = $pdo->prepare(
    "SELECT user_name, user_email, user_contact,
            user_role, user_status
     FROM users
     WHERE user_id = :user_id"
);

$stmt->execute(['user_id' => $userId]);
$user = $stmt->fetch();

// Check account status and role.
if (
    !$user ||
    $user['user_status'] !== 'active' ||
    $user['user_role'] !== 'customer'
) {
    http_response_code(403);
    exit('Access denied.');
}

// Retrieve the current delivery address.
$stmt = $pdo->prepare(
    "SELECT address_id, address_line_1,
            postcode, city, state
     FROM addresses
     WHERE user_id = :user_id
     ORDER BY is_default DESC, address_id ASC
     LIMIT 1"
);

$stmt->execute(['user_id' => $userId]);
$address = $stmt->fetch();

$data = array_merge($user, $address ?: []);

// Process profile update.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fields = [
        'user_name',
        'user_email',
        'user_contact',
        'address_line_1',
        'postcode',
        'city',
        'state'
    ];

    foreach ($fields as $field) {
        $data[$field] =
            is_string($_POST[$field] ?? null)
            ? trim($_POST[$field]) : '';
    }

    $data['user_email'] =
        strtolower($data['user_email']);

    // Verify CSRF token.
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {

        $errors['general'] = 'Invalid security token.';

    } else {

        // Validate updated information.
        $errors = validateProfile($data);
    }

    if (empty($errors)) {

        try {

            // Check whether another user owns the email.
            $stmt = $pdo->prepare(
                "SELECT user_id FROM users
                 WHERE user_email = :email
                 AND user_id != :user_id"
            );

            $stmt->execute([
                'email' => $data['user_email'],
                'user_id' => $userId
            ]);

            if ($stmt->fetch()) {

                $errors['user_email'] =
                    'Email is already used by another account.';

            } else {

                // Start database transaction.
                $pdo->beginTransaction();

                // Update customer information.
                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET user_name = :name,
                         user_email = :email,
                         user_contact = :contact
                     WHERE user_id = :user_id
                       AND user_status = 'active'
                       AND user_role = 'customer'"
                );

                $stmt->execute([
                    'name' => $data['user_name'],
                    'email' => $data['user_email'],
                    'contact' => $data['user_contact'],
                    'user_id' => $userId
                ]);

                // Confirm account is still authorised.
                $stmt = $pdo->prepare(
                    "SELECT user_id FROM users
                     WHERE user_id = :user_id
                       AND user_status = 'active'
                       AND user_role = 'customer'
                     FOR UPDATE"
                );

                $stmt->execute(['user_id' => $userId]);

                if (!$stmt->fetch()) {
                    throw new RuntimeException(
                        'Account is no longer authorised.'
                    );
                }

                $params = [
                    'user_id' => $userId,
                    'name' => $data['user_name'],
                    'phone' => $data['user_contact'],
                    'address' => $data['address_line_1'],
                    'postcode' => $data['postcode'],
                    'city' => $data['city'],
                    'state' => $data['state']
                ];

                if ($address) {

                    // Update existing delivery address.
                    $stmt = $pdo->prepare(
                        "UPDATE addresses
                         SET recipient_name = :name,
                             recipient_phone = :phone,
                             address_line_1 = :address,
                             postcode = :postcode,
                             city = :city,
                             state = :state
                         WHERE address_id = :address_id
                         AND user_id = :user_id"
                    );

                    $params['address_id'] =
                        $address['address_id'];

                } else {

                    // Create address if none exists.
                    $stmt = $pdo->prepare(
                        "INSERT INTO addresses (
                            user_id,
                            recipient_name,
                            recipient_phone,
                            address_line_1,
                            postcode,
                            city,
                            state,
                            country,
                            is_default
                         ) VALUES (
                            :user_id,
                            :name,
                            :phone,
                            :address,
                            :postcode,
                            :city,
                            :state,
                            'Malaysia',
                            1
                         )"
                    );
                }

                $stmt->execute($params);

                // Save both updates.
                $pdo->commit();

                // Refresh session information.
                $_SESSION['user_name'] =
                    $data['user_name'];

                $_SESSION['user_email'] =
                    $data['user_email'];

                header('Location: profile.php?updated=1');
                exit;
            }

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            $errors['general'] =
                'Profile update failed. Please try again.';
        }
    }
}

// Escape output to prevent XSS.
function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Profile | TUTU Marketplace</title>
    <link rel="stylesheet" href="auth.css">

</head>

<body>

    <h1>TUTU Marketplace</h1>
    <h2>Edit Profile</h2>

    <?php if (!empty($errors)): ?>

        <div style="color: red;">
            <strong>Please correct the following:</strong>

            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= escapeHtml($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

    <?php endif; ?>

    <form method="POST" action="edit_profile.php">

        <input type="hidden"
               name="csrf_token"
               value="<?= escapeHtml(
                   $_SESSION['csrf_token']
               ) ?>">

        <label for="user_name">Full Name</label>
        <br>

        <input type="text"
               id="user_name"
               name="user_name"
               minlength="3"
               maxlength="100"
               value="<?= escapeHtml(
                   $data['user_name'] ?? ''
               ) ?>"
               required>

        <br><br>

        <label for="user_email">Email Address</label>
        <br>

        <input type="email"
               id="user_email"
               name="user_email"
               maxlength="100"
               value="<?= escapeHtml(
                   $data['user_email'] ?? ''
               ) ?>"
               required>

        <br><br>

        <label for="user_contact">Contact Number</label>
        <br>

        <input type="tel"
               id="user_contact"
               name="user_contact"
               pattern="(01|\+601)[0-9]{8,9}"
               value="<?= escapeHtml(
                   $data['user_contact'] ?? ''
               ) ?>"
               required>

        <br><br>

        <label for="address_line_1">Delivery Address</label>
        <br>

        <textarea id="address_line_1"
                  name="address_line_1"
                  minlength="10"
                  maxlength="200"
                  rows="3"
                  required><?= escapeHtml(
                      $data['address_line_1'] ?? ''
                  ) ?></textarea>

        <br><br>

        <label for="postcode">Postcode</label>
        <br>

        <input type="text"
               id="postcode"
               name="postcode"
               pattern="[0-9]{5}"
               maxlength="5"
               value="<?= escapeHtml(
                   $data['postcode'] ?? ''
               ) ?>"
               required>

        <br><br>

        <label for="city">City</label>
        <br>

        <input type="text"
               id="city"
               name="city"
               maxlength="100"
               value="<?= escapeHtml(
                   $data['city'] ?? ''
               ) ?>"
               required>

        <br><br>

        <label for="state">State</label>
        <br>

        <select id="state" name="state" required>

            <option value="">Select State</option>

            <?php foreach (getMalaysianStates() as $state): ?>

                <option value="<?= escapeHtml($state) ?>"
                    <?= ($data['state'] ?? '') === $state
                        ? 'selected' : '' ?>>

                    <?= escapeHtml($state) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <br><br>

        <button type="submit">Save Changes</button>

        <a href="profile.php">Cancel</a>

    </form>
<script src="validation.js"></script>
</body>
</html>
