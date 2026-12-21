
<?php

require_once __DIR__ . '/includes/auth_functions.php';

// Prevent caching of private profile information.
header('Cache-Control: no-store');

// Prevent access without login.
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];

try {

    // Retrieve customer information.
    $sql = "SELECT user_id,
                   user_name,
                   user_email,
                   user_contact,
                   user_role,
                   user_status,
                   created_at
            FROM users
            WHERE user_id = :user_id
            LIMIT 1";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'user_id' => $userId
    ]);

    $user = $stmt->fetch();

    // Check account status.
    if (!$user || $user['user_status'] !== 'active') {
        header('Location: logout.php');
        exit;
    }

    // Allow customers only.
    if ($user['user_role'] !== 'customer') {
        http_response_code(403);
        exit('Access denied.');
    }

    // Retrieve default delivery address.
    $sql = "SELECT recipient_name,
                   recipient_phone,
                   address_line_1,
                   postcode,
                   city,
                   state,
                   country
            FROM addresses
            WHERE user_id = :user_id
            ORDER BY is_default DESC, address_id ASC
            LIMIT 1";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'user_id' => $userId
    ]);

    $address = $stmt->fetch();

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);
    exit('Unable to retrieve profile information.');
}

// Prevent XSS when displaying information.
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

    <title>My Profile | TUTU Marketplace</title>
    <link rel="stylesheet" href="auth.css">

</head>

<body>

    <h1>TUTU Marketplace</h1>

    <h2>My Profile</h2>
<?php if (($_GET['updated'] ?? '') === '1'): ?>

    <p style="color: green;">
        Profile updated successfully!
    </p>

<?php endif; ?>
    <p>
        Welcome, <?= escapeHtml($user['user_name']) ?>!
    </p>

    <h3>Personal Information</h3>

    <p>
        <strong>Full Name:</strong>
        <?= escapeHtml($user['user_name']) ?>
    </p>

    <p>
        <strong>Email:</strong>
        <?= escapeHtml($user['user_email']) ?>
    </p>

    <p>
        <strong>Contact Number:</strong>
        <?= escapeHtml($user['user_contact']) ?>
    </p>

    <p>
        <strong>Account Role:</strong>
        <?= escapeHtml($user['user_role']) ?>
    </p>

    <p>
        <strong>Account Status:</strong>
        <?= escapeHtml($user['user_status']) ?>
    </p>

    <p>
        <strong>Member Since:</strong>
        <?= escapeHtml($user['created_at']) ?>
    </p>

    <hr>

    <h3>Delivery Address</h3>

    <?php if ($address): ?>

        <p>
            <strong>Recipient Name:</strong>
            <?= escapeHtml($address['recipient_name']) ?>
        </p>

        <p>
            <strong>Recipient Phone:</strong>
            <?= escapeHtml($address['recipient_phone']) ?>
        </p>

        <p>
            <strong>Address:</strong>
            <?= escapeHtml($address['address_line_1']) ?>
        </p>

        <p>
            <strong>Postcode:</strong>
            <?= escapeHtml($address['postcode']) ?>
        </p>

        <p>
            <strong>City:</strong>
            <?= escapeHtml($address['city']) ?>
        </p>

        <p>
            <strong>State:</strong>
            <?= escapeHtml($address['state']) ?>
        </p>

        <p>
            <strong>Country:</strong>
            <?= escapeHtml($address['country']) ?>
        </p>

    <?php else: ?>

        <p>No delivery address found.</p>

    <?php endif; ?>

    <hr>

    <a href="edit_profile.php">Edit Profile</a>

    |

    <a href="logout.php">Logout</a>

    |

    <a href="index.php">Back to Homepage</a>

</body>
</html>
