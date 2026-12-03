<?php
declare(strict_types=1);

/**
 * Central authentication / authorization helpers for ANI Care.
 *
 * Roles:
 *   - reporter : a person who reports animals in need
 *   - provider : a rescue provider (vet, shelter, rescue team, ...)
 *
 * There is no admin/client split: every account is either a reporter or a
 * rescue provider, and each role only reaches its own protected pages.
 */

function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $secure,
    ]);

    session_start();
}

function csrf_token(): string
{
    auth_start_session();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_verify(?string $token): bool
{
    auth_start_session();

    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Returns the currently logged-in user as an array, or null.
 */
function current_user(PDO $pdo): ?array
{
    auth_start_session();

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = $pdo->prepare(
        "SELECT id, full_name, email, role FROM users WHERE id = :id LIMIT 1"
    );
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $user;
}

/**
 * Guard: requires an authenticated user. Redirects to login otherwise.
 */
function require_login(PDO $pdo): array
{
    $user = current_user($pdo);

    if ($user === null) {
        redirect('login.html');
    }

    return $user;
}

/**
 * Guard: requires an authenticated user whose role is in $allowedRoles.
 * Reporters cannot reach provider pages and vice versa.
 */
function require_role(PDO $pdo, array $allowedRoles): array
{
    $user = require_login($pdo);

    if (!in_array($user['role'], $allowedRoles, true)) {
        $target = $user['role'] === 'provider'
            ? 'provider_dashboard.php'
            : 'reporter_dashboard.php';
        redirect($target);
    }

    return $user;
}