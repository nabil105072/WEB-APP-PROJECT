<?php

function adminEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function adminPostString(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

function requireAdminPost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('This action only accepts POST requests.');
    }

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid security token. Refresh the page and try again.');
    }
}

function recordAdminAudit(
    PDO $pdo,
    string $actionType,
    string $entityType,
    int $entityId,
    ?array $oldValues,
    ?array $newValues
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO audit_logs (
            admin_user_id,
            action_type,
            entity_type,
            entity_id,
            old_values,
            new_values
        ) VALUES (
            :admin_user_id,
            :action_type,
            :entity_type,
            :entity_id,
            :old_values,
            :new_values
        )'
    );
    $stmt->execute([
        'admin_user_id' => (int) $_SESSION['user_id'],
        'action_type' => $actionType,
        'entity_type' => $entityType,
        'entity_id' => $entityId,
        'old_values' => $oldValues === null
            ? null
            : json_encode($oldValues, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
        'new_values' => $newValues === null
            ? null
            : json_encode($newValues, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)
    ]);
}
