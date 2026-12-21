
<?php

require_once __DIR__ . '/includes/auth_functions.php';

$errors = [];
$success = false;
$data = [];

// Process registration form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fields = [
        'user_name',
        'user_email',
        'user_contact',
        'address_line_1',
        'postcode',
        'city',
        'state',
        'password',
        'confirm_password'
    ];

    foreach ($fields as $field) {
        $data[$field] =
            is_string($_POST[$field] ?? null)
            ? $_POST[$field] : '';
    }

    // Verify CSRF token.
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {

        $errors['general'] =
            'Invalid security token. Please try again.';

    } else {

        $result = registerUser($pdo, $data);

        if ($result['success']) {

            $success = true;
            $data = [];

            $_SESSION['csrf_token'] =
                bin2hex(random_bytes(32));

        } else {

            $errors = $result['errors'];
        }
    }
}

// Escape displayed user input to prevent XSS.
function escapeHtml(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function oldValue(array $data, string $field): string
{
    return escapeHtml($data[$field] ?? '');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Register | TUTU Marketplace</title>
    <link rel="stylesheet" href="auth.css">
</head>

<body>

    <h1>TUTU Marketplace</h1>
    <h2>Create Customer Account</h2>

    <?php if ($success): ?>

        <p style="color: green;">
            Registration successful!
            Your account has been created.
        </p>

        <a href="index.php">Return to Homepage</a>

    <?php else: ?>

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

        <form method="POST" action="register.php">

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
                   autocomplete="name"
                   value="<?= oldValue($data, 'user_name') ?>"
                   required>

            <br><br>

            <label for="user_email">Email Address</label>
            <br>

            <input type="email"
                   id="user_email"
                   name="user_email"
                   maxlength="100"
                   autocomplete="email"
                   value="<?= oldValue($data, 'user_email') ?>"
                   required>

            <br><br>

            <label for="user_contact">Contact Number</label>
            <br>

            <input type="tel"
                   id="user_contact"
                   name="user_contact"
                   pattern="(01|\+601)[0-9]{8,9}"
                   placeholder="0123456789"
                   autocomplete="tel"
                   value="<?= oldValue($data, 'user_contact') ?>"
                   required>

            <br><br>

            <label for="address_line_1">
                Delivery Address
            </label>
            <br>

            <textarea id="address_line_1"
                      name="address_line_1"
                      minlength="10"
                      maxlength="200"
                      rows="3"
                      required><?= oldValue(
                          $data, 'address_line_1'
                      ) ?></textarea>

            <br><br>

            <label for="postcode">Postcode</label>
            <br>

            <input type="text"
                   id="postcode"
                   name="postcode"
                   inputmode="numeric"
                   pattern="[0-9]{5}"
                   maxlength="5"
                   value="<?= oldValue($data, 'postcode') ?>"
                   required>

            <br><br>

            <label for="city">City</label>
            <br>

            <input type="text"
                   id="city"
                   name="city"
                   maxlength="100"
                   value="<?= oldValue($data, 'city') ?>"
                   required>

            <br><br>

            <label for="state">State</label>
            <br>

            <select id="state" name="state" required>

                <option value="">Select State</option>

                <?php foreach (
                    getMalaysianStates() as $state
                ): ?>

                    <option
                        value="<?= escapeHtml($state) ?>"
                        <?= ($data['state'] ?? '') === $state
                            ? 'selected' : '' ?>>

                        <?= escapeHtml($state) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <br><br>

            <label for="password">Password</label>
            <br>

            <input type="password"
                   id="password"
                   name="password"
                   minlength="10"
                   maxlength="64"
                   autocomplete="new-password"
                   required>

            <p>
                Password must contain uppercase, lowercase,
                number and special character.
            </p>

            <label for="confirm_password">
                Confirm Password
            </label>
            <br>

            <input type="password"
                   id="confirm_password"
                   name="confirm_password"
                   minlength="10"
                   maxlength="64"
                   autocomplete="new-password"
                   required>

            <br><br>

            <button type="submit">Register</button>

        </form>

        <br>

        <a href="index.php">Back to Homepage</a>

    <?php endif; ?>
<script src="validation.js"></script>
</body>
</html>
