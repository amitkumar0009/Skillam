<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_render_header('Users & Role Management', 'users');
?>

<section class="ems-card">
    <div class="ems-card-header">
        <h2 class="ems-card-title">Staff Accounts & RBAC Roles</h2>
        <button type="button" id="btnAddUser" class="btn btn-primary btn-sm">
            <i class="fas fa-user-plus"></i> Create Staff User
        </button>
    </div>

    <div class="ems-table-wrap">
        <table class="ems-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Current Role</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="usersBody">
                <tr><td colspan="5">Loading staff users...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<section class="ems-card">
    <div class="ems-card-header">
        <h2 class="ems-card-title">Recent Security & Audit Logs</h2>
    </div>
    <div class="ems-table-wrap">
        <table class="ems-table">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>User ID</th>
                    <th>Role</th>
                    <th>Action</th>
                    <th>Entity</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody id="auditBody">
                <tr><td colspan="6">Loading audit logs...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<div id="userDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3>Create Staff Account</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('userDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <form id="createUserForm">
                <div class="form-group">
                    <label class="form-label" for="uName">Username *</label>
                    <input type="text" id="uName" class="form-control" minlength="3" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="uPass">Password *</label>
                    <input type="password" id="uPass" class="form-control" minlength="6" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="uRole">RBAC Role *</label>
                    <select id="uRole" class="form-select">
                        <option value="admin">Administrator</option>
                        <option value="counsellor">Counsellor</option>
                        <option value="teacher">Teacher</option>
                        <option value="exam_manager">Exam Manager</option>
                        <?php if (Auth::role() === ROLE_SUPER_ADMIN): ?>
                            <option value="super_admin">Super Admin</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div style="display:flex;gap:0.5rem;justify-content:flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="AdminEMS.closeDrawer('userDrawer')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const API = '<?= Response::e(BASE_URL . '/api/admin/users.php') ?>';
    const isSuperAdmin = <?= Auth::role() === ROLE_SUPER_ADMIN ? 'true' : 'false' ?>;
    const myId = <?= (int) (Auth::id() ?? 0) ?>;

    async function loadUsers() {
        try {
            const res = await AdminEMS.api(API);
            const users = res.data.users || [];
            const logs = res.data.audit_logs || [];

            const roles = [
                { v: 'super_admin', l: 'Super Admin' },
                { v: 'admin', l: 'Administrator' },
                { v: 'exam_manager', l: 'Exam Manager' },
                { v: 'counsellor', l: 'Counsellor' },
                { v: 'teacher', l: 'Teacher' },
                { v: 'student', l: 'Student' },
            ];

            document.getElementById('usersBody').innerHTML = users.map(u => {
                const locked = (u.role === 'super_admin' && !isSuperAdmin);
                const opts = roles
                    .filter(r => r.v !== 'super_admin' || isSuperAdmin || u.role === 'super_admin')
                    .map(r => `<option value="${r.v}" ${u.role === r.v ? 'selected' : ''}>${r.l}</option>`).join('');

                return `
                    <tr>
                        <td>#${u.id}</td>
                        <td><strong>${AdminEMS.esc(u.username)}</strong> ${Number(u.id) === myId ? '<span class="badge-pill badge-gold">You</span>' : ''}</td>
                        <td>
                            <select class="form-select" style="min-width:150px;" ${locked ? 'disabled' : ''} onchange="updateRole(${u.id}, this.value)">
                                ${opts}
                            </select>
                        </td>
                        <td>${AdminEMS.esc((u.created_at || '').slice(0, 10))}</td>
                        <td style="white-space:nowrap;">
                            <button type="button" class="btn btn-secondary btn-sm" ${locked ? 'disabled' : ''} onclick="resetPass(${u.id})">Reset PW</button>
                            <button type="button" class="btn btn-danger btn-sm" ${locked || Number(u.id) === myId ? 'disabled' : ''} onclick="deleteUser(${u.id})"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                `;
            }).join('');

            document.getElementById('auditBody').innerHTML = logs.map(l => `
                <tr>
                    <td>${AdminEMS.esc(l.created_at)}</td>
                    <td>${l.user_id ?? '—'}</td>
                    <td><span class="badge-pill badge-neutral">${AdminEMS.esc(l.user_role || '—')}</span></td>
                    <td><code>${AdminEMS.esc(l.action)}</code></td>
                    <td>${AdminEMS.esc((l.entity_type || '') + ' ' + (l.entity_id || ''))}</td>
                    <td>${AdminEMS.esc(l.ip_address || '—')}</td>
                </tr>
            `).join('');
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    }

    window.updateRole = async (userId, role) => {
        try {
            await AdminEMS.api(API, { method: 'POST', body: { action: 'update_role', user_id: userId, role } });
            AdminEMS.toast('Role updated', 'success');
            loadUsers();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
            loadUsers();
        }
    };

    window.resetPass = async (userId) => {
        const pw = prompt('Enter new password (min 6 characters):');
        if (!pw) return;
        try {
            await AdminEMS.api(API, { method: 'POST', body: { action: 'reset_password', user_id: userId, password: pw } });
            AdminEMS.toast('Password updated', 'success');
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    };

    window.deleteUser = async (userId) => {
        if (!confirm('Delete this staff account?')) return;
        try {
            await AdminEMS.api(API, { method: 'POST', body: { action: 'delete', user_id: userId } });
            AdminEMS.toast('User deleted', 'success');
            loadUsers();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    };

    document.getElementById('btnAddUser').addEventListener('click', () => {
        document.getElementById('createUserForm').reset();
        AdminEMS.openDrawer('userDrawer');
    });

    document.getElementById('createUserForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await AdminEMS.api(API, {
                method: 'POST',
                body: {
                    action: 'create',
                    username: document.getElementById('uName').value,
                    password: document.getElementById('uPass').value,
                    role: document.getElementById('uRole').value,
                }
            });
            AdminEMS.toast('Staff user created', 'success');
            AdminEMS.closeDrawer('userDrawer');
            loadUsers();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    loadUsers();
});
</script>

<?php admin_render_footer(); ?>
