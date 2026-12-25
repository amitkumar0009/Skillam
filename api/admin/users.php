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
        "SELECT u.id, u.username, COALESCE(u.role, 'admin') AS role,
                u.created_at, u.updated_at,
                u.created_by, u.updated_by,
                cb.username AS created_by_name,
                ub.username AS updated_by_name
         FROM users u
         LEFT JOIN users cb ON cb.id = u.created_by
         LEFT JOIN users ub ON ub.id = u.updated_by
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
    $allowedRoles = [ROLE_ADMIN, ROLE_EXAM_MANAGER, ROLE_COUNSELLOR, ROLE_TEACHER, ROLE_STUDENT];
    $actorId      = Auth::id();

    if ($action === 'create') {
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $role     = Auth::normalizeRole((string) ($input['role'] ?? ROLE_ADMIN));

        if (mb_strlen($username) < 3 || mb_strlen($password) < 6) {
            Response::error('Username (min 3 chars) and password (min 6 chars) are required.', 422);
        }
        if (!in_array($role, $allowedRoles, true)) {
            Response::error('Invalid role.', 422);
        }

        $exists = Database::fetchOne('SELECT id FROM users WHERE username = ? LIMIT 1', [$username]);
        if ($exists) {
            Response::error('Username already exists.', 409);
        }

        $hash  = password_hash($password, PASSWORD_DEFAULT);
        $newId = (int) Database::insert(
            'INSERT INTO users (username, password, role, created_by, updated_by, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
            [$username, $hash, $role, $actorId, $actorId]
        );

        Auth::logAudit('user.create', 'users', (string) $newId, ['username' => $username, 'role' => $role]);
        Response::success(['id' => $newId], 'Staff user created.', 201);
    }

    $targetId = (int) ($input['user_id'] ?? 0);
    if ($targetId <= 0) {
        Response::error('Invalid user_id.', 422);
    }

    $target = Database::fetchOne(
        "SELECT id, username, COALESCE(role, 'admin') AS role FROM users WHERE id = ? LIMIT 1",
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
            'UPDATE users SET role = ?, updated_by = ? WHERE id = ?',
            [$newRole, $actorId, $targetId]
        );
        Auth::logAudit('rbac.role_updated', 'users', (string) $targetId, ['new_role' => $newRole]);
        Response::success([], 'Role updated.');
    }

    if ($action === 'reset_password') {
        $password = (string) ($input['password'] ?? '');
        if (mb_strlen($password) < 6) {
            Response::error('Password must be at least 6 characters.', 422);
        }
        Database::execute(
            'UPDATE users SET password = ?, updated_by = ? WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $actorId, $targetId]
        );
        Auth::logAudit('user.password_reset', 'users', (string) $targetId);
        Response::success([], 'Password updated.');
    }

    if ($action === 'delete') {
        if ($targetId === $actorId) {
            Response::error('You cannot delete your own account.', 422);
        }
        Database::execute('DELETE FROM users WHERE id = ?', [$targetId]);
        Auth::logAudit('user.delete', 'users', (string) $targetId);
        Response::success([], 'Staff user deleted.');
    }

    Response::error('Unknown action.', 400);
}

Response::error('Method not allowed.', 405);
