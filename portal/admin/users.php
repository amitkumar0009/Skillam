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
                    <th>Name</th>
                    <th>Current Role</th>
                    <th>Created By</th>
                    <th>Last Updated By</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="usersBody">
                <tr><td colspan="7">Loading staff users...</td></tr>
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
                    <label class="form-label" for="uFirstName">First Name *</label>
                    <input type="text" id="uFirstName" class="form-control" minlength="2" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="uLastName">Last Name</label>
                    <input type="text" id="uLastName" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label" for="uPass">Password *</label>
                    <input type="password" id="uPass" class="form-control" minlength="6" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="uRole">RBAC Role *</label>
                    <select id="uRole" class="form-select">
                        <option value="admin">Administrator</option>
                        <option value="employee">Employee</option>
                        <option value="student">Student</option>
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
    const myId = <?= (int) (Auth::id() ?? 0) ?>;

    async function loadUsers() {
        try {
            const res = await AdminEMS.api(API);
            const users = res.data.users || [];

            const roles = [
                { v: 'admin', l: 'Administrator' },
                { v: 'employee', l: 'Employee' },
                { v: 'student', l: 'Student' },
            ];

            document.getElementById('usersBody').innerHTML = users.map(u => {
                const opts = roles
                    .map(r => `<option value="${r.v}" ${u.role === r.v ? 'selected' : ''}>${r.l}</option>`).join('');
                const createdBy = u.created_by_name ? AdminEMS.esc(u.created_by_name) : (u.created_by ? `#${u.created_by}` : '—');
                const updatedBy = u.updated_by_name ? AdminEMS.esc(u.updated_by_name) : (u.updated_by ? `#${u.updated_by}` : '—');

                return `
                    <tr>
                        <td>#${u.id}</td>
                        <td><strong>${AdminEMS.esc(u.username)}</strong> ${Number(u.id) === myId ? '<span class="badge-pill badge-gold">You</span>' : ''}</td>
                        <td>
                            <select class="form-select" style="min-width:150px;" onchange="updateRole(${u.id}, this.value)">
                                ${opts}
                            </select>
                        </td>
                        <td>${createdBy}</td>
                        <td>${updatedBy}</td>
                        <td>${AdminEMS.esc((u.created_at || '').slice(0, 10))}</td>
                        <td style="white-space:nowrap;">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="resetPass(${u.id})">Reset PW</button>
                            <button type="button" class="btn btn-danger btn-sm" ${Number(u.id) === myId ? 'disabled' : ''} onclick="deleteUser(${u.id})"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                `;
            }).join('');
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
                    first_name: document.getElementById('uFirstName').value,
                    last_name: document.getElementById('uLastName').value,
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
