# Skillam — Testing Module In-Depth Tutorial & Reference

> **Scope:** Complete end-to-end guide for the Skillam Online Examination & Testing Module—covering exam creation, question bank setup, live test taking, auto-grading, manual evaluation, result viewing, and reporting.

---

## 1. Module Architecture & Key Files

| Layer | File Path | Responsibility |
| :--- | :--- | :--- |
| **Core Engine** | `core/ExamEngine.php` | Examinee provisioning, eligibility validation, server-authoritative sessions & timer, auto-save, atomic submission (`FOR UPDATE`), auto-grading, summary recalculation, result-release gating |
| **Exam Manager Console** | `portal/exam-manager/index.php` | Staff UI for **Exams & Scheduling**, **Question Bank**, **Descriptive Evaluation**, and **Results & Export** |
| **Exam Manager API** | `api/exam-manager/manage.php` | Backend endpoints for creating/updating exams, saving questions, grading descriptive answers, toggling result publication, and CSV export |
| **Teacher Portal** | `portal/teacher/tests.php` | Batch performance charts, score distribution, student performance table, and permission-gated test/question creation |
| **Student Exams Hub** | `portal/student/exams.php` | Student KPIs, exam instructions, in-progress session resume, available tests list, and test history |
| **Test Portal (Runner & Result)** | `portal/test/index.php`, `portal/test/assets/test.js` | Distraction-free mobile-first exam runner, question palette, offline-resilient auto-save, 20s heartbeat, and interactive result scorecard |
| **Test Session API** | `api/test/session.php` | Student/staff endpoints for `list`, `start`, `save`, `heartbeat`, `submit`, `result`, and `feedback` |

### End-to-End Lifecycle

```mermaid
flowchart TD
    A["1. Exam Manager / Permitted Teacher<br/>Create & Schedule Exam (exam_tbl + exam_settings)"] --> B["2. Build Question Bank<br/>6 Question Types (exam_question_tbl + exam_questions_meta)"]
    B --> C["3. Publish Exam<br/>Students notified via Notifier"]
    C --> D["4. Student Launches Exam<br/>Eligibility Check + Session Token + Shuffled Order"]
    D --> E["5. Live Test Runner<br/>Auto-Save + LocalStorage Queue + 20s Heartbeat"]
    E --> F["6. Atomic Submission / Timeout<br/>Auto-Grade Objective + Flag Descriptive Pending"]
    F --> G{"Descriptive / Short<br/>Answers Present?"}
    G -- Yes --> H["7a. Exam Manager Grades Pending<br/>Recalculate Summary"]
    G -- No --> I["7b. Summary Ready"]
    H --> J{"Results Published &<br/>Past Release Time?"}
    I --> J
    J -- No --> K["Student Sees Submission Confirmation Only"]
    J -- Yes --> L["Full Scorecard, Topic Analytics, Answer Key & CSV Export"]
```

---

## 2. Full Start-to-End Tutorial (Worked Example)

This walkthrough sets up and runs a **"Spoken English Mid-Term"** exam from scratch.

### Step 1: Create & Schedule the Exam

1. Sign in as **Admin** or **Exam Manager** and open `portal/exam-manager/index.php` (or `portal/teacher/tests.php` if the teacher has `can_create_tests` permission).
2. On the **Exams & Scheduling** tab, fill in the exam configuration (`POST /api/exam-manager/manage.php` with `action=save_exam`):
   - **Course (`cou_id`)**: `Spoken English`
   - **Title (`ex_title`)**: `Spoken English Mid-Term`
   - **Duration (`ex_time_limit`)**: `30` minutes
   - **Questions to Display (`ex_questlimit_display`)**: `5` (if the bank has more than 5 active questions, each session slices 5)
   - **Pass Percentage (`pass_percentage`)**: `50`%
   - **Scoring & Negative Marking**:
     - `default_marks`: `2.00`
     - `negative_marking_enabled`: Checked (`1`)
     - `default_negative_marks`: `0.50`
   - **Schedule Window (Optional)**:
     - `scheduled_start`: e.g., `2026-12-27 10:00:00`
     - `scheduled_end`: e.g., `2026-12-27 12:00:00`
     - *(Leave blank to keep the exam open immediately.)*
   - **Result Gating**:
     - `results_published`: Set to `1` for immediate results, or `0` to hold scores until manual grading is complete.
     - `result_release_at`: Optional scheduled timestamp when results become visible to students.
   - **Attempt & Order Rules**:
     - `shuffle_questions`: Checked (`1`) to randomize question order per student.
     - `max_attempts`: `1`
   - **Publish (`is_published = 1`)**: Saving a published exam automatically sends an in-app notification (`exam_scheduled`) to students in that course via `Notifier::notifyExamCourseStudents`.

---

### Step 2: Add Questions to the Question Bank

Switch to the **Question Bank** tab (`action=save_question`), select **Spoken English Mid-Term**, and add questions. All **6 question types** (`ExamEngine::QUESTION_TYPES`) are supported:

1. **Single Choice MCQ (`single_mcq`)**
   - **Question**: `Choose the correct past tense of 'go':`
   - **Options (`exam_ch1`–`exam_ch4`)**: `goed`, `went`, `gone`, `going`
   - **Correct Answer (`exam_answer`)**: `went`
   - **Topic Tag**: `Grammar` | **Marks**: `2` | **Negative Marks**: `0.5`
   - **Explanation**: `'Go' is an irregular verb; its simple past form is 'went'.`

2. **Multiple Choice (`multi_mcq`)**
   - **Question**: `Select all modal verbs:`
   - **Options**: `can`, `run`, `should`, `table`
   - **Correct Answer (comma-separated)**: `can, should`
   - *Note:* Saved in `options_json.correct_answers`. Full marks are awarded only when the student's selected set matches all correct options.

3. **True / False (`true_false`)**
   - **Question**: `'Their' indicates possession.`
   - **Options**: Automatically set to `True` and `False`.
   - **Correct Answer**: `True`

4. **Fill in the Blanks (`fill_blank`)**
   - **Question**: `She ___ to the office every morning.`
   - **Correct Answer**: `goes`
   - **Accepted Answers (`accepted_answers`, pipe-separated)**: `goes|walks`
   - *Note:* Matching is case-insensitive and trimmed.

5. **Short Answer (`short_answer`)**
   - **Question**: `State one polite way to ask for repetition on a phone call.`
   - **Marks**: `2` | **Topic Tag**: `Phone Etiquette`
   - *Note:* Automatically marked `pending` on submission for manual evaluation.

6. **Descriptive (`descriptive`)**
   - **Question**: `Write a short formal email requesting leave for two days.`
   - **Marks**: `5` | **Topic Tag**: `Business Writing`
   - *Note:* Automatically marked `pending` on submission for manual evaluation.

---

### Step 3: Student Discovers & Launches the Exam

1. The student signs in and opens **Examinations** (`portal/student/exams.php`) or the **Test Portal** (`portal/test/index.php`).
2. Under **Available & Upcoming Tests**, they see **Spoken English Mid-Term** with its duration, question count, negative marking badge, and schedule state (`Open Now`, `Starts ...`, or `Closed`).
3. Clicking **Start Exam** sends `POST /api/test/session.php` (`action=start`):
   - `ExamEngine::resolveExamineeId()` resolves or auto-provisions the student's `examinee_tbl` record.
   - `ExamEngine::validateEligibility()` verifies `is_published = 1`, active questions `> 0`, schedule window, and `attempts_used < max_attempts`.
   - `ExamEngine::startOrResumeSession()` creates a row in `exam_sessions` with a 64-char `session_token`, shuffles/slices `question_order`, and computes `expires_at` (capped by `scheduled_end` if set).
   - `ExamEngine::buildSessionState()` sends the questions to the browser **without** any answer keys.

---

### Step 4: Taking the Test (Runner, Auto-Save & Offline Resilience)

In `portal/test/assets/test.js`:

- **Question Navigation & Palette**:
  - Students use **Previous**, **Save & Next**, **Mark Review**, **Clear**, or click any number in the **Question Palette** (accessible via a drawer on mobile).
  - Palette states: *Answered*, *Unanswered*, *Marked*, and *Answered & Marked*.
- **Auto-Save + Offline Queue**:
  - Selecting an MCQ/True-False option triggers `action=save` immediately.
  - Typing in `fill_blank`, `short_answer`, or `descriptive` debounces **450ms** before saving.
  - Every change is also stored in `localStorage` (`skillam_exam_draft_<token>`). If the connection drops, the status pill displays *"Offline — saved locally"* and `flushPendingQueue()` automatically syncs queued answers when connectivity returns.
- **Server-Authoritative Timer & Heartbeat**:
  - Every **20 seconds**, the client sends `action=heartbeat` with `tab_switch_delta` (counted via `visibilitychange`).
  - The server returns authoritative `remaining_seconds` and auto-submits the session if `expires_at` has passed.
- **Resuming an Interrupted Session**:
  - If the browser is closed mid-test, clicking **Resume Exam** restores the active `in_progress` session, remaining time, and all saved answers.

---

### Step 5: Atomic Submission & Auto-Grading

1. Clicking **Finish & Submit** opens a confirmation modal displaying *Answered*, *Unanswered*, and *Marked* counts.
2. Confirming (or timer reaching `00:00`) calls `POST /api/test/session.php` with `action=submit` (and `is_timeout: true` on expiry).
3. `ExamEngine::submitSession()` runs inside a MySQL transaction using `SELECT ... FOR UPDATE` on `exam_sessions` to prevent duplicate submissions:
   - Updates `exam_sessions.status` to `submitted` (or `expired`) and records `exam_attempt`.
   - Evaluates each question via `ExamEngine::evaluateQuestion()`:
     - `single_mcq`, `true_false`, `multi_mcq`, `fill_blank` → graded immediately (`evaluation_status = 'auto'`), applying `marks` or `-negative_marks`.
     - `short_answer`, `descriptive` → stored with `evaluation_status = 'pending'`.
     - Unanswered questions → `0` marks, `is_correct = null`.
   - Writes per-question rows to `exam_answer_evaluations` and aggregates totals into `exam_results_summary`.

---

### Step 6: Manual Grading & Result Publication (Exam Manager)

1. In `portal/exam-manager/index.php`, the **Descriptive Evaluation** tab displays a badge with the count of pending answers.
2. For each pending response, the Exam Manager reviews the student's answer, enters `marks_awarded` (clamped between `0` and `max_marks`) and optional **Feedback**, and submits (`action=grade_descriptive`).
   - `ExamEngine::recalculateSummary()` immediately updates `obtained_marks`, `percentage`, `pending_eval_count`, and `passed` in `exam_results_summary`.
3. If results were held (`results_published = 0`), the Exam Manager toggles **Publish Results** (`action=toggle_results`), which unlocks the student scorecard and notifies all examinees who attempted the exam (`result_published`).

---

## 3. How Users View Test Results & What They Can Do With Them

### A. Students

Students can view results in two places:

1. **Student Examinations Hub (`portal/student/exams.php`)**
   - **KPI Cards**: *Available Tests*, *Completed Tests* (with pass count), *Average Score %*, and *Best Score %* + *Pass Rate*.
   - **Test History & Results**: Shows each completed test with `Correct / Total`, `Attempted`, a percentage progress bar, and a `Pass` / `Needs Review` badge.

2. **Full Interactive Scorecard (`portal/test/?exam_id=<ID>&view=result`)**
   - **When Results Are Gated** (`results_published = 0` or `NOW() < result_release_at`):
     - Displays *"Submission Recorded Successfully"*, the scheduled release timestamp, and non-score stats (*Total Qs*, *Answered*, *Unanswered*, *Time Taken*).
   - **Once Released**, students can:
     - **Inspect Overall KPIs**: Score (`obtained_marks / total_marks`), Percentage, Pass/Fail badge (or *Descriptive Pending Evaluation* count), Correct/Wrong/Unanswered counts, and Time Taken.
     - **Analyze Topic Performance**: View per-topic accuracy bars (`topic_tag`) to see which subjects need improvement.
     - **Compare Recent History**: View percentages across their last 6 completed exams.
     - **Review Answer Key & Explanations**: Inspect every question with *Your Answer*, *Correct Answer*, *Marks Awarded*, *Evaluator Feedback*, and *Explanation*.
     - **Submit Exam Feedback**: Send feedback on the exam directly from the scorecard (`action=feedback`, saved to `feedbacks_tbl`).

---

### B. Exam Managers & Admins (`portal/exam-manager/index.php`)

In the **Results & Export** tab:
- **View All Examinee Results**: Inspect every student's attempt, score, percentage, correct/incorrect/unanswered counts, time taken, and pass/fail status (`GET /api/exam-manager/manage.php?action=results&exam_id=<ID>`).
- **Export CSV Report**: Download `exam_<id>_results.csv` (`action=export_csv`) containing:
  `Examinee ID`, `Full Name`, `Email`, `Total Qs`, `Answered`, `Correct`, `Incorrect`, `Unanswered`, `Obtained Marks`, `Total Marks`, `Percentage %`, `Time Taken (s)`, and `Status` (`PASS` / `FAIL` / `LEGACY`).
- **Grade & Leave Feedback**: Evaluate pending descriptive/short-answer responses and provide written feedback.
- **Control Result Visibility**: Publish or withhold results at any time (`toggle_results`).

---

### C. Teachers (`portal/teacher/tests.php`)

- **Batch Performance Overview Chart**: Compare average scores across assigned batches.
- **Student Exam Score Distribution Chart**: View score distribution across students.
- **Student Exam Performance Table**: Review individual student exam performance for their batches (accessible even when test-creation permission is disabled).
