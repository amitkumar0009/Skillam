<?php
/**
 * Admin User & Role Management API
 * Strict RBAC: Admin only. Uses single `users` table with `created_by` and `updated_by` audit columns.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

Auth::requireApiAuth([ROLE_ADMIN]);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $users = Database::fetchAll(
        "SELECT u.id,
                TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) AS username,
                u.first_name, u.last_name,
                COALESCE(u.role, 'admin') AS role,
                u.created_at, u.updated_at,
                u.created_by, u.updated_by,
                TRIM(CONCAT_WS(' ', cb.first_name, NULLIF(cb.last_name, ''))) AS created_by_name,
                TRIM(CONCAT_WS(' ', ub.first_name, NULLIF(ub.last_name, ''))) AS updated_by_name
         FROM new_users u
         LEFT JOIN new_users cb ON cb.id = u.created_by
         LEFT JOIN new_users ub ON ub.id = u.updated_by
         WHERE u.role IN ('admin', 'employee')
         ORDER BY u.id ASC"
    );

    Response::success([
        'users'        => $users,
        'current_user' => ['id' => Auth::id(), 'role' => Auth::role()],
    ]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action       = (string) ($input['action'] ?? '');
    $allowedRoles = [ROLE_ADMIN, ROLE_EMPLOYEE, ROLE_STUDENT];
    $actorId      = Auth::id();

    if ($action === 'create') {
        $firstName = trim((string) ($input['first_name'] ?? ''));
        $lastName  = trim((string) ($input['last_name'] ?? ''));
        $rawName   = trim((string) ($input['username'] ?? ''));
        if ($firstName === '' && $rawName !== '') {
            $parts = preg_split('/\s+/', $rawName, 2);
            $firstName = $parts[0] ?? '';
            $lastName  = $parts[1] ?? '';
        }
        $fullName  = trim($firstName . ' ' . $lastName);
        $password  = (string) ($input['password'] ?? '');
        $role      = Auth::normalizeRole((string) ($input['role'] ?? ROLE_ADMIN));

        if (mb_strlen($firstName) < 2 || mb_strlen($password) < 6) {
            Response::error('First name (min 2 chars) and password (min 6 chars) are required.', 422);
        }
        if (!in_array($role, $allowedRoles, true)) {
            Response::error('Invalid role.', 422);
        }

        $exists = Database::fetchOne(
            "SELECT id FROM new_users WHERE TRIM(CONCAT_WS(' ', first_name, NULLIF(last_name, ''))) = ? AND role IN ('admin', 'employee') LIMIT 1",
            [$fullName]
        );
        if ($exists) {
            Response::error('A staff user with this name already exists.', 409);
        }

        $hash  = password_hash($password, PASSWORD_DEFAULT);
        $newId = (int) Database::insert(
            'INSERT INTO new_users (first_name, last_name, password, role, created_by, updated_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [$firstName, $lastName !== '' ? $lastName : null, $hash, $role, $actorId, $actorId]
        );

        Auth::logAudit('user.create', 'new_users', (string) $newId, ['name' => $fullName, 'role' => $role]);
        Response::success(['id' => $newId], 'Staff user created.', 201);
    }

    $targetId = (int) ($input['user_id'] ?? 0);
    if ($targetId <= 0) {
        Response::error('Invalid user_id.', 422);
    }

    $target = Database::fetchOne(
        "SELECT id, TRIM(CONCAT_WS(' ', first_name, NULLIF(last_name, ''))) AS username, COALESCE(role, 'admin') AS role FROM new_users WHERE id = ? LIMIT 1",
        [$targetId]
    );
    if (!$target) {
        Response::error('User not found.', 404);
    }

    if ($action === 'update_role') {
        $newRole = Auth::normalizeRole((string) ($input['role'] ?? ''));
        if (!in_array($newRole, $allowedRoles, true)) {
            Response::error('Invalid role.', 422);
        }

        Database::execute(
            'UPDATE new_users SET role = ?, updated_by = ? WHERE id = ?',
            [$newRole, $actorId, $targetId]
        );
        Auth::logAudit('rbac.role_updated', 'new_users', (string) $targetId, ['new_role' => $newRole]);
        Response::success([], 'Role updated.');
    }

    if ($action === 'reset_password') {
        $password = (string) ($input['password'] ?? '');
        if (mb_strlen($password) < 6) {
            Response::error('Password must be at least 6 characters.', 422);
        }
        Database::execute(
            'UPDATE new_users SET password = ?, updated_by = ? WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $actorId, $targetId]
        );
        Auth::logAudit('user.password_reset', 'new_users', (string) $targetId);
        Response::success([], 'Password updated.');
    }

    if ($action === 'delete') {
        if ($targetId === $actorId) {
            Response::error('You cannot delete your own account.', 422);
        }
        Database::execute('DELETE FROM new_users WHERE id = ?', [$targetId]);
        Auth::logAudit('user.delete', 'new_users', (string) $targetId);
        Response::success([], 'Staff user deleted.');
    }

    Response::error('Unknown action.', 400);
}

Response::error('Method not allowed.', 405);
