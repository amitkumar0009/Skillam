<?php
/**
 * Admin User & Role Management API
 * Strict RBAC: Super Admin / Admin. Only Super Admin can create/modify/delete Super Admin accounts.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

Auth::requireApiAuth([ROLE_SUPER_ADMIN, ROLE_ADMIN]);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $users = Database::fetchAll(
        "SELECT u.id, u.username, u.created_at, COALESCE(ur.role, 'admin') AS role
         FROM users u
         LEFT JOIN user_roles ur ON ur.user_id = u.id
         ORDER BY u.id ASC"
    );

    $auditLogs = Database::fetchAll(
        'SELECT id, user_id, user_role, action, entity_type, entity_id, ip_address, created_at
         FROM audit_logs
         ORDER BY id DESC
         LIMIT 30'
    );

    Response::success([
        'users'        => $users,
        'audit_logs'   => $auditLogs,
        'current_user' => ['id' => Auth::id(), 'role' => Auth::role()],
    ]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action       = (string) ($input['action'] ?? '');
    $allowedRoles = [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_EXAM_MANAGER, ROLE_COUNSELLOR, ROLE_TEACHER, ROLE_STUDENT];
    $actorRole    = Auth::role();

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
        if ($role === ROLE_SUPER_ADMIN && $actorRole !== ROLE_SUPER_ADMIN) {
            Response::error('Only Super Admin can create a Super Admin user.', 403);
        }

        $exists = Database::fetchOne('SELECT id FROM users WHERE username = ? LIMIT 1', [$username]);
        if ($exists) {
            Response::error('Username already exists.', 409);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $newId = Database::transaction(function () use ($username, $hash, $role) {
            $uid = Database::insert(
                'INSERT INTO users (username, password, created_at) VALUES (?, ?, NOW())',
                [$username, $hash]
            );
            Database::execute(
                'INSERT INTO user_roles (user_id, role, assigned_by) VALUES (?, ?, ?)',
                [(int) $uid, $role, Auth::id()]
            );
            return (int) $uid;
        });

        Auth::logAudit('user.create', 'users', (string) $newId, ['username' => $username, 'role' => $role]);
        Response::success(['id' => $newId], 'Staff user created.', 201);
    }

    $targetId = (int) ($input['user_id'] ?? 0);
    if ($targetId <= 0) {
        Response::error('Invalid user_id.', 422);
    }

    $target = Database::fetchOne(
        "SELECT u.id, u.username, COALESCE(ur.role, 'admin') AS role
         FROM users u
         LEFT JOIN user_roles ur ON ur.user_id = u.id
         WHERE u.id = ? LIMIT 1",
        [$targetId]
    );
    if (!$target) {
        Response::error('User not found.', 404);
    }

    $targetRole = Auth::normalizeRole((string) $target['role']);

    if ($action === 'update_role') {
        $newRole = Auth::normalizeRole((string) ($input['role'] ?? ''));
        if (!in_array($newRole, $allowedRoles, true)) {
            Response::error('Invalid role.', 422);
        }
        if (($targetRole === ROLE_SUPER_ADMIN || $newRole === ROLE_SUPER_ADMIN) && $actorRole !== ROLE_SUPER_ADMIN) {
            Response::error('Only Super Admin can assign or modify a Super Admin account.', 403);
        }

        Database::execute(
            'INSERT INTO user_roles (user_id, role, assigned_by) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE role = VALUES(role), assigned_by = VALUES(assigned_by)',
            [$targetId, $newRole, Auth::id()]
        );
        Auth::logAudit('rbac.role_updated', 'users', (string) $targetId, ['new_role' => $newRole]);
        Response::success([], 'Role updated.');
    }

    if ($action === 'reset_password') {
        $password = (string) ($input['password'] ?? '');
        if (mb_strlen($password) < 6) {
            Response::error('Password must be at least 6 characters.', 422);
        }
        if ($targetRole === ROLE_SUPER_ADMIN && $actorRole !== ROLE_SUPER_ADMIN) {
            Response::error('Only Super Admin can reset a Super Admin password.', 403);
        }
        Database::execute('UPDATE users SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $targetId]);
        Auth::logAudit('user.password_reset', 'users', (string) $targetId);
        Response::success([], 'Password updated.');
    }

    if ($action === 'delete') {
        if ($targetId === Auth::id()) {
            Response::error('You cannot delete your own account.', 422);
        }
        if ($targetRole === ROLE_SUPER_ADMIN && $actorRole !== ROLE_SUPER_ADMIN) {
            Response::error('Only Super Admin can delete a Super Admin account.', 403);
        }
        Database::execute('DELETE FROM users WHERE id = ?', [$targetId]);
        Auth::logAudit('user.delete', 'users', (string) $targetId);
        Response::success([], 'Staff user deleted.');
    }

    Response::error('Unknown action.', 400);
}

Response::error('Method not allowed.', 405);
