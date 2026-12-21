<?php

require_once __DIR__ . '/auth_functions.php';

function denyAdminAccess(
    int $statusCode,
    string $message,
    bool $jsonResponse
): void {
    http_response_code($statusCode);

    if ($jsonResponse) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'error',
            'message' => $message
        ]);
        exit;
    }

    echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    exit;
}

function requireAdmin(PDO $pdo, bool $jsonResponse = false): void
{
    if (!isLoggedIn()) {
        if ($jsonResponse) {
            denyAdminAccess(
                401,
                'Please sign in with an administrator account.',
                true
            );
        }

        header('Location: login.php');
        exit;
    }

    $stmt = $pdo->prepare(
        'SELECT user_role, user_status
         FROM users
         WHERE user_id = :user_id
         LIMIT 1'
    );
    $stmt->execute([
        'user_id' => $_SESSION['user_id']
    ]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || $user['user_status'] !== 'active') {
        $_SESSION = [];
        session_regenerate_id(true);

        if ($jsonResponse) {
            denyAdminAccess(
                401,
                'Your account is unavailable. Please sign in again.',
                true
            );
        }

        header('Location: login.php');
        exit;
    }

    if ($user['user_role'] !== 'admin') {
        denyAdminAccess(
            403,
            'Administrator access is required. Log out and use administrator sign in.',
            $jsonResponse
        );
    }
}
