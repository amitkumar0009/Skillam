# Skillam — End-to-End System Flow Documentation

> **Base URL:** `http://localhost/Skillam` (XAMPP Apache; `.htaccess` routes `/` to `public/index.php`)  
> **Database:** `skillam_db` (unified MySQL database accessed via `admission` and `exam` connections in `config/config.php`)  
> **File Storage:** `storage/uploads/` (`applications/`, `avatars/`, `cms/`, `materials/`, `assignments/`, `student_docs/`)

This document describes the complete lifecycle of the Skillam platform—starting from initial environment setup and user creation through public lead capture, admission conversion, classroom/LMS operations, and online examinations.

---

## 1. High-Level System Flow

```mermaid
flowchart TD
    S1["1. Initial Setup & Migrations<br/>(config/config.php + database/migrate.php)"] --> S2["2. Admin Login & Staff User Creation<br/>(users + user_roles)"]
    S2 --> S3["3. Faculty, Courses, Batches & CMS Setup<br/>(faculty_profiles, courses, batches, cms_content)"]
    S3 --> S4["4. Public Website & Lead Capture<br/>(public/index.php -> contact.php -> enquiries)"]
    S4 --> S5["5. Online Admission & Tracking<br/>(apply.php -> track-application.php)"]
    S5 --> S6["6. Counsellor Review & Student Conversion<br/>(Convert to Student: student_data, student_auth, examinee_tbl, batch_students)"]
    S6 --> S7["7. Teacher LMS & Daily Operations<br/>(Attendance, Materials, Assignments, Announcements, Tests)"]
    S6 --> S8["8. Exam Manager Configuration<br/>(exam_tbl, exam_settings, exam_question_tbl)"]
    S7 --> S9["9. Student Portal & Digital ID Card<br/>(portal/student/: Learning, Submissions, ID Card)"]
    S8 --> S10["10. Live Timed Exam & Results<br/>(portal/test/ -> ExamEngine -> exam_results_summary)"]
    S9 --> S10
```

---

## 2. Architecture & Request Flow

1. **Public Website (`public/`):**
   - Rendered server-side via PHP (`public/includes/data.php`).
   - Queries `skillam_db` for published CMS overrides (`cms_content`), active courses (`courses`), and upcoming/active batches (`batches`), falling back to verified static PHP arrays and `images/` when no DB override is present.
2. **Public Forms & All Role Portals (`portal/`):**
   - Communicate via client-side `fetch()` (AJAX/JSON) with REST endpoints under `api/` (`api/enquiries.php`, `api/applications.php`, `api/admin/`, `api/teacher/`, `api/student/`, `api/exam-manager/`, `api/test/`).
   - Protected by session authentication (`core/Auth.php`), CSRF validation (`core/Csrf.php`), and strict role checks.
3. **In-App Notifications (`api/notifications.php`):**
   - Every portal header polls `api/notifications.php` for unread alerts stored in the `notifications` table.

---

## 3. Stage-by-Stage Lifecycle

### Stage 1: Initial Setup & Database Migrations
1. **Services:** Start **Apache** and **MySQL** in XAMPP.
2. **Configuration:** Review `config/config.php` (and optional `config/config.local.php` for local/server overrides).
3. **Run Migrations:** Execute `database/migrate.php`:
   ```powershell
   C:\xampp\php\php.exe database/migrate.php
   ```
   This applies the SQL migrations (`001` through `009`) non-destructively across the `admission` and `exam` connections.
4. **Active Scope:** Only `public/`, `portal/`, and `api/` are part of the active application (`_archive/`, `Test/`, and legacy root `*.html` files are excluded).

---

### Stage 2: Unified Authentication & Staff User Creation
1. **Unified Login (`portal/auth/login.php`):**
   - Staff and students share one login screen backed by `core/Auth.php`.
   - On successful login, `portal/index.php` redirects the user to their role-specific portal.
2. **Creating Staff Accounts (`portal/admin/users.php` → `api/admin/users.php`):**
   - A `super_admin` or `admin` creates staff accounts in `users` (password hashed with `password_hash()`) and assigns a canonical role in `user_roles`:
     - `super_admin` *(only another `super_admin` can create/modify/delete a `super_admin`)*
     - `admin`
     - `counsellor`
     - `teacher`
     - `exam_manager`
     - `student`

---

### Stage 3: Academic, Faculty & CMS Setup (Admin)
Inside `portal/admin/index.php`, Admin prepares the institute structure before onboarding students:

1. **Faculty Profiles (`portal/admin/faculty.php` → `api/admin/faculty.php`):**
   - Links a `teacher` user (`users.id`) to a `faculty_profiles` record (specialization, qualification, experience, status, and `can_create_tests` permission).
2. **Courses & Batches (`portal/admin/courses.php` → `api/admin/courses.php`, `api/admin/batches.php`):**
   - Creates courses in `courses` (`course_code`, `title`, `category`, `duration`, `fees`, `eligibility`, `curriculum`, `is_active`).
   - Creates `batches` (`batch_code`, `batch_name`, `course_code`, `faculty_id`, `schedule_text`, `start_date`, `end_date`, `capacity`, `status`). Active/upcoming batches automatically surface on the public website.
3. **Website CMS (`portal/admin/cms.php` → `api/admin/cms.php`):**
   - Creates/publishes `cms_content` overrides (`page_slug`, `section_key`, `title`, `subtitle`, `body`, `media_path`, `is_published`) and uploads media to `storage/uploads/cms/`.

---

### Stage 4: Public Discovery, Lead Capture & Online Admission
1. **Browse Courses & Batches (`public/index.php`, `public/courses/`):**
   - Prospective students view courses, upcoming batches, gallery, success stories, and FAQs.
2. **Submit Enquiry (`public/contact.php` → `POST api/enquiries.php`):**
   - Validates name, 10-digit phone, email, and course interest.
   - Inserts a `new` lead into `enquiries` and dispatches a `new_enquiry` alert in `notifications` to `super_admin`, `admin`, and `counsellor` users.
3. **Submit Admission Application (`public/apply.php` → `POST api/applications.php`):**
   - Uploads up to 4 documents (`doc_photo`, `doc_id_proof`, `doc_marksheet`, `doc_other`) into `storage/uploads/applications/`.
   - Saves the application in `admission_applications` and file metadata in `application_documents`.
   - Generates a unique **`application_no`** and **6-digit `tracking_pin`**.
   - If the phone matches an existing lead in `enquiries`, auto-links `enquiry_id` and logs an entry in `enquiry_notes`.
4. **Track Application (`public/track-application.php` → `GET api/applications.php`):**
   - Applicant enters `application_no` + `tracking_pin` to view masked phone, application status, counsellor remarks, and document verification status.

---

### Stage 5: Counselling & Student Account Creation
Inside `portal/counsellor/index.php` (using `api/admin/enquiries.php` and `api/admin/applications.php`):

1. **Lead & Application Review:**
   - Counsellor updates enquiry statuses, logs follow-up notes/appointments in `enquiry_notes`, verifies uploaded `application_documents` (`verified`), and assigns an `allocated_batch_id`.
2. **"Convert to Student" (Atomic Student Creation):**
   - Clicking **Convert to Student** atomically creates the student's operational, auth, exam, and batch records:
     - `student_data`: Student profile with generated **`u_card`** ID.
     - `examinee_tbl`: Exam system account (`exmne_id`, `exmne_email`, `exmne_password`, `exmne_status`).
     - `student_auth`: Links `student_data_id`, `u_card`, `password_hash`, and `examinee_id`.
     - `batch_students`: Enrolls the student into the allocated batch.
   - Updates `admission_applications` and `enquiries` with the converted student details (immediately reflected on `public/track-application.php`).

*(Admin can also directly view/edit students, mark attendance, upload files to `storage/uploads/student_docs/`, and view system aggregations in `portal/admin/students.php`, `attendance.php`, and `reports.php`.)*

---

### Stage 6: Teaching, LMS & Exam Setup
1. **Teacher Portal (`portal/teacher/index.php` → `api/teacher/*.php`):**
   - `portal/teacher/_context.php` resolves the logged-in teacher's `faculty_profiles` record and assigned `batches`.
   - **Attendance (`attendance.php`):** Marks daily `present` / `absent` / `late` records in `attendance`.
   - **Study Materials (`materials.php`):** Uploads files to `storage/uploads/materials/` or external links (`learning_materials`).
   - **Assignments (`assignments.php`):** Publishes `assignments` (`storage/uploads/assignments/`) and grades `assignment_submissions`.
   - **Announcements (`announcements.php`):** Posts pinned or regular `batch_announcements`.
   - **Tests (`tests.php`):** If `faculty_profiles.can_create_tests = 1`, creates and publishes tests.
2. **Exam Manager Portal (`portal/exam-manager/index.php` → `api/exam-manager/manage.php`):**
   - Manages `course_tbl` and `exam_tbl`.
   - Configures `exam_settings` (`is_published`, `scheduled_start`, `scheduled_end`, `max_attempts`, `pass_percentage`, `negative_marking_enabled`, `shuffle_questions`, `shuffle_options`, `results_published`).
   - Builds the question bank in `exam_question_tbl` and `exam_questions_meta`.
   - Evaluates subjective answers in `exam_answer_evaluations` and controls result release.

---

### Stage 7: Student Portal, Digital ID Card & Live Exam
1. **Student Login (`portal/auth/login.php`):**
   - Students sign in via `student_auth` (`u_card` + `password_hash`), `student_data` (`u_card` + `u_birthday` fallback), or `examinee_tbl` (`exmne_email` + `exmne_password`, auto-upgraded to a password hash on first login).
   - `portal/student/_context.php` binds the session strictly to the logged-in student's `student_data_id` / `exmne_id`.
2. **Student Portal (`portal/student/`):**
   - **Dashboard (`index.php`):** Attendance summary and batch announcements.
   - **Learning (`learning.php` → `api/student/learning.php`):** Downloads materials (`api/student/download.php`), tracks completion (`student_material_progress`), and submits assignments (`assignment_submissions`).
   - **Digital ID Card (`id-card.php`):** Displays student `u_card`, batch/joining details, and avatar (`api/student/avatar.php`).
   - **Profile (`profile.php` → `api/student/profile.php`):** Updates contact details and password across `student_auth` and `examinee_tbl`.
3. **Live Timed Exam (`portal/student/exams.php` → `portal/test/index.php` → `api/test/session.php`):**
   - Powered by `core/ExamEngine.php`:
     - Enforces `max_attempts` and schedule windows.
     - Creates/resumes an `exam_sessions` record with `session_token`, randomized `question_order`, heartbeats, and `tab_switches`.
     - Auto-saves answers and review flags to `exam_session_answers`.
     - On submission, grades objective questions into `exam_attempt`, `exam_answers`, `exam_answer_evaluations`, and `exam_results_summary`, and stores student feedback in `feedbacks_tbl`.

---

## 4. Quick Reference: Roles & Entry Points

| Role | Entry URL | Primary Responsibilities |
| :--- | :--- | :--- |
| **Public Visitor** | `http://localhost/Skillam/` | Browse courses/batches, submit enquiry (`contact.php`), apply online (`apply.php`), track status (`track-application.php`) |
| **Super Admin / Admin** | `http://localhost/Skillam/portal/admin/index.php` | Create staff users & roles, manage faculty, courses, batches, students, attendance, CMS, and reports |
| **Counsellor** | `http://localhost/Skillam/portal/counsellor/index.php` | Follow up on `enquiries`, verify `application_documents`, allocate batches, and **Convert to Student** |
| **Teacher** | `http://localhost/Skillam/portal/teacher/index.php` | Mark batch attendance, upload materials, grade assignments, post announcements, create tests (if enabled) |
| **Exam Manager** | `http://localhost/Skillam/portal/exam-manager/index.php` | Configure exams/settings, manage question bank, evaluate subjective answers, publish results |
| **Student** | `http://localhost/Skillam/portal/student/index.php` | View attendance & announcements, complete materials, submit assignments, view Digital ID Card, take exams (`portal/test/index.php`) |
