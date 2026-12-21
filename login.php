
<?php

require_once __DIR__ . '/includes/auth_functions.php';

$error = '';
$email = '';

// Redirect users who already have a login session.
if (isLoggedIn()) {
    $destination = ($_SESSION['user_role'] ?? '') === 'admin'
        ? 'admin/index.php'
        : 'index.php';
    header('Location: ' . $destination);
    exit;
}

// Process login form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = is_string($_POST['user_email'] ?? null)
        ? strtolower(trim($_POST['user_email']))
        : '';

    $password = is_string($_POST['password'] ?? null)
        ? $_POST['password']
        : '';

    // Verify CSRF token.
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {

        $error = 'Invalid security token. Please try again.';

    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 100
    ) {

        $error = 'Please enter a valid email address.';

    } elseif (
        $password === '' ||
        mb_strlen($password) > 64
    ) {

        $error = 'Please enter a valid password.';

    } else {

        // Authenticate customer.
        $result = loginUser($pdo, $email, $password, 'customer');

        if ($result['success']) {

            $destination = ($result['role'] ?? '') === 'admin'
                ? 'admin/index.php'
                : 'index.php';
            header('Location: ' . $destination);
            exit;

        } else {

            $error = $result['message'];
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Login | TUTU Marketplace</title>
    <link rel="stylesheet" href="auth.css">
</head>

<body>

    <h1>TUTU Marketplace</h1>
    <h2>Sign In</h2>

    <?php if ($error !== ''): ?>

        <p style="color: red;">
            <?= htmlspecialchars(
                $error,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>

    <?php endif; ?>

    <form method="POST" action="login.php">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars(
                   $_SESSION['csrf_token'],
                   ENT_QUOTES,
                   'UTF-8'
               ) ?>">

        <label for="user_email">Email Address</label>
        <br>

        <input type="email"
               id="user_email"
               name="user_email"
               maxlength="100"
               autocomplete="email"
               value="<?= htmlspecialchars(
                   $email,
                   ENT_QUOTES,
                   'UTF-8'
               ) ?>"
               required>

        <br><br>

        <label for="password">Password</label>
        <br>

        <input type="password"
               id="password"
               name="password"
               maxlength="64"
               autocomplete="current-password"
               required>

        <br><br>

        <button type="submit">Login</button>

    </form>

    <p>
        Don't have an account?
        <a href="register.php">Register here</a>
    </p>

    <a href="index.php">Back to Homepage</a>
<script src="validation.js"></script>
</body>
</html>
