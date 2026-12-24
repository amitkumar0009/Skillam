/* ==========================================================================
   Skillam Exam Manager Console JS
   ========================================================================== */
(function () {
  'use strict';

  const cfg = window.SKILLAM_EM_CONFIG || {};
  const apiUrl = cfg.apiUrl || '../../api/exam-manager/manage.php';
  const csrfToken = cfg.csrfToken || '';
  const contentEl = document.getElementById('emContent');
  const pendingBadge = document.getElementById('emPendingBadge');

  let state = {
    activeTab: 'exams',
    courses: [],
    exams: [],
    pendingEvaluations: [],
    auditLogs: [],
    selectedExamId: 0,
    questions: [],
    results: [],
    editingExam: null,
    editingQuestion: null,
  };

  function esc(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
  }

  async function apiGet(params) {
    const qs = new URLSearchParams(params).toString();
    const res = await fetch(`${apiUrl}?${qs}`, { credentials: 'same-origin' });
    const data = await res.json();
    if (!res.ok || !data.ok) throw new Error(data.message || 'Request failed');
    return data.data;
  }

  async function apiPost(body) {
    const res = await fetch(apiUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
      body: JSON.stringify(Object.assign({ csrf_token: csrfToken }, body)),
    });
    const data = await res.json();
    if (!res.ok || !data.ok) throw new Error(data.message || 'Request failed');
    return data.data;
  }

  async function loadOverview() {
    const data = await apiGet({ action: 'overview' });
    state.courses = data.courses || [];
    state.exams = data.exams || [];
    state.pendingEvaluations = data.pending_evaluations || [];
    state.auditLogs = data.audit_logs || [];
    if (!state.selectedExamId && state.exams.length > 0) {
      state.selectedExamId = Number(state.exams[0].ex_id);
    }
    if (pendingBadge) {
      pendingBadge.textContent = String(state.pendingEvaluations.length);
    }
    renderTab();
  }

  function renderTab() {
    if (state.activeTab === 'exams') renderExamsTab();
    else if (state.activeTab === 'questions') renderQuestionsTab();
    else if (state.activeTab === 'evaluate') renderEvaluateTab();
    else if (state.activeTab === 'results') renderResultsTab();
    else if (state.activeTab === 'audit') renderAuditTab();
  }

  function toDtLocal(sqlDt) {
    if (!sqlDt) return '';
    return String(sqlDt).replace(' ', 'T').slice(0, 16);
  }

  // -------------------------------------------------------------------------
  // Tab 1: Exams & Scheduling
  // -------------------------------------------------------------------------
  function renderExamsTab() {
    const ex = state.editingExam || {
      ex_id: 0,
      cou_id: state.courses[0] ? state.courses[0].cou_id : 0,
      ex_title: '',
      ex_time_limit: 30,
      ex_questlimit_display: 25,
      ex_description: '',
      is_published: 1,
      scheduled_start: '',
      scheduled_end: '',
      result_release_at: '',
      results_published: 1,
      negative_marking_enabled: 0,
      default_marks: 1,
      default_negative_marks: 0.25,
      pass_percentage: 50,
      shuffle_questions: 0,
      max_attempts: 1,
    };

    const courseOpts = state.courses.map((c) =>
      `<option value="${c.cou_id}" ${Number(ex.cou_id) === Number(c.cou_id) ? 'selected' : ''}>${esc(c.cou_name)}</option>`
    ).join('');

    const rows = state.exams.map((e) => `
      <tr>
        <td><strong>${esc(e.ex_title)}</strong><div style="font-size:0.78rem;color:var(--color-text-muted);">${esc(e.cou_name || 'General')}</div></td>
        <td>${e.ex_time_limit} min &bull; ${e.ex_questlimit_display} Qs (${e.question_count} active)</td>
        <td>
          ${Number(e.is_published) === 1 ? '<span class="em-pill ok">Published</span>' : '<span class="em-pill warn">Draft</span>'}
          ${Number(e.negative_marking_enabled) === 1 ? `<span class="em-pill bad">-${e.default_negative_marks}</span>` : ''}
          <div style="font-size:0.75rem;color:var(--color-text-muted);margin-top:0.2rem;">
            ${e.scheduled_start ? 'Start: ' + esc(e.scheduled_start) : 'Always Open'}
          </div>
        </td>
        <td>
          <button type="button" class="btn btn-secondary btn-sm" data-toggle-res="${e.ex_id}" data-cur="${e.results_published}">
            ${Number(e.results_published) === 1 ? '<i class="fas fa-eye"></i> Results Live' : '<i class="fas fa-eye-slash"></i> Results Held'}
          </button>
        </td>
        <td>
          <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
            <button type="button" class="btn btn-outline btn-sm" data-edit-exam="${e.ex_id}">Edit</button>
            <button type="button" class="btn btn-outline btn-sm" data-open-qs="${e.ex_id}">Questions</button>
          </div>
        </td>
      </tr>`).join('');

    contentEl.innerHTML = `
      <section class="em-card">
        <h2 style="font-family:var(--font-serif);color:var(--color-deep-wine);margin:0 0 0.75rem;">
          ${ex.ex_id ? 'Edit Examination #' + ex.ex_id : 'Create New Examination'}
        </h2>
        <form id="emExamForm">
          <input type="hidden" name="exam_id" value="${ex.ex_id}">
          <div class="em-grid-2">
            <div class="em-field">
              <label>Examination Title</label>
              <input class="em-input" name="ex_title" required value="${esc(ex.ex_title)}">
            </div>
            <div class="em-field">
              <label>Course</label>
              <select class="em-select" name="cou_id">${courseOpts}</select>
            </div>
            <div class="em-field">
              <label>Time Limit (Minutes)</label>
              <input class="em-input" type="number" min="1" name="ex_time_limit" value="${ex.ex_time_limit}">
            </div>
            <div class="em-field">
              <label>Questions to Display</label>
              <input class="em-input" type="number" min="1" name="ex_questlimit_display" value="${ex.ex_questlimit_display}">
            </div>
            <div class="em-field">
              <label>Scheduled Start (Optional)</label>
              <input class="em-input" type="datetime-local" name="scheduled_start" value="${toDtLocal(ex.scheduled_start)}">
            </div>
            <div class="em-field">
              <label>Scheduled End / Deadline (Optional)</label>
              <input class="em-input" type="datetime-local" name="scheduled_end" value="${toDtLocal(ex.scheduled_end)}">
            </div>
            <div class="em-field">
              <label>Result Release Time (Optional — hides keys before time)</label>
              <input class="em-input" type="datetime-local" name="result_release_at" value="${toDtLocal(ex.result_release_at)}">
            </div>
            <div class="em-field">
              <label>Pass Percentage (%)</label>
              <input class="em-input" type="number" step="0.5" min="0" max="100" name="pass_percentage" value="${ex.pass_percentage}">
            </div>
            <div class="em-field">
              <label>Default Marks / Question</label>
              <input class="em-input" type="number" step="0.25" min="0.25" name="default_marks" value="${ex.default_marks}">
            </div>
            <div class="em-field">
              <label>Default Negative Marks</label>
              <input class="em-input" type="number" step="0.25" min="0" name="default_negative_marks" value="${ex.default_negative_marks}">
            </div>
          </div>
          <div class="em-field" style="margin-top:0.75rem;">
            <label>Instructions / Description</label>
            <textarea class="em-textarea" name="ex_description" rows="2">${esc(ex.ex_description)}</textarea>
          </div>
          <div style="display:flex;gap:1rem;flex-wrap:wrap;margin:0.75rem 0;">
            <label><input type="checkbox" name="is_published" ${Number(ex.is_published) === 1 ? 'checked' : ''}> Published</label>
            <label><input type="checkbox" name="results_published" ${Number(ex.results_published) === 1 ? 'checked' : ''}> Results Published</label>
            <label><input type="checkbox" name="negative_marking_enabled" ${Number(ex.negative_marking_enabled) === 1 ? 'checked' : ''}> Enable Negative Marking</label>
            <label><input type="checkbox" name="shuffle_questions" ${Number(ex.shuffle_questions) === 1 ? 'checked' : ''}> Shuffle Questions</label>
          </div>
          <div style="display:flex;gap:0.5rem;">
            <button type="submit" class="btn btn-primary btn-sm">Save Examination</button>
            ${ex.ex_id ? '<button type="button" class="btn btn-secondary btn-sm" id="emCancelEditExam">Cancel Edit</button>' : ''}
          </div>
        </form>
      </section>

      <section class="em-card">
        <h3 style="font-family:var(--font-serif);color:var(--color-deep-wine);margin:0 0 0.75rem;">All Examinations (${state.exams.length})</h3>
        <div class="em-table-wrap">
          <table class="em-table">
            <thead>
              <tr><th>Title &amp; Course</th><th>Config</th><th>Schedule &amp; Status</th><th>Results</th><th>Actions</th></tr>
            </thead>
            <tbody>${rows}</tbody>
          </table>
        </div>
      </section>`;

    document.getElementById('emExamForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const payload = {
        action: 'save_exam',
        exam_id: Number(fd.get('exam_id') || 0),
        cou_id: Number(fd.get('cou_id') || 0),
        ex_title: fd.get('ex_title'),
        ex_time_limit: Number(fd.get('ex_time_limit') || 30),
        ex_questlimit_display: Number(fd.get('ex_questlimit_display') || 20),
        scheduled_start: fd.get('scheduled_start') || null,
        scheduled_end: fd.get('scheduled_end') || null,
        result_release_at: fd.get('result_release_at') || null,
        pass_percentage: Number(fd.get('pass_percentage') || 50),
        default_marks: Number(fd.get('default_marks') || 1),
        default_negative_marks: Number(fd.get('default_negative_marks') || 0),
        ex_description: fd.get('ex_description'),
        is_published: !!fd.get('is_published'),
        results_published: !!fd.get('results_published'),
        negative_marking_enabled: !!fd.get('negative_marking_enabled'),
        shuffle_questions: !!fd.get('shuffle_questions'),
      };
      await apiPost(payload);
      state.editingExam = null;
      await loadOverview();
    });

    const cancelBtn = document.getElementById('emCancelEditExam');
    if (cancelBtn) cancelBtn.addEventListener('click', () => { state.editingExam = null; renderExamsTab(); });

    contentEl.querySelectorAll('[data-edit-exam]').forEach((b) => {
      b.addEventListener('click', () => {
        const id = Number(b.getAttribute('data-edit-exam'));
        state.editingExam = state.exams.find((x) => Number(x.ex_id) === id) || null;
        renderExamsTab();
        window.scrollTo({ top: 0, behavior: 'smooth' });
      });
    });

    contentEl.querySelectorAll('[data-toggle-res]').forEach((b) => {
      b.addEventListener('click', async () => {
        const id = Number(b.getAttribute('data-toggle-res'));
        const cur = Number(b.getAttribute('data-cur'));
        await apiPost({ action: 'toggle_results', exam_id: id, results_published: cur === 1 ? 0 : 1 });
        await loadOverview();
      });
    });

    contentEl.querySelectorAll('[data-open-qs]').forEach((b) => {
      b.addEventListener('click', () => {
        state.selectedExamId = Number(b.getAttribute('data-open-qs'));
        switchTab('questions');
      });
    });
  }

  // -------------------------------------------------------------------------
  // Tab 2: Question Bank
  // -------------------------------------------------------------------------
  async function renderQuestionsTab() {
    if (state.selectedExamId > 0) {
      const data = await apiGet({ action: 'questions', exam_id: state.selectedExamId });
      state.questions = data.questions || [];
    }

    const q = state.editingQuestion || {
      eqt_id: 0,
      question_type: 'single_mcq',
      exam_question: '',
      exam_ch1: '',
      exam_ch2: '',
      exam_ch3: '',
      exam_ch4: '',
      exam_answer: '',
      difficulty: 'medium',
      topic_tag: '',
      marks: 1,
      negative_marks: 0,
      explanation: '',
      exam_status: 'active',
    };

    const examOpts = state.exams.map((e) =>
      `<option value="${e.ex_id}" ${Number(state.selectedExamId) === Number(e.ex_id) ? 'selected' : ''}>${esc(e.ex_title)} (${e.question_count} Qs)</option>`
    ).join('');

    const qRows = state.questions.map((item) => `
      <tr>
        <td>
          <strong>${esc(item.exam_question)}</strong>
          <div style="font-size:0.78rem;color:var(--color-text-muted);">
            Answer: <code>${esc(item.exam_answer || 'Manual')}</code>
          </div>
        </td>
        <td><span class="em-pill">${esc(item.question_type)}</span></td>
        <td>${esc(item.topic_tag || '—')} / ${esc(item.difficulty)}</td>
        <td>+${item.marks} / -${item.negative_marks}</td>
        <td><span class="em-pill ${item.exam_status === 'active' ? 'ok' : 'bad'}">${esc(item.exam_status)}</span></td>
        <td><button type="button" class="btn btn-outline btn-sm" data-edit-q="${item.eqt_id}">Edit</button></td>
      </tr>`).join('');

    contentEl.innerHTML = `
      <section class="em-card">
        <div class="em-field" style="max-width:440px;">
          <label>Select Examination</label>
          <select class="em-select" id="emQExamSelect">${examOpts}</select>
        </div>
      </section>

      <section class="em-card">
        <h3 style="font-family:var(--font-serif);color:var(--color-deep-wine);margin:0 0 0.75rem;">
          ${q.eqt_id ? 'Edit Question #' + q.eqt_id : 'Add Question'}
        </h3>
        <form id="emQuestionForm">
          <input type="hidden" name="eqt_id" value="${q.eqt_id}">
          <div class="em-grid-2">
            <div class="em-field">
              <label>Question Type</label>
              <select class="em-select" name="question_type">
                <option value="single_mcq" ${q.question_type === 'single_mcq' ? 'selected' : ''}>Single Choice MCQ</option>
                <option value="multi_mcq" ${q.question_type === 'multi_mcq' ? 'selected' : ''}>Multiple Choice (comma-sep answer)</option>
                <option value="true_false" ${q.question_type === 'true_false' ? 'selected' : ''}>True / False</option>
                <option value="fill_blank" ${q.question_type === 'fill_blank' ? 'selected' : ''}>Fill in the Blanks</option>
                <option value="short_answer" ${q.question_type === 'short_answer' ? 'selected' : ''}>Short Answer (Manual Eval)</option>
                <option value="descriptive" ${q.question_type === 'descriptive' ? 'selected' : ''}>Descriptive (Manual Eval)</option>
              </select>
            </div>
            <div class="em-field">
              <label>Topic Tag</label>
              <input class="em-input" name="topic_tag" value="${esc(q.topic_tag || '')}" placeholder="e.g. Grammar, Networking">
            </div>
            <div class="em-field">
              <label>Difficulty</label>
              <select class="em-select" name="difficulty">
                <option value="easy" ${q.difficulty === 'easy' ? 'selected' : ''}>Easy</option>
                <option value="medium" ${q.difficulty === 'medium' ? 'selected' : ''}>Medium</option>
                <option value="hard" ${q.difficulty === 'hard' ? 'selected' : ''}>Hard</option>
              </select>
            </div>
            <div class="em-field">
              <label>Marks / Negative Marks</label>
              <div style="display:flex;gap:0.5rem;">
                <input class="em-input" type="number" step="0.25" name="marks" value="${q.marks}" placeholder="Marks">
                <input class="em-input" type="number" step="0.25" name="negative_marks" value="${q.negative_marks}" placeholder="Negative">
              </div>
            </div>
          </div>
          <div class="em-field" style="margin-top:0.75rem;">
            <label>Question Prompt</label>
            <textarea class="em-textarea" name="exam_question" rows="2" required>${esc(q.exam_question)}</textarea>
          </div>
          <div class="em-grid-2" style="margin-top:0.75rem;">
            <div class="em-field"><label>Option A</label><input class="em-input" name="exam_ch1" value="${esc(q.exam_ch1)}"></div>
            <div class="em-field"><label>Option B</label><input class="em-input" name="exam_ch2" value="${esc(q.exam_ch2)}"></div>
            <div class="em-field"><label>Option C</label><input class="em-input" name="exam_ch3" value="${esc(q.exam_ch3)}"></div>
            <div class="em-field"><label>Option D</label><input class="em-input" name="exam_ch4" value="${esc(q.exam_ch4)}"></div>
          </div>
          <div class="em-grid-2" style="margin-top:0.75rem;">
            <div class="em-field">
              <label>Correct Answer (or comma-separated for Multi-Choice)</label>
              <input class="em-input" name="exam_answer" value="${esc(q.exam_answer)}">
            </div>
            <div class="em-field">
              <label>Status</label>
              <select class="em-select" name="exam_status">
                <option value="active" ${q.exam_status === 'active' ? 'selected' : ''}>Active</option>
                <option value="inactive" ${q.exam_status === 'inactive' ? 'selected' : ''}>Inactive</option>
              </select>
            </div>
          </div>
          <div class="em-field" style="margin-top:0.75rem;">
            <label>Answer Explanation (Shown after result release)</label>
            <input class="em-input" name="explanation" value="${esc(q.explanation || '')}">
          </div>
          <div style="display:flex;gap:0.5rem;margin-top:0.75rem;">
            <button type="submit" class="btn btn-primary btn-sm">Save Question</button>
            ${q.eqt_id ? '<button type="button" class="btn btn-secondary btn-sm" id="emCancelQ">Cancel Edit</button>' : ''}
          </div>
        </form>
      </section>

      <section class="em-card">
        <h3 style="font-family:var(--font-serif);color:var(--color-deep-wine);margin:0 0 0.75rem;">Questions (${state.questions.length})</h3>
        <div class="em-table-wrap">
          <table class="em-table">
            <thead><tr><th>Question</th><th>Type</th><th>Topic / Diff</th><th>Marks</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>${qRows || '<tr><td colspan="6">No questions yet.</td></tr>'}</tbody>
          </table>
        </div>
      </section>`;

    document.getElementById('emQExamSelect').addEventListener('change', (e) => {
      state.selectedExamId = Number(e.target.value);
      state.editingQuestion = null;
      renderQuestionsTab();
    });

    document.getElementById('emQuestionForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      await apiPost({
        action: 'save_question',
        eqt_id: Number(fd.get('eqt_id') || 0),
        exam_id: state.selectedExamId,
        question_type: fd.get('question_type'),
        topic_tag: fd.get('topic_tag'),
        difficulty: fd.get('difficulty'),
        marks: Number(fd.get('marks') || 1),
        negative_marks: Number(fd.get('negative_marks') || 0),
        exam_question: fd.get('exam_question'),
        exam_ch1: fd.get('exam_ch1'),
        exam_ch2: fd.get('exam_ch2'),
        exam_ch3: fd.get('exam_ch3'),
        exam_ch4: fd.get('exam_ch4'),
        exam_answer: fd.get('exam_answer'),
        exam_status: fd.get('exam_status'),
        explanation: fd.get('explanation'),
      });
      state.editingQuestion = null;
      await loadOverview();
    });

    const cancelQ = document.getElementById('emCancelQ');
    if (cancelQ) cancelQ.addEventListener('click', () => { state.editingQuestion = null; renderQuestionsTab(); });

    contentEl.querySelectorAll('[data-edit-q]').forEach((b) => {
      b.addEventListener('click', () => {
        const id = Number(b.getAttribute('data-edit-q'));
        state.editingQuestion = state.questions.find((x) => Number(x.eqt_id) === id) || null;
        renderQuestionsTab();
        window.scrollTo({ top: 0, behavior: 'smooth' });
      });
    });
  }

  // -------------------------------------------------------------------------
  // Tab 3: Descriptive & Short Answer Evaluation
  // -------------------------------------------------------------------------
  function renderEvaluateTab() {
    const items = state.pendingEvaluations.map((ev) => `
      <div class="em-card" style="background:var(--color-warm-cream);">
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;margin-bottom:0.5rem;">
          <strong>${esc(ev.exmne_fullname)} (${esc(ev.ex_title)})</strong>
          <span class="em-pill warn">Max Marks: ${ev.max_marks}</span>
        </div>
        <div style="font-weight:600;margin-bottom:0.4rem;">Q: ${esc(ev.exam_question)}</div>
        <div style="background:#fff;border:1px solid var(--color-border);border-radius:8px;padding:0.75rem;margin-bottom:0.75rem;white-space:pre-wrap;">
          ${esc(ev.student_answer || 'No response')}
        </div>
        <form class="em-grade-form" data-eval-id="${ev.id}" style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
          <input class="em-input" type="number" step="0.25" min="0" max="${ev.max_marks}" name="marks_awarded" placeholder="Marks (0-${ev.max_marks})" style="width:150px;" required>
          <input class="em-input" type="text" name="feedback" placeholder="Evaluator feedback (optional)" style="flex:1;min-width:200px;">
          <button type="submit" class="btn btn-primary btn-sm">Save Grade</button>
        </form>
      </div>`).join('');

    contentEl.innerHTML = `
      <section class="em-card">
        <h2 style="font-family:var(--font-serif);color:var(--color-deep-wine);margin:0 0 0.75rem;">
          Pending Descriptive &amp; Short Answer Evaluations (${state.pendingEvaluations.length})
        </h2>
        ${items || '<p style="color:var(--color-text-muted);margin:0;">All descriptive answers have been evaluated.</p>'}
      </section>`;

    contentEl.querySelectorAll('.em-grade-form').forEach((form) => {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(form);
        await apiPost({
          action: 'grade_descriptive',
          eval_id: Number(form.getAttribute('data-eval-id')),
          marks_awarded: Number(fd.get('marks_awarded')),
          feedback: fd.get('feedback'),
        });
        await loadOverview();
      });
    });
  }

  // -------------------------------------------------------------------------
  // Tab 4: Results & CSV Export
  // -------------------------------------------------------------------------
  async function renderResultsTab() {
    if (state.selectedExamId > 0) {
      const data = await apiGet({ action: 'results', exam_id: state.selectedExamId });
      state.results = data.results || [];
    }

    const examOpts = state.exams.map((e) =>
      `<option value="${e.ex_id}" ${Number(state.selectedExamId) === Number(e.ex_id) ? 'selected' : ''}>${esc(e.ex_title)} (${e.attempt_count} attempts)</option>`
    ).join('');

    const rows = state.results.map((r) => `
      <tr>
        <td><strong>${esc(r.exmne_fullname)}</strong><div style="font-size:0.75rem;color:var(--color-text-muted);">${esc(r.exmne_email)}</div></td>
        <td>${r.obtained_marks != null ? `${r.obtained_marks} / ${r.total_marks}` : 'Legacy'}</td>
        <td>${r.percentage != null ? r.percentage + '%' : '—'}</td>
        <td>${r.correct_count ?? '—'} / ${r.incorrect_count ?? '—'} / ${r.unanswered_count ?? '—'}</td>
        <td>${r.pending_eval_count > 0 ? `<span class="em-pill warn">${r.pending_eval_count} Pending</span>` : Number(r.passed) === 1 ? '<span class="em-pill ok">PASS</span>' : r.passed === null ? '<span class="em-pill">Legacy</span>' : '<span class="em-pill bad">FAIL</span>'}</td>
      </tr>`).join('');

    contentEl.innerHTML = `
      <section class="em-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:0.75rem;">
          <div class="em-field" style="flex:1;min-width:240px;max-width:440px;">
            <label>Select Examination</label>
            <select class="em-select" id="emRExamSelect">${examOpts}</select>
          </div>
          <a class="btn btn-primary btn-sm" href="${esc(apiUrl)}?action=export_csv&exam_id=${state.selectedExamId}">
            <i class="fas fa-file-csv"></i> Export CSV Report
          </a>
        </div>
      </section>
      <section class="em-card">
        <div class="em-table-wrap">
          <table class="em-table">
            <thead><tr><th>Examinee</th><th>Score</th><th>%</th><th>Correct / Wrong / Unans</th><th>Status</th></tr></thead>
            <tbody>${rows || '<tr><td colspan="5">No attempts recorded yet.</td></tr>'}</tbody>
          </table>
        </div>
      </section>`;

    document.getElementById('emRExamSelect').addEventListener('change', (e) => {
      state.selectedExamId = Number(e.target.value);
      renderResultsTab();
    });
  }

  // -------------------------------------------------------------------------
  // Tab 5: Audit Logs
  // -------------------------------------------------------------------------
  function renderAuditTab() {
    const rows = state.auditLogs.map((l) => `
      <tr>
        <td>${esc(l.created_at)}</td>
        <td><code>${esc(l.action)}</code></td>
        <td>${esc(l.actor_role || '—')} (#${esc(l.actor_user_id || '—')})</td>
        <td>${esc(l.entity_type)} #${esc(l.entity_id)}</td>
        <td style="font-size:0.78rem;"><code>${esc(l.details_json || '')}</code></td>
      </tr>`).join('');

    contentEl.innerHTML = `
      <section class="em-card">
        <h3 style="font-family:var(--font-serif);color:var(--color-deep-wine);margin:0 0 0.75rem;">Recent Examination Audit Logs</h3>
        <div class="em-table-wrap">
          <table class="em-table">
            <thead><tr><th>Timestamp</th><th>Action</th><th>Actor</th><th>Entity</th><th>Details</th></tr></thead>
            <tbody>${rows || '<tr><td colspan="5">No exam audit events yet.</td></tr>'}</tbody>
          </table>
        </div>
      </section>`;
  }

  function switchTab(tab) {
    state.activeTab = tab;
    document.querySelectorAll('.em-tab').forEach((b) => {
      b.classList.toggle('active', b.getAttribute('data-tab') === tab);
    });
    renderTab();
  }

  document.querySelectorAll('.em-tab').forEach((btn) => {
    btn.addEventListener('click', () => switchTab(btn.getAttribute('data-tab')));
  });

  loadOverview().catch((err) => {
    contentEl.innerHTML = `<div class="em-card">Error: ${esc(err.message)}</div>`;
  });
})();
