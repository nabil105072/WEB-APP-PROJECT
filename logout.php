
<?php

require_once __DIR__ . '/includes/session.php';

// Redirect unauthenticated users.
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Process logout request.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token.
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    // Clear all session variables.
    $_SESSION = [];

    // Remove the session cookie.
    if (ini_get('session.use_cookies')) {

        $params = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax'
        ]);
    }

    // Destroy the session.
    session_destroy();

    // Redirect to login page.
    header('Location: login.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Logout | TUTU Marketplace</title>
    <link rel="stylesheet" href="auth.css">
</head>

<body>

    <h1>TUTU Marketplace</h1>

    <h2>Logout Confirmation</h2>

    <p>Are you sure you want to log out?</p>

    <form method="POST" action="logout.php">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars(
                   $_SESSION['csrf_token'],
                   ENT_QUOTES,
                   'UTF-8'
               ) ?>">

        <button type="submit">Confirm Logout</button>

    </form>

    <br>

    <a href="index.php">Cancel</a>

</body>
</html>
