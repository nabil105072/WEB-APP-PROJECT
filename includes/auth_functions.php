
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/session.php';

// Check whether an email already exists.
function emailExists(PDO $pdo, string $email): bool
{
    $sql = "SELECT user_id FROM users
            WHERE user_email = :email LIMIT 1";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'email' => strtolower(trim($email))
    ]);

    return $stmt->fetchColumn() !== false;
}

// Register a new customer.
function registerUser(PDO $pdo, array $data): array
{
    // Validate registration information.
    $errors = validateRegistration($data);

    if (!empty($errors)) {
        return [
            'success' => false,
            'errors' => $errors
        ];
    }

    $name = trim($data['user_name']);
    $email = strtolower(trim($data['user_email']));
    $contact = trim($data['user_contact']);

    try {
        // Prevent duplicate email registration.
        if (emailExists($pdo, $email)) {
            return [
                'success' => false,
                'errors' => [
                    'user_email' => 'Email is already registered.'
                ]
            ];
        }

        // Hash password securely.
        $passwordHash = password_hash(
            $data['password'],
            PASSWORD_ARGON2ID
        );

        // Start database transaction.
        $pdo->beginTransaction();

        // Insert customer information.
        $sql = "INSERT INTO users (
                    user_name,
                    user_email,
                    user_contact,
                    user_password_hash,
                    user_role,
                    user_status
                ) VALUES (
                    :name,
                    :email,
                    :contact,
                    :password,
                    'customer',
                    'active'
                )";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'contact' => $contact,
            'password' => $passwordHash
        ]);

        // Retrieve newly created user ID.
        $userId = $pdo->lastInsertId();

        // Insert customer delivery address.
        $sql = "INSERT INTO addresses (
                    user_id,
                    recipient_name,
                    recipient_phone,
                    address_line_1,
                    city,
                    state,
                    postcode,
                    country,
                    is_default
                ) VALUES (
                    :user_id,
                    :recipient_name,
                    :recipient_phone,
                    :address,
                    :city,
                    :state,
                    :postcode,
                    'Malaysia',
                    1
                )";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            'user_id' => $userId,
            'recipient_name' => $name,
            'recipient_phone' => $contact,
            'address' => trim($data['address_line_1']),
            'city' => trim($data['city']),
            'state' => trim($data['state']),
            'postcode' => trim($data['postcode'])
        ]);

        // Save both database operations.
        $pdo->commit();

        return [
            'success' => true,
            'message' => 'Registration successful.'
        ];

    } catch (Throwable $e) {

        // Undo incomplete database operations.
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        return [
            'success' => false,
            'errors' => [
                'general' => 'Registration failed. Please try again.'
            ]
        ];
    }
}

// Authenticate an existing user.
function loginUser(
    PDO $pdo,
    string $email,
    string $password,
    ?string $requiredRole = null
): array {
    $email = strtolower(trim($email));

    try {
        $sql = "SELECT user_id,
                       user_name,
                       user_email,
                       user_password_hash,
                       user_role,
                       user_status
                FROM users
                WHERE user_email = :email
                LIMIT 1";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            'email' => $email
        ]);

        $user = $stmt->fetch();

        // Verify account and password.
        if (
            !$user ||
            !password_verify(
                $password,
                $user['user_password_hash']
            ) ||
            $user['user_status'] !== 'active'
        ) {
            return [
                'success' => false,
                'message' => 'Invalid credentials or inactive account.'
            ];
        }

        if (
            $requiredRole !== null &&
            $user['user_role'] !== $requiredRole
        ) {
            return [
                'success' => false,
                'message' => 'Invalid credentials or inactive account.'
            ];
        }

        // Prevent session fixation.
        session_regenerate_id(true);

        // Store authenticated user information.
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_name'] = $user['user_name'];
        $_SESSION['user_email'] = $user['user_email'];
        $_SESSION['user_role'] = $user['user_role'];

        // Refresh CSRF token after login.
        $_SESSION['csrf_token'] =
            bin2hex(random_bytes(32));

        return [
            'success' => true,
            'role' => $user['user_role'],
            'message' => 'Login successful.'
        ];

    } catch (PDOException $e) {

        error_log($e->getMessage());

        return [
            'success' => false,
            'message' => 'Login failed. Please try again.'
        ];
    }
}
