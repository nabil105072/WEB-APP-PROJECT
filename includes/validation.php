
<?php

// Malaysian states and federal territories.
function getMalaysianStates(): array
{
    return [
        'Johor',
        'Kedah',
        'Kelantan',
        'Melaka',
        'Negeri Sembilan',
        'Pahang',
        'Penang',
        'Perak',
        'Perlis',
        'Sabah',
        'Sarawak',
        'Selangor',
        'Terengganu',
        'Kuala Lumpur',
        'Labuan',
        'Putrajaya'
    ];
}

// Validate customer profile information.
function validateProfile(array $data): array
{
    $errors = [];

    $name = trim($data['user_name'] ?? '');
    $email = strtolower(trim($data['user_email'] ?? ''));
    $contact = trim($data['user_contact'] ?? '');
    $address = trim($data['address_line_1'] ?? '');
    $postcode = trim($data['postcode'] ?? '');
    $city = trim($data['city'] ?? '');
    $state = trim($data['state'] ?? '');

    // Full name validation.
    if (
        mb_strlen($name) < 3 ||
        mb_strlen($name) > 100 ||
        !preg_match("~^[\p{L} ' .@/-]+$~u", $name)
    ) {
        $errors['user_name'] =
            'Enter a valid full name (3-100 characters).';
    }

    // Email validation.
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 100
    ) {
        $errors['user_email'] =
            'Enter a valid email address.';
    }

    // Malaysian mobile number validation.
    if (!preg_match('/^(?:01|\+601)[0-9]{8,9}$/D', $contact)) {
        $errors['user_contact'] =
            'Enter a valid Malaysian mobile number.';
    }

    // Delivery address validation.
    if (
        mb_strlen($address) < 10 ||
        mb_strlen($address) > 200
    ) {
        $errors['address_line_1'] =
            'Address must contain 10-200 characters.';
    }

    // Postcode validation.
    if (!preg_match('/^[0-9]{5}$/D', $postcode)) {
        $errors['postcode'] =
            'Postcode must contain exactly 5 digits.';
    }

    // City validation.
    if ($city === '' || mb_strlen($city) > 100) {
        $errors['city'] = 'Enter a valid city.';
    }

    // State validation.
    if (!in_array($state, getMalaysianStates(), true)) {
        $errors['state'] = 'Select a valid Malaysian state.';
    }

    return $errors;
}

// Validate password and password confirmation.
function validatePassword(
    string $password,
    string $confirmPassword
): array {
    $errors = [];

    if (
        mb_strlen($password) < 10 ||
        mb_strlen($password) > 64 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^\p{L}\p{N}\s]/u', $password)
    ) {
        $errors['password'] =
            'Password must contain 10-64 characters, '
            . 'uppercase, lowercase, number and '
            . 'special character.';
    }

    if ($password !== $confirmPassword) {
        $errors['confirm_password'] =
            'Passwords do not match.';
    }

    return $errors;
}

// Combine registration validation.
function validateRegistration(array $data): array
{
    return array_merge(
        validateProfile($data),
        validatePassword(
            $data['password'] ?? '',
            $data['confirm_password'] ?? ''
        )
    );
}
