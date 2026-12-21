<?php

require_once __DIR__ . '/../includes/auth_functions.php';

$error = '';
$email = '';
$isMemberSignedIn = isLoggedIn()
    && ($_SESSION['user_role'] ?? '') !== 'admin';

if (isLoggedIn() && !$isMemberSignedIn) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isMemberSignedIn) {
    $email = is_string($_POST['user_email'] ?? null)
        ? strtolower(trim($_POST['user_email']))
        : '';
    $password = is_string($_POST['password'] ?? null)
        ? $_POST['password']
        : '';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please try again.';
    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 100
    ) {
        $error = 'Please enter a valid email address.';
    } elseif ($password === '' || mb_strlen($password) > 64) {
        $error = 'Please enter a valid password.';
    } else {
        $result = loginUser($pdo, $email, $password, 'admin');

        if ($result['success']) {
            header('Location: index.php');
            exit;
        }

        $error = $result['message'];
    }
}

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
    <title>Administrator Sign In | Tutu Marketplace</title>
    <link rel="stylesheet" href="../auth.css">
</head>
<body>
    <h1>TUTU Marketplace</h1>
    <h2>Administrator Sign In</h2>

    <?php if ($isMemberSignedIn): ?>
        <p role="alert">
            You are signed in with a member account. Log out before using
            administrator sign in.
        </p>
        <form method="post" action="../logout.php">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <button type="submit">Log out member account</button>
        </form>
    <?php else: ?>
        <?php if ($error !== ''): ?>
            <p role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <form method="post" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

            <label for="user_email">Administrator email address</label>
            <input type="email"
                   id="user_email"
                   name="user_email"
                   maxlength="100"
                   autocomplete="username"
                   value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                   required>

            <label for="password">Password</label>
            <input type="password"
                   id="password"
                   name="password"
                   maxlength="64"
                   autocomplete="current-password"
                   required>

            <button type="submit">Sign in to admin</button>
        </form>
    <?php endif; ?>

    <p><a href="../login.php">Member sign in</a></p>
    <p><a href="../index.php">Back to marketplace</a></p>
</body>
</html>
