<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_render_header('Testimonials Management', 'testimonials');
?>

<style>
.testi-fixed-tabs {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 0.85rem;
    margin-bottom: 1.25rem;
}
.testi-fixed-tab {
    border: 2px solid #e5dcd3;
    border-radius: 12px;
    background: #fff;
    padding: 0.95rem 1rem;
    text-align: left;
    cursor: pointer;
    transition: all 0.18s ease;
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
}
.testi-fixed-tab:hover {
    border-color: #7c2d3e;
    box-shadow: 0 4px 14px rgba(74, 21, 37, 0.08);
}
.testi-fixed-tab.is-active {
    border-color: #4a1525;
    background: #fdf8f4;
    box-shadow: 0 6px 18px rgba(74, 21, 37, 0.12);
}
.testi-fixed-tab-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}
.testi-fixed-tab-title {
    font-weight: 700;
    font-size: 0.95rem;
    color: #4a1525;
}
.testi-fixed-tab-meta {
    font-size: 0.78rem;
    color: #6b5e57;
}
.testi-admin-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}
.testi-admin-card {
    border: 1px solid #e5dcd3;
    border-radius: 10px;
    background: #fff;
    display: flex;
    flex-direction: column;
    transition: box-shadow 0.2s ease;
    overflow: hidden;
}
.testi-admin-card:hover {
    box-shadow: 0 6px 18px rgba(74, 21, 37, 0.08);
}
.testi-admin-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.7rem 0.85rem 0;
}
.testi-order-badge {
    background: rgba(74, 21, 37, 0.9);
    color: #fff;
    font-size: 0.74rem;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 999px;
}
.testi-admin-body {
    padding: 0.75rem 0.85rem;
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
    flex: 1;
}
.testi-person {
    display: flex;
    align-items: center;
    gap: 0.7rem;
}
.testi-avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    object-fit: cover;
    border: 1px solid #e5dcd3;
    flex-shrink: 0;
    background: #f5efe8;
}
.testi-avatar-fallback {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: #4a1525;
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.05rem;
    flex-shrink: 0;
}
.testi-name {
    font-weight: 700;
    font-size: 0.95rem;
    color: #4a1525;
}
.testi-role {
    font-size: 0.78rem;
    color: #6b5e57;
}
.testi-quote {
    font-size: 0.86rem;
    color: #3d3530;
    line-height: 1.5;
    margin: 0;
}
.testi-admin-actions {
    display: flex;
    gap: 0.4rem;
    padding: 0.6rem 0.85rem;
    border-top: 1px solid #f0e8df;
    background: #fcfaf7;
}
.testi-admin-actions .btn {
    flex: 1;
}
.testi-section-picker {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 0.5rem;
}
.testi-section-opt {
    border: 1.5px solid #d6c8bc;
    border-radius: 8px;
    padding: 0.55rem 0.6rem;
    background: #fff;
    cursor: pointer;
    font-size: 0.82rem;
    font-weight: 600;
    color: #4a1525;
    text-align: center;
    transition: all 0.15s ease;
}
.testi-section-opt.is-selected {
    border-color: #4a1525;
    background: #4a1525;
    color: #fff;
}
.testi-preview-box {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-top: 0.5rem;
}
.testi-preview-box img {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    object-fit: cover;
    border: 1px solid #ddd;
}
</style>

<!-- 3 Course Sections -->
<div id="sectionsTabs" class="testi-fixed-tabs"></div>

<!-- Main Management Card -->
<section class="ems-card">
    <div class="ems-card-header">
        <div>
            <h2 id="activeSectionHeading" class="ems-card-title">English &amp; Communication</h2>
            <p class="form-hint" style="margin: 0;">Add, edit, reorder, or hide student testimonials shown on this course page.</p>
        </div>
        <button type="button" id="btnAddTestimonial" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Add Testimonial
        </button>
    </div>

    <div id="testimonialsGrid" class="testi-admin-grid">
        <div style="grid-column: 1 / -1; padding: 2rem; text-align: center; color: #6b5e57;">Loading testimonials...</div>
    </div>
</section>

<!-- Add / Edit Testimonial Drawer -->
<div id="testimonialDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true" aria-labelledby="testimonialDrawerTitle">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3 id="testimonialDrawerTitle">Add Testimonial</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('testimonialDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <form id="testimonialForm">
                <input type="hidden" id="testiId" value="0">
                <input type="hidden" id="testiSection" value="english">
                <input type="hidden" id="testiMediaPath" value="">

                <div class="form-group">
                    <label class="form-label">Course Page *</label>
                    <div id="testiSectionPicker" class="testi-section-picker"></div>
                </div>

                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="testiName">Student Name *</label>
                        <input type="text" id="testiName" class="form-control" placeholder="e.g., Muskan" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="testiRole">Role / Subtitle</label>
                        <input type="text" id="testiRole" class="form-control" placeholder="Skillam Student">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="testiQuote">Testimonial Quote *</label>
                    <textarea id="testiQuote" class="form-control" rows="4" placeholder="Enter student feedback..." required></textarea>
                </div>

                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="testiOrder">Order Number *</label>
                        <input type="number" id="testiOrder" class="form-control" min="1" value="1" required>
                        <span id="testiOrderHint" class="form-hint">Auto-fetched as count + 1 (editable).</span>
                    </div>
                    <div class="form-group" style="justify-content: center;">
                        <label><input type="checkbox" id="testiPublished" checked> Published</label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="testiImage">Student Photo (Optional — JPG, PNG, WebP)</label>
                    <input type="file" id="testiImage" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <div id="testiPreviewBox" class="testi-preview-box"></div>
                </div>

                <div style="display: flex; gap: 0.5rem; justify-content: flex-end; margin-top: 1rem;">
                    <button type="button" class="btn btn-secondary" onclick="AdminEMS.closeDrawer('testimonialDrawer')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Testimonial</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const API = '<?= Response::e(BASE_URL . '/api/admin/testimonials.php') ?>';
    const BASE_URL = '<?= Response::e(rtrim(BASE_URL, '/')) ?>';

    let sections = [];
    let items = [];
    let activeSection = 'english';

    function resolveMediaUrl(path) {
        if (!path) return '';
        if (/^https?:\/\//i.test(path)) return path;
        return `${BASE_URL}/${path.replace(/^\/+/, '')}`;
    }

    function renderTabs() {
        const counts = {};
        items.forEach(it => {
            counts[it.section] = (counts[it.section] || 0) + 1;
        });

        const container = document.getElementById('sectionsTabs');
        container.innerHTML = sections.map(sec => {
            const isActive = sec.key === activeSection;
            const count = counts[sec.key] || 0;
            return `
                <button type="button" class="testi-fixed-tab ${isActive ? 'is-active' : ''}" data-sec-key="${AdminEMS.esc(sec.key)}">
                    <div class="testi-fixed-tab-head">
                        <span class="testi-fixed-tab-title">${AdminEMS.esc(sec.title)}</span>
                        <span class="badge-pill badge-neutral"><i class="fas fa-quote-left"></i></span>
                    </div>
                    <div class="testi-fixed-tab-meta">
                        ${count} testimonial${count === 1 ? '' : 's'}
                    </div>
                </button>
            `;
        }).join('');

        container.querySelectorAll('[data-sec-key]').forEach(btn => {
            btn.addEventListener('click', () => {
                activeSection = btn.getAttribute('data-sec-key');
                renderAll();
            });
        });

        const activeSecObj = sections.find(s => s.key === activeSection);
        document.getElementById('activeSectionHeading').textContent = activeSecObj ? activeSecObj.title : 'Testimonials';
    }

    function renderGrid() {
        const grid = document.getElementById('testimonialsGrid');
        const filtered = items
            .filter(it => it.section === activeSection)
            .sort((a, b) => (a.sort_order - b.sort_order) || (b.id - a.id));

        if (!filtered.length) {
            grid.innerHTML = '<div style="grid-column: 1 / -1; padding: 2rem; text-align: center; color: #6b5e57;">No testimonials in this section yet. Click <strong>Add Testimonial</strong> to create one.</div>';
            return;
        }

        grid.innerHTML = filtered.map(it => {
            const initial = (it.name || 'S').trim().charAt(0).toUpperCase();
            const avatarHtml = it.media_path
                ? `<img class="testi-avatar" src="${AdminEMS.esc(resolveMediaUrl(it.media_path))}" alt="${AdminEMS.esc(it.name)}" loading="lazy">`
                : `<span class="testi-avatar-fallback">${AdminEMS.esc(initial)}</span>`;

            return `
                <article class="testi-admin-card">
                    <div class="testi-admin-top">
                        <span class="testi-order-badge">#${it.sort_order}</span>
                        <span class="badge-pill ${it.is_published ? 'badge-success' : 'badge-neutral'}">${it.is_published ? 'Published' : 'Hidden'}</span>
                    </div>
                    <div class="testi-admin-body">
                        <div class="testi-person">
                            ${avatarHtml}
                            <div>
                                <div class="testi-name">${AdminEMS.esc(it.name)}</div>
                                <div class="testi-role">${AdminEMS.esc(it.role || 'Skillam Student')}</div>
                            </div>
                        </div>
                        <p class="testi-quote">"${AdminEMS.esc(it.quote)}"</p>
                    </div>
                    <div class="testi-admin-actions">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="editTestimonial(${it.id})"><i class="fas fa-pen"></i> Edit</button>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="toggleTestimonial(${it.id}, ${it.is_published ? 0 : 1})">${it.is_published ? 'Hide' : 'Show'}</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteTestimonial(${it.id})" title="Delete"><i class="fas fa-trash"></i></button>
                    </div>
                </article>
            `;
        }).join('');
    }

    function renderAll() {
        renderTabs();
        renderGrid();
    }

    async function loadData() {
        try {
            const res = await AdminEMS.api(API);
            sections = res.data.sections || [];
            items = res.data.items || [];
            renderAll();
        } catch (err) {
            AdminEMS.toast(err.message || 'Failed to load testimonials', 'error');
        }
    }

    function renderSectionPicker(selectedKey, fetchOrder) {
        const picker = document.getElementById('testiSectionPicker');
        picker.innerHTML = sections.map(sec => `
            <button type="button" class="testi-section-opt ${sec.key === selectedKey ? 'is-selected' : ''}" data-pick-sec="${AdminEMS.esc(sec.key)}">
                ${AdminEMS.esc(sec.title)}
            </button>
        `).join('');

        document.getElementById('testiSection').value = selectedKey;

        picker.querySelectorAll('[data-pick-sec]').forEach(btn => {
            btn.addEventListener('click', () => {
                const key = btn.getAttribute('data-pick-sec');
                renderSectionPicker(key, fetchOrder);
            });
        });

        if (fetchOrder) {
            fetchNextOrder(selectedKey);
        }
    }

    async function fetchNextOrder(section) {
        try {
            const res = await AdminEMS.api(`${API}?action=next_order&section=${encodeURIComponent(section)}`);
            document.getElementById('testiOrder').value = res.data.next_order || 1;
            document.getElementById('testiOrderHint').textContent = `Current count: ${res.data.count}. Suggested order: ${res.data.next_order}.`;
        } catch (_) {}
    }

    document.getElementById('btnAddTestimonial').addEventListener('click', () => {
        document.getElementById('testimonialDrawerTitle').textContent = 'Add Testimonial';
        document.getElementById('testiId').value = '0';
        document.getElementById('testiName').value = '';
        document.getElementById('testiRole').value = 'Skillam Student';
        document.getElementById('testiQuote').value = '';
        document.getElementById('testiMediaPath').value = '';
        document.getElementById('testiPublished').checked = true;
        document.getElementById('testiImage').value = '';
        document.getElementById('testiPreviewBox').innerHTML = '';

        renderSectionPicker(activeSection, true);
        AdminEMS.openDrawer('testimonialDrawer');
    });

    window.editTestimonial = (id) => {
        const it = items.find(x => x.id === id);
        if (!it) return;

        document.getElementById('testimonialDrawerTitle').textContent = 'Edit Testimonial';
        document.getElementById('testiId').value = String(it.id);
        document.getElementById('testiName').value = it.name || '';
        document.getElementById('testiRole').value = it.role || 'Skillam Student';
        document.getElementById('testiQuote').value = it.quote || '';
        document.getElementById('testiMediaPath').value = it.media_path || '';
        document.getElementById('testiOrder').value = String(it.sort_order || 1);
        document.getElementById('testiOrderHint').textContent = 'Edit order number if needed.';
        document.getElementById('testiPublished').checked = Boolean(it.is_published);
        document.getElementById('testiImage').value = '';

        const preview = document.getElementById('testiPreviewBox');
        preview.innerHTML = it.media_path
            ? `<img src="${AdminEMS.esc(resolveMediaUrl(it.media_path))}" alt="${AdminEMS.esc(it.name)}"><span class="form-hint">Current photo (upload new to replace)</span>`
            : '';

        renderSectionPicker(it.section || activeSection, false);
        AdminEMS.openDrawer('testimonialDrawer');
    };

    document.getElementById('testiImage').addEventListener('change', (e) => {
        const preview = document.getElementById('testiPreviewBox');
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        const url = URL.createObjectURL(file);
        preview.innerHTML = `<img src="${url}" alt="Preview"><span class="form-hint">New photo selected</span>`;
    });

    document.getElementById('testimonialForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData();
        fd.append('action', 'save_testimonial');
        fd.append('csrf_token', AdminEMS.csrfToken());
        fd.append('id', document.getElementById('testiId').value);
        fd.append('section', document.getElementById('testiSection').value);
        fd.append('name', document.getElementById('testiName').value.trim());
        fd.append('role', document.getElementById('testiRole').value.trim());
        fd.append('quote', document.getElementById('testiQuote').value.trim());
        fd.append('media_path', document.getElementById('testiMediaPath').value);
        fd.append('sort_order', document.getElementById('testiOrder').value);
        fd.append('is_published', document.getElementById('testiPublished').checked ? '1' : '0');

        const fileInput = document.getElementById('testiImage');
        if (fileInput.files && fileInput.files[0]) {
            fd.append('image', fileInput.files[0]);
        }

        try {
            const resp = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
            const json = await resp.json();
            if (!resp.ok || !json.success) {
                throw new Error(json.message || 'Failed to save testimonial');
            }
            AdminEMS.toast(json.message || 'Saved', 'success');
            AdminEMS.closeDrawer('testimonialDrawer');
            activeSection = document.getElementById('testiSection').value;
            await loadData();
        } catch (err) {
            AdminEMS.toast(err.message || 'Save failed', 'error');
        }
    });

    window.toggleTestimonial = async (id, nextState) => {
        try {
            await AdminEMS.api(API, {
                method: 'POST',
                body: { action: 'toggle_testimonial', id, is_published: nextState }
            });
            AdminEMS.toast('Visibility updated', 'success');
            await loadData();
        } catch (err) {
            AdminEMS.toast(err.message || 'Update failed', 'error');
        }
    };

    window.deleteTestimonial = async (id) => {
        if (!confirm('Delete this testimonial?')) return;
        try {
            await AdminEMS.api(API, {
                method: 'POST',
                body: { action: 'delete_testimonial', id }
            });
            AdminEMS.toast('Testimonial deleted', 'success');
            await loadData();
        } catch (err) {
            AdminEMS.toast(err.message || 'Delete failed', 'error');
        }
    };

    loadData();
});
</script>

<?php admin_render_footer(); ?>
