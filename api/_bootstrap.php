<?php
/**
 * API Bootstrap
 * Loads unified config, database, auth, CSRF, and JSON response helpers.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once CORE_PATH . '/Database.php';
require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/Csrf.php';
require_once CORE_PATH . '/Response.php';

Auth::startSession();

/**
 * Parse JSON or form-encoded request body.
 *
 * @return array<string, mixed>
 */
function api_input(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : [];
    }
    return $_POST;
}

/**
 * Verify CSRF token from JSON body, POST body, or X-CSRF-Token header.
 *
 * @param array<string, mixed> $input
 */
function api_verify_csrf(array $input = []): void
{
    $token = $input['csrf_token']
        ?? $_POST['csrf_token']
        ?? $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? null;

    if (!Csrf::verify(is_string($token) ? $token : null)) {
        Response::error('Invalid or missing CSRF token.', 419);
    }
}
