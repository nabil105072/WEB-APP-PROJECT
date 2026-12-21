<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';

function readConsoleValue(string $prompt): string
{
    fwrite(STDOUT, $prompt);
    $value = fgets(STDIN);

    return is_string($value) ? trim($value) : '';
}

$name = readConsoleValue('Administrator name: ');
$email = strtolower(readConsoleValue('Administrator email: '));
$password = readConsoleValue('Administrator password: ');

if (
    mb_strlen($name) < 3 ||
    mb_strlen($name) > 100 ||
    preg_match("~^[A-Za-z .@'/\\-]+$~", $name) !== 1 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 100 ||
    mb_strlen($password) < 10 ||
    mb_strlen($password) > 64 ||
    preg_match('/[A-Z]/', $password) !== 1 ||
    preg_match('/[a-z]/', $password) !== 1 ||
    preg_match('/\d/', $password) !== 1 ||
    preg_match('/[^A-Za-z0-9]/', $password) !== 1
) {
    fwrite(
        STDERR,
        "Use a valid email, a 3-100 character name, and a 10-64 character password with upper, lower, number and special characters.\n"
    );
    exit(1);
}

$passwordHash = password_hash($password, PASSWORD_ARGON2ID);
if (!is_string($passwordHash)) {
    fwrite(STDERR, "The password could not be securely hashed.\n");
    exit(1);
}

try {
    $stmt = $pdo->prepare(
        "INSERT INTO users (
            user_name,
            user_email,
            user_role,
            user_status,
            user_password_hash
        ) VALUES (
            :name,
            :email,
            'admin',
            'active',
            :password_hash
        )"
    );
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => $passwordHash
    ]);

    fwrite(STDOUT, "Administrator account created. Keep its credentials private for the assessment.\n");
} catch (PDOException $e) {
    error_log($e->getMessage());
    fwrite(STDERR, "The administrator account could not be created. Check whether the email is already in use.\n");
    exit(1);
}
