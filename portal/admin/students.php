<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_render_header('Student Management', 'students');
?>

<section class="ems-card">
    <div class="ems-card-header">
        <h2 class="ems-card-title">Student Directory</h2>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <button type="button" id="btnExportCsv" class="btn btn-secondary btn-sm">
                <i class="fas fa-file-csv"></i> Export CSV
            </button>
            <button type="button" id="btnExportExcel" class="btn btn-secondary btn-sm">
                <i class="fas fa-file-excel"></i> Export Excel
            </button>
            <button type="button" id="btnAddStudent" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Add Student
            </button>
        </div>
    </div>

    <div class="ems-toolbar">
        <input type="search" id="fQuery" class="form-control" placeholder="Search U-Card, name, phone, email...">
        <select id="fCourse" class="form-select"><option value="">All Courses</option></select>
        <select id="fTiming" class="form-select"><option value="">All Batch Timings</option></select>
        <select id="fValidation" class="form-select"><option value="">All LMC Status</option></select>
        <button type="button" id="btnFilter" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Search</button>
    </div>

    <div class="ems-table-wrap">
        <table class="ems-table">
            <thead>
                <tr>
                    <th>U-Card</th>
                    <th>Student</th>
                    <th>Phone</th>
                    <th>Course</th>
                    <th>Joining Date</th>
                    <th>Batch Timing</th>
                    <th>LMC Validation</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="studentsBody">
                <tr><td colspan="8">Loading students...</td></tr>
            </tbody>
        </table>
    </div>

    <div class="ems-pagination">
        <span id="pageInfo">—</span>
        <div style="display:flex;gap:0.5rem;">
            <button type="button" id="prevPage" class="btn btn-secondary btn-sm">Prev</button>
            <button type="button" id="nextPage" class="btn btn-secondary btn-sm">Next</button>
        </div>
    </div>
</section>

<!-- Student Add / Edit / View Drawer -->
<div id="studentDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true" aria-labelledby="drawerTitle">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3 id="drawerTitle">Student Details</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('studentDrawer')" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="ems-drawer-body">
            <form id="studentForm">
                <input type="hidden" id="sId" value="0">
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="sUCard">U-Card</label>
                        <input type="text" id="sUCard" class="form-control" placeholder="Auto-generated if blank">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sStaffId">Staff / Centre ID</label>
                        <input type="text" id="sStaffId" class="form-control" value="001">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sFName">First Name *</label>
                        <input type="text" id="sFName" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sLName">Last Name</label>
                        <input type="text" id="sLName" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sFather">Father's Name</label>
                        <input type="text" id="sFather" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sPhone">Phone *</label>
                        <input type="text" id="sPhone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sEmail">Email</label>
                        <input type="email" id="sEmail" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sDob">Date of Birth</label>
                        <input type="date" id="sDob" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sGender">Gender</label>
                        <select id="sGender" class="form-select">
                            <option value="">Select</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sCourse">Course</label>
                        <input type="text" id="sCourse" class="form-control" placeholder="e.g. Aviation, English, Computer">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sJoiningDate">Joining Date</label>
                        <input type="text" id="sJoiningDate" class="form-control" placeholder="YYYY-MM-DD">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sBatchTiming">Batch Timing</label>
                        <input type="text" id="sBatchTiming" class="form-control" placeholder="e.g. 5 TO 7">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sLmcValidation">LMC Validation</label>
                        <select id="sLmcValidation" class="form-select">
                            <option value="Approved">Approved</option>
                            <option value="Pending">Pending</option>
                            <option value="Rejected">Rejected</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sLmcStartDate">LMC Start Date</label>
                        <input type="date" id="sLmcStartDate" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sLmcEndDate">LMC End Date</label>
                        <input type="date" id="sLmcEndDate" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sState">State</label>
                        <input type="text" id="sState" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="sVillage">Address</label>
                    <input type="text" id="sVillage" class="form-control">
                </div>
                <div style="display:flex;gap:0.5rem;justify-content:flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="AdminEMS.closeDrawer('studentDrawer')">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Student</button>
                </div>
            </form>

            <!-- Batch Assignment & Documents (visible when editing existing student) -->
            <div id="studentExtra" style="display:none;margin-top:1.5rem;border-top:1px solid var(--color-border);padding-top:1.25rem;">
                <h4 style="margin-bottom:0.5rem;">Batch Assignments</h4>
                <div style="display:flex;gap:0.5rem;margin-bottom:0.75rem;">
                    <select id="assignBatchSelect" class="form-select"></select>
                    <button type="button" id="btnAssignBatch" class="btn btn-primary btn-sm">Assign</button>
                </div>
                <ul id="studentBatchesList" style="list-style:none;padding:0;margin:0 0 1.25rem;display:flex;flex-direction:column;gap:0.4rem;"></ul>

                <h4 style="margin-bottom:0.5rem;">Student Documents</h4>
                <form id="docUploadForm" style="display:flex;flex-direction:column;gap:0.5rem;margin-bottom:0.75rem;">
                    <input type="text" id="docTitle" class="form-control" placeholder="Document Title (e.g. Aadhaar / Marksheet)" required>
                    <div style="display:flex;gap:0.5rem;">
                        <select id="docType" class="form-select" style="max-width:150px;">
                            <option value="id_proof">ID Proof</option>
                            <option value="certificate">Certificate</option>
                            <option value="photo">Photo</option>
                            <option value="other">Other</option>
                        </select>
                        <input type="file" id="docFile" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-upload"></i> Upload Document</button>
                </form>
                <ul id="studentDocsList" style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:0.4rem;"></ul>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const API = '<?= Response::e(BASE_URL . '/api/admin/students.php') ?>';
    const DOC_API = '<?= Response::e(BASE_URL . '/api/admin/student-documents.php') ?>';
    const BATCH_API = '<?= Response::e(BASE_URL . '/api/admin/batches.php') ?>';
    let page = 1;
    let totalPages = 1;
    let filtersLoaded = false;

    function currentFilterParams() {
        const p = new URLSearchParams();
        const q = document.getElementById('fQuery').value.trim();
        const course = document.getElementById('fCourse').value;
        const timing = document.getElementById('fTiming').value;
        const validation = document.getElementById('fValidation').value;
        if (q) p.set('q', q);
        if (course) p.set('course', course);
        if (timing) p.set('timing', timing);
        if (validation) p.set('validation', validation);
        return p;
    }

    async function loadStudents() {
        const p = currentFilterParams();
        p.set('page', String(page));
        p.set('limit', '20');

        try {
            const res = await AdminEMS.api(`${API}?${p.toString()}`);
            const { students, pagination, filters } = res.data;

            if (!filtersLoaded) {
                const fillSelect = (id, items, label) => {
                    const sel = document.getElementById(id);
                    sel.innerHTML = `<option value="">${label}</option>` +
                        items.map(v => `<option value="${AdminEMS.esc(v)}">${AdminEMS.esc(v)}</option>`).join('');
                };
                fillSelect('fCourse', filters.courses, 'All Courses');
                fillSelect('fTiming', filters.timings, 'All Batch Timings');
                fillSelect('fValidation', filters.validations, 'All LMC Status');
                filtersLoaded = true;
            }

            totalPages = Math.max(1, pagination.pages);
            document.getElementById('pageInfo').textContent =
                `Page ${pagination.page} of ${totalPages} (${pagination.total} total students)`;
            document.getElementById('prevPage').disabled = page <= 1;
            document.getElementById('nextPage').disabled = page >= totalPages;

            const tbody = document.getElementById('studentsBody');
            if (!students.length) {
                tbody.innerHTML = '<tr><td colspan="8">No matching students found.</td></tr>';
                return;
            }

            tbody.innerHTML = students.map(s => {
                const val = s.lmc_validation || 'Approved';
                const badgeCls = val === 'Approved' ? 'badge-success' : (val === 'Rejected' ? 'badge-danger' : 'badge-warning');
                return `
                    <tr>
                        <td><code>${AdminEMS.esc(s.u_card)}</code></td>
                        <td><strong>${AdminEMS.esc((s.u_f_name || '') + ' ' + (s.u_l_name || ''))}</strong></td>
                        <td>${AdminEMS.esc(s.u_phone || '—')}</td>
                        <td>${AdminEMS.esc(s.u_course || '—')}</td>
                        <td>${AdminEMS.esc(s.joining_date || '—')}</td>
                        <td>${AdminEMS.esc(s.batch_timing || '—')}</td>
                        <td><span class="badge-pill ${badgeCls}">${AdminEMS.esc(val)}</span></td>
                        <td style="white-space:nowrap;">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="editStudent(${s.id})">
                                <i class="fas fa-pen"></i> View / Edit
                            </button>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="resetStudentPass(${s.id})" title="Reset Password">
                                <i class="fas fa-key"></i>
                            </button>
                            <button type="button" class="btn btn-danger btn-sm" onclick="deleteStudent(${s.id})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    }

    async function loadBatchOptions() {
        const res = await AdminEMS.api(BATCH_API);
        const sel = document.getElementById('assignBatchSelect');
        sel.innerHTML = '<option value="">Select batch to assign...</option>' +
            res.data.batches.map(b => `<option value="${b.id}">${AdminEMS.esc(b.batch_code + ' - ' + b.batch_name)}</option>`).join('');
    }

    window.editStudent = async (id) => {
        try {
            const res = await AdminEMS.api(`${API}?id=${id}`);
            const s = res.data.student;
            document.getElementById('drawerTitle').textContent = `Student: ${s.u_f_name} ${s.u_l_name || ''} (${s.u_card})`;
            document.getElementById('sId').value = s.id;
            document.getElementById('sUCard').value = s.u_card || '';
            document.getElementById('sStaffId').value = s.staff_id || '001';
            document.getElementById('sFName').value = s.u_f_name || '';
            document.getElementById('sLName').value = s.u_l_name || '';
            document.getElementById('sFather').value = s.u_father || '';
            document.getElementById('sPhone').value = s.u_phone || '';
            document.getElementById('sEmail').value = s.u_email || '';
            document.getElementById('sDob').value = s.u_birthday || '';
            document.getElementById('sGender').value = s.u_gender || '';
            document.getElementById('sCourse').value = s.u_course || '';
            document.getElementById('sJoiningDate').value = s.u_aadhar || '';
            document.getElementById('sBatchTiming').value = s.u_mother || '';
            document.getElementById('sLmcValidation').value = s.lmc_validation || s.u_family || 'Approved';
            document.getElementById('sLmcStartDate').value = s.lmc_start_date || '';
            document.getElementById('sLmcEndDate').value = s.lmc_end_date || '';
            document.getElementById('sState').value = s.u_state || '';
            document.getElementById('sVillage').value = s.u_village || '';

            document.getElementById('studentExtra').style.display = 'block';
            await loadBatchOptions();
            renderStudentExtras(res.data.batches, res.data.documents);
            AdminEMS.openDrawer('studentDrawer');
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    };

    function renderStudentExtras(batches, docs) {
        const bList = document.getElementById('studentBatchesList');
        bList.innerHTML = batches.length ? batches.map(b => `
            <li style="display:flex;justify-content:space-between;align-items:center;background:#fff;padding:0.5rem 0.75rem;border:1px solid var(--color-border);border-radius:8px;">
                <span><strong>${AdminEMS.esc(b.batch_code)}</strong> — ${AdminEMS.esc(b.batch_name)}</span>
                <button type="button" class="btn btn-danger btn-sm" onclick="removeBatch(${b.enrollment_id})">Remove</button>
            </li>
        `).join('') : '<li style="color:var(--color-text-muted);font-size:var(--text-sm);">No batches assigned.</li>';

        const dList = document.getElementById('studentDocsList');
        dList.innerHTML = docs.length ? docs.map(d => `
            <li style="display:flex;justify-content:space-between;align-items:center;background:#fff;padding:0.5rem 0.75rem;border:1px solid var(--color-border);border-radius:8px;">
                <a href="${DOC_API}?download=${d.id}" target="_blank">${AdminEMS.esc(d.doc_title)} (${AdminEMS.esc(d.doc_type)})</a>
                <button type="button" class="btn btn-danger btn-sm" onclick="deleteDoc(${d.id})">Delete</button>
            </li>
        `).join('') : '<li style="color:var(--color-text-muted);font-size:var(--text-sm);">No documents uploaded.</li>';
    }

    window.removeBatch = async (enrollmentId) => {
        await AdminEMS.api(API, { method: 'POST', body: { action: 'remove_batch', enrollment_id: enrollmentId } });
        AdminEMS.toast('Batch removed', 'success');
        window.editStudent(Number(document.getElementById('sId').value));
    };

    window.deleteDoc = async (docId) => {
        await AdminEMS.api(DOC_API, { method: 'POST', body: { action: 'delete', id: docId } });
        AdminEMS.toast('Document deleted', 'success');
        window.editStudent(Number(document.getElementById('sId').value));
    };

    window.deleteStudent = async (id) => {
        if (!confirm('Delete this student record?')) return;
        try {
            await AdminEMS.api(API, { method: 'POST', body: { action: 'delete', id } });
            AdminEMS.toast('Student deleted', 'success');
            loadStudents();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    };

    document.getElementById('btnAddStudent').addEventListener('click', () => {
        document.getElementById('studentForm').reset();
        document.getElementById('sId').value = '0';
        document.getElementById('sStaffId').value = '001';
        document.getElementById('sJoiningDate').value = new Date().toISOString().slice(0, 10);
        document.getElementById('drawerTitle').textContent = 'Add New Student';
        document.getElementById('studentExtra').style.display = 'none';
        AdminEMS.openDrawer('studentDrawer');
    });

    window.resetStudentPass = async (studentId) => {
        const pw = prompt('Enter new password for this student (min 6 characters):');
        if (!pw) return;
        try {
            await AdminEMS.api(API, { method: 'POST', body: { action: 'reset_password', id: studentId, password: pw } });
            AdminEMS.toast('Student password updated', 'success');
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    };

    document.getElementById('studentForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = Number(document.getElementById('sId').value);
        const payload = {
            action: id > 0 ? 'update' : 'create',
            id,
            u_card: document.getElementById('sUCard').value,
            staff_id: document.getElementById('sStaffId').value,
            u_f_name: document.getElementById('sFName').value,
            u_l_name: document.getElementById('sLName').value,
            u_father: document.getElementById('sFather').value,
            u_phone: document.getElementById('sPhone').value,
            u_email: document.getElementById('sEmail').value,
            u_birthday: document.getElementById('sDob').value,
            u_gender: document.getElementById('sGender').value,
            u_course: document.getElementById('sCourse').value,
            u_aadhar: document.getElementById('sJoiningDate').value,
            u_mother: document.getElementById('sBatchTiming').value,
            lmc_validation: document.getElementById('sLmcValidation').value,
            lmc_start_date: document.getElementById('sLmcStartDate').value,
            lmc_end_date: document.getElementById('sLmcEndDate').value,
            u_state: document.getElementById('sState').value,
            u_village: document.getElementById('sVillage').value,
        };
        try {
            const res = await AdminEMS.api(API, { method: 'POST', body: payload });
            AdminEMS.toast(res.message, 'success');
            AdminEMS.closeDrawer('studentDrawer');
            loadStudents();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    document.getElementById('btnAssignBatch').addEventListener('click', async () => {
        const studentId = Number(document.getElementById('sId').value);
        const batchId = Number(document.getElementById('assignBatchSelect').value);
        if (!batchId) return;
        try {
            await AdminEMS.api(API, { method: 'POST', body: { action: 'assign_batch', student_id: studentId, batch_id: batchId } });
            AdminEMS.toast('Batch assigned', 'success');
            window.editStudent(studentId);
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    document.getElementById('docUploadForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const studentId = Number(document.getElementById('sId').value);
        const fd = new FormData();
        fd.append('student_id', String(studentId));
        fd.append('doc_title', document.getElementById('docTitle').value);
        fd.append('doc_type', document.getElementById('docType').value);
        fd.append('file', document.getElementById('docFile').files[0]);
        try {
            await AdminEMS.api(DOC_API, { method: 'POST', body: fd });
            AdminEMS.toast('Document uploaded', 'success');
            document.getElementById('docUploadForm').reset();
            window.editStudent(studentId);
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    document.getElementById('btnFilter').addEventListener('click', () => { page = 1; loadStudents(); });
    document.getElementById('prevPage').addEventListener('click', () => { if (page > 1) { page--; loadStudents(); } });
    document.getElementById('nextPage').addEventListener('click', () => { if (page < totalPages) { page++; loadStudents(); } });

    document.getElementById('btnExportCsv').addEventListener('click', () => {
        const p = currentFilterParams();
        p.set('action', 'export');
        p.set('format', 'csv');
        window.location.href = `${API}?${p.toString()}`;
    });
    document.getElementById('btnExportExcel').addEventListener('click', () => {
        const p = currentFilterParams();
        p.set('action', 'export');
        p.set('format', 'excel');
        window.location.href = `${API}?${p.toString()}`;
    });

    loadStudents();
});
</script>

<?php admin_render_footer(); ?>
