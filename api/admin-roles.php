<?php
/**
 * Admin RBAC Role Management API
 * Restricted to super_admin and admin.
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

Auth::requireApiAuth([ROLE_SUPER_ADMIN, ROLE_ADMIN]);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = Database::fetchAll(
        'SELECT u.id, u.username, u.created_at, COALESCE(ur.role, "admin") AS role
         FROM users u
         LEFT JOIN user_roles ur ON ur.user_id = u.id
         ORDER BY u.id ASC',
        [],
        'admission'
    );
    Response::success(['users' => $rows]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $targetUserId = (int) ($input['user_id'] ?? 0);
    $newRole      = Auth::normalizeRole((string) ($input['role'] ?? ''));
    $allowedRoles = [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_COUNSELLOR, ROLE_TEACHER, ROLE_EXAM_MANAGER, ROLE_STUDENT];

    if ($targetUserId <= 0 || !in_array($newRole, $allowedRoles, true)) {
        Response::error('Invalid user_id or role.', 422);
    }

    if ($newRole === ROLE_SUPER_ADMIN && Auth::role() !== ROLE_SUPER_ADMIN) {
        Response::error('Only super_admin can assign the super_admin role.', 403);
    }

    $exists = Database::fetchOne('SELECT id FROM users WHERE id = ? LIMIT 1', [$targetUserId], 'admission');
    if (!$exists) {
        Response::error('Staff user not found.', 404);
    }

    Database::execute(
        'INSERT INTO user_roles (user_id, role, assigned_by)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE role = VALUES(role), assigned_by = VALUES(assigned_by)',
        [$targetUserId, $newRole, Auth::id()],
        'admission'
    );

    Auth::logAudit('rbac.role_updated', 'staff', (string) $targetUserId, ['new_role' => $newRole]);
    Response::success(['user_id' => $targetUserId, 'role' => $newRole], 'Role updated.');
}

Response::error('Method not allowed.', 405);
