<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_render_header('Courses & Batches', 'courses');
?>

<section class="ems-card">
    <div class="ems-card-header">
        <h2 class="ems-card-title">Courses Catalog</h2>
        <button type="button" id="btnAddCourse" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Add Course
        </button>
    </div>
    <div class="ems-table-wrap">
        <table class="ems-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Course Title</th>
                    <th>Category</th>
                    <th>Duration</th>
                    <th>Fees (₹)</th>
                    <th>Batches</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="coursesBody">
                <tr><td colspan="8">Loading courses...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<section class="ems-card">
    <div class="ems-card-header">
        <h2 class="ems-card-title">Batches & Schedules</h2>
        <button type="button" id="btnAddBatch" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Add Batch
        </button>
    </div>
    <div class="ems-table-wrap">
        <table class="ems-table">
            <thead>
                <tr>
                    <th>Batch Code</th>
                    <th>Batch Name</th>
                    <th>Course</th>
                    <th>Trainer</th>
                    <th>Schedule</th>
                    <th>Capacity</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="batchesBody">
                <tr><td colspan="8">Loading batches...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<!-- Course Drawer -->
<div id="courseDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3 id="courseDrawerTitle">Course Details</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('courseDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <form id="courseForm">
                <input type="hidden" id="cId" value="0">
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="cCode">Course Code *</label>
                        <input type="text" id="cCode" class="form-control" required placeholder="e.g. aviation">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="cCategory">Category</label>
                        <input type="text" id="cCategory" class="form-control" value="General">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="cTitle">Course Title *</label>
                    <input type="text" id="cTitle" class="form-control" required>
                </div>
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="cDuration">Duration</label>
                        <input type="text" id="cDuration" class="form-control" placeholder="e.g. 6 Months">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="cFees">Fees (₹)</label>
                        <input type="number" step="0.01" id="cFees" class="form-control" value="0">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="cEligibility">Eligibility</label>
                    <input type="text" id="cEligibility" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label" for="cCurriculum">Curriculum (One module per line)</label>
                    <textarea id="cCurriculum" class="form-textarea"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" for="cDesc">Description</label>
                    <textarea id="cDesc" class="form-textarea"></textarea>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" id="cActive" checked> Active Course</label>
                </div>
                <div style="display:flex;gap:0.5rem;justify-content:flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="AdminEMS.closeDrawer('courseDrawer')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Course</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Batch Drawer -->
<div id="batchDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3 id="batchDrawerTitle">Batch Details</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('batchDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <form id="batchForm">
                <input type="hidden" id="bId" value="0">
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="bCode">Batch Code *</label>
                        <input type="text" id="bCode" class="form-control" required placeholder="e.g. AVN-2026-M1">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="bCourse">Course *</label>
                        <select id="bCourse" class="form-select" required></select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="bName">Batch Name *</label>
                    <input type="text" id="bName" class="form-control" required>
                </div>
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="bFaculty">Assigned Trainer</label>
                        <select id="bFaculty" class="form-select"></select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="bCapacity">Capacity</label>
                        <input type="number" id="bCapacity" class="form-control" value="30" min="1">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="bStart">Start Date</label>
                        <input type="date" id="bStart" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="bEnd">End Date</label>
                        <input type="date" id="bEnd" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="bSchedule">Schedule</label>
                    <input type="text" id="bSchedule" class="form-control" placeholder="e.g. Mon-Fri, 10:00 AM - 12:00 PM">
                </div>
                <div class="form-group">
                    <label class="form-label" for="bStatus">Status</label>
                    <select id="bStatus" class="form-select">
                        <option value="upcoming">Upcoming</option>
                        <option value="active" selected>Active</option>
                        <option value="completed">Completed</option>
                        <option value="archived">Archived</option>
                    </select>
                </div>
                <div style="display:flex;gap:0.5rem;justify-content:flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="AdminEMS.closeDrawer('batchDrawer')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Batch</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const C_API = '<?= Response::e(BASE_URL . '/api/admin/courses.php') ?>';
    const B_API = '<?= Response::e(BASE_URL . '/api/admin/batches.php') ?>';
    const F_API = '<?= Response::e(BASE_URL . '/api/admin/faculty.php') ?>';

    let coursesData = [];
    let batchesData = [];
    let facultyData = [];

    async function loadAll() {
        try {
            const [cRes, bRes, fRes] = await Promise.all([
                AdminEMS.api(C_API),
                AdminEMS.api(B_API),
                AdminEMS.api(F_API),
            ]);
            coursesData = cRes.data.courses;
            batchesData = bRes.data.batches;
            facultyData = fRes.data.faculty;

            document.getElementById('coursesBody').innerHTML = coursesData.length ? coursesData.map(c => `
                <tr>
                    <td><code>${AdminEMS.esc(c.course_code)}</code></td>
                    <td><strong>${AdminEMS.esc(c.title)}</strong></td>
                    <td>${AdminEMS.esc(c.category)}</td>
                    <td>${AdminEMS.esc(c.duration || '—')}</td>
                    <td>${Number(c.fees || 0).toFixed(2)}</td>
                    <td>${c.batch_count}</td>
                    <td><span class="badge-pill ${Number(c.is_active) ? 'badge-success' : 'badge-neutral'}">${Number(c.is_active) ? 'Active' : 'Inactive'}</span></td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="editCourse(${c.id})">Edit</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteCourse(${c.id})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `).join('') : '<tr><td colspan="8">No courses found.</td></tr>';

            document.getElementById('batchesBody').innerHTML = batchesData.length ? batchesData.map(b => `
                <tr>
                    <td><code>${AdminEMS.esc(b.batch_code)}</code></td>
                    <td><strong>${AdminEMS.esc(b.batch_name)}</strong></td>
                    <td>${AdminEMS.esc(b.course_title || b.course_code)}</td>
                    <td>${AdminEMS.esc(b.trainer_name || 'Unassigned')}</td>
                    <td>${AdminEMS.esc(b.schedule_text || '—')}</td>
                    <td>${b.enrolled_count} / ${b.capacity}</td>
                    <td><span class="badge-pill badge-wine">${AdminEMS.esc(b.status)}</span></td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="editBatch(${b.id})">Edit</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteBatch(${b.id})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `).join('') : '<tr><td colspan="8">No batches created yet.</td></tr>';

            document.getElementById('bCourse').innerHTML = coursesData.map(c =>
                `<option value="${AdminEMS.esc(c.course_code)}">${AdminEMS.esc(c.title)}</option>`
            ).join('');
            document.getElementById('bFaculty').innerHTML = '<option value="">Unassigned</option>' +
                facultyData.map(f => `<option value="${f.id}">${AdminEMS.esc(f.full_name)}</option>`).join('');
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    }

    window.editCourse = (id) => {
        const c = coursesData.find(x => Number(x.id) === id);
        if (!c) return;
        document.getElementById('courseDrawerTitle').textContent = `Edit Course: ${c.title}`;
        document.getElementById('cId').value = c.id;
        document.getElementById('cCode').value = c.course_code;
        document.getElementById('cCategory').value = c.category;
        document.getElementById('cTitle').value = c.title;
        document.getElementById('cDuration').value = c.duration || '';
        document.getElementById('cFees').value = c.fees || 0;
        document.getElementById('cEligibility').value = c.eligibility || '';
        document.getElementById('cCurriculum').value = c.curriculum || '';
        document.getElementById('cDesc').value = c.description || '';
        document.getElementById('cActive').checked = Number(c.is_active) === 1;
        AdminEMS.openDrawer('courseDrawer');
    };

    window.deleteCourse = async (id) => {
        if (!confirm('Delete this course?')) return;
        await AdminEMS.api(C_API, { method: 'POST', body: { action: 'delete', id } });
        AdminEMS.toast('Course deleted', 'success');
        loadAll();
    };

    window.editBatch = (id) => {
        const b = batchesData.find(x => Number(x.id) === id);
        if (!b) return;
        document.getElementById('batchDrawerTitle').textContent = `Edit Batch: ${b.batch_code}`;
        document.getElementById('bId').value = b.id;
        document.getElementById('bCode').value = b.batch_code;
        document.getElementById('bCourse').value = b.course_code;
        document.getElementById('bName').value = b.batch_name;
        document.getElementById('bFaculty').value = b.faculty_id || '';
        document.getElementById('bCapacity').value = b.capacity || 30;
        document.getElementById('bStart').value = b.start_date || '';
        document.getElementById('bEnd').value = b.end_date || '';
        document.getElementById('bSchedule').value = b.schedule_text || '';
        document.getElementById('bStatus').value = b.status || 'active';
        AdminEMS.openDrawer('batchDrawer');
    };

    window.deleteBatch = async (id) => {
        if (!confirm('Delete this batch?')) return;
        await AdminEMS.api(B_API, { method: 'POST', body: { action: 'delete', id } });
        AdminEMS.toast('Batch deleted', 'success');
        loadAll();
    };

    document.getElementById('btnAddCourse').addEventListener('click', () => {
        document.getElementById('courseForm').reset();
        document.getElementById('cId').value = '0';
        document.getElementById('cActive').checked = true;
        document.getElementById('courseDrawerTitle').textContent = 'Add Course';
        AdminEMS.openDrawer('courseDrawer');
    });

    document.getElementById('btnAddBatch').addEventListener('click', () => {
        document.getElementById('batchForm').reset();
        document.getElementById('bId').value = '0';
        document.getElementById('batchDrawerTitle').textContent = 'Add Batch';
        AdminEMS.openDrawer('batchDrawer');
    });

    document.getElementById('courseForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await AdminEMS.api(C_API, {
                method: 'POST',
                body: {
                    id: Number(document.getElementById('cId').value),
                    course_code: document.getElementById('cCode').value,
                    category: document.getElementById('cCategory').value,
                    title: document.getElementById('cTitle').value,
                    duration: document.getElementById('cDuration').value,
                    fees: document.getElementById('cFees').value,
                    eligibility: document.getElementById('cEligibility').value,
                    curriculum: document.getElementById('cCurriculum').value,
                    description: document.getElementById('cDesc').value,
                    is_active: document.getElementById('cActive').checked ? 1 : 0,
                }
            });
            AdminEMS.toast('Course saved', 'success');
            AdminEMS.closeDrawer('courseDrawer');
            loadAll();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    document.getElementById('batchForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await AdminEMS.api(B_API, {
                method: 'POST',
                body: {
                    id: Number(document.getElementById('bId').value),
                    batch_code: document.getElementById('bCode').value,
                    course_code: document.getElementById('bCourse').value,
                    batch_name: document.getElementById('bName').value,
                    faculty_id: document.getElementById('bFaculty').value,
                    capacity: document.getElementById('bCapacity').value,
                    start_date: document.getElementById('bStart').value,
                    end_date: document.getElementById('bEnd').value,
                    schedule_text: document.getElementById('bSchedule').value,
                    status: document.getElementById('bStatus').value,
                }
            });
            AdminEMS.toast('Batch saved', 'success');
            AdminEMS.closeDrawer('batchDrawer');
            loadAll();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    loadAll();
});
</script>

<?php admin_render_footer(); ?>
