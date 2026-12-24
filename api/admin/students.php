<?php
/**
 * Admin Student Management API
 * Preserves legacy student_data mappings:
 *   u_aadhar = Joining Date
 *   u_mother = Batch Timing
 *   u_family = LMC Validation
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

Auth::requireApiAuth([ROLE_SUPER_ADMIN, ROLE_ADMIN]);

$method = $_SERVER['REQUEST_METHOD'];

/**
 * Build WHERE clause & params from query filters.
 *
 * @return array{0: string, 1: array<int, mixed>}
 */
function build_student_filters(array $src): array
{
    $where = [];
    $params = [];

    $q = trim((string) ($src['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(u_card LIKE ? OR u_f_name LIKE ? OR u_l_name LIKE ? OR u_phone LIKE ? OR u_email LIKE ? OR u_father LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like, $like);
    }

    $course = trim((string) ($src['course'] ?? ''));
    if ($course !== '') {
        $where[] = 'TRIM(u_course) = ?';
        $params[] = $course;
    }

    $timing = trim((string) ($src['timing'] ?? ''));
    if ($timing !== '') {
        $where[] = 'TRIM(u_mother) = ?';
        $params[] = $timing;
    }

    $validation = trim((string) ($src['validation'] ?? ''));
    if ($validation !== '') {
        $where[] = 'TRIM(u_family) = ?';
        $params[] = $validation;
    }

    $staffId = trim((string) ($src['staff_id'] ?? ''));
    if ($staffId !== '') {
        $where[] = 'TRIM(staff_id) = ?';
        $params[] = $staffId;
    }

    $sqlWhere = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';
    return [$sqlWhere, $params];
}

if ($method === 'GET') {
    $action = (string) ($_GET['action'] ?? 'list');

    if ($action === 'export') {
        $format = strtolower((string) ($_GET['format'] ?? 'csv'));
        [$sqlWhere, $params] = build_student_filters($_GET);

        $rows = Database::fetchAll(
            "SELECT id, u_card, u_f_name, u_l_name, u_father, u_phone, u_email, u_gender, u_birthday,
                    u_course, u_aadhar AS joining_date, u_mother AS batch_timing, u_family AS lmc_validation,
                    staff_id, u_state, u_dist, u_village, u_pincode, uploaded
             FROM student_data
             {$sqlWhere}
             ORDER BY id DESC",
            $params
        );

        Auth::logAudit('students.export', 'student_data', null, ['format' => $format, 'count' => count($rows)]);

        $headers = [
            'ID', 'U-Card', 'First Name', 'Last Name', 'Father Name', 'Phone', 'Email', 'Gender',
            'DOB', 'Course', 'Joining Date (u_aadhar)', 'Batch Timing (u_mother)', 'LMC Validation (u_family)',
            'Staff ID', 'State', 'District', 'Address', 'Pincode', 'Uploaded At'
        ];

        if ($format === 'excel' || $format === 'xls') {
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="skillam_students_' . date('Ymd_His') . '.xls"');
            echo "\xEF\xBB\xBF";
            echo '<table border="1"><thead><tr>';
            foreach ($headers as $h) {
                echo '<th>' . htmlspecialchars($h, ENT_QUOTES, 'UTF-8') . '</th>';
            }
            echo '</tr></thead><tbody>';
            foreach ($rows as $r) {
                echo '<tr>';
                foreach ($r as $val) {
                    echo '<td>' . htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
                }
                echo '</tr>';
            }
            echo '</tbody></table>';
            exit;
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="skillam_students_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($rows as $r) {
            fputcsv($out, array_values($r));
        }
        fclose($out);
        exit;
    }

    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $student = Database::fetchOne(
            'SELECT id, u_card, u_f_name, u_l_name, u_father, u_aadhar, u_birthday, u_gender,
                    u_email, u_phone, u_state, u_dist, u_village, u_police, u_pincode,
                    u_mother, u_course, u_family, staff_id, image, uploaded
             FROM student_data WHERE id = ? LIMIT 1',
            [$id]
        );
        if (!$student) {
            Response::error('Student not found.', 404);
        }

        $batches = Database::fetchAll(
            'SELECT bs.id AS enrollment_id, bs.batch_id, bs.enrolled_at, bs.status,
                    b.batch_code, b.batch_name, b.course_code, b.schedule_text
             FROM batch_students bs
             INNER JOIN batches b ON b.id = bs.batch_id
             WHERE bs.student_id = ?
             ORDER BY bs.id DESC',
            [$id]
        );

        $docs = Database::fetchAll(
            'SELECT id, doc_title, doc_type, file_path, mime_type, file_size, created_at
             FROM student_documents
             WHERE student_id = ?
             ORDER BY id DESC',
            [$id]
        );

        Response::success([
            'student'   => $student,
            'batches'   => $batches,
            'documents' => $docs,
        ]);
    }

    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(100, max(5, (int) ($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;

    [$sqlWhere, $params] = build_student_filters($_GET);

    $total = (int) (Database::fetchOne("SELECT COUNT(*) AS c FROM student_data {$sqlWhere}", $params)['c'] ?? 0);
    $rows = Database::fetchAll(
        "SELECT id, u_card, u_f_name, u_l_name, u_father, u_phone, u_email, u_gender, u_birthday,
                u_course, u_aadhar AS joining_date, u_mother AS batch_timing, u_family AS lmc_validation,
                staff_id, image, uploaded
         FROM student_data
         {$sqlWhere}
         ORDER BY id DESC
         LIMIT ? OFFSET ?",
        array_merge($params, [$limit, $offset])
    );

    $filterCourses = array_column(Database::fetchAll("SELECT DISTINCT TRIM(u_course) AS v FROM student_data WHERE TRIM(COALESCE(u_course,'')) != '' ORDER BY v ASC"), 'v');
    $filterTimings = array_column(Database::fetchAll("SELECT DISTINCT TRIM(u_mother) AS v FROM student_data WHERE TRIM(COALESCE(u_mother,'')) != '' ORDER BY v ASC"), 'v');
    $filterValidations = array_column(Database::fetchAll("SELECT DISTINCT TRIM(u_family) AS v FROM student_data WHERE TRIM(COALESCE(u_family,'')) != '' ORDER BY v ASC"), 'v');

    Response::success([
        'students' => $rows,
        'pagination' => [
            'page'  => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => (int) ceil($total / $limit),
        ],
        'filters' => [
            'courses'     => $filterCourses,
            'timings'     => $filterTimings,
            'validations' => $filterValidations,
        ],
    ]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($input['action'] ?? 'create');

    if ($action === 'assign_batch') {
        $studentId = (int) ($input['student_id'] ?? 0);
        $batchId   = (int) ($input['batch_id'] ?? 0);
        $status    = (string) ($input['status'] ?? 'active');
        if ($studentId <= 0 || $batchId <= 0) {
            Response::error('Invalid student or batch.', 422);
        }
        Database::execute(
            'INSERT INTO batch_students (batch_id, student_id, enrolled_at, status)
             VALUES (?, ?, CURDATE(), ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status)',
            [$batchId, $studentId, $status]
        );
        Auth::logAudit('student.assign_batch', 'student_data', (string) $studentId, ['batch_id' => $batchId]);
        Response::success([], 'Batch assigned to student.');
    }

    if ($action === 'remove_batch') {
        $enrollmentId = (int) ($input['enrollment_id'] ?? 0);
        if ($enrollmentId <= 0) {
            Response::error('Invalid enrollment ID.', 422);
        }
        Database::execute('DELETE FROM batch_students WHERE id = ?', [$enrollmentId]);
        Response::success([], 'Batch assignment removed.');
    }

    if ($action === 'reset_password') {
        $id = (int) ($input['id'] ?? 0);
        $password = (string) ($input['password'] ?? '');
        if ($id <= 0) {
            Response::error('Invalid student ID.', 422);
        }
        if (mb_strlen($password) < 6) {
            Response::error('Password must be at least 6 characters.', 422);
        }

        $student = Database::fetchOne('SELECT id, u_card FROM student_data WHERE id = ? LIMIT 1', [$id]);
        if (!$student) {
            Response::error('Student not found.', 404);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $authRow = Database::fetchOne('SELECT id, examinee_id FROM student_auth WHERE student_data_id = ? LIMIT 1', [$id]);
        if ($authRow) {
            Database::execute('UPDATE student_auth SET password_hash = ? WHERE id = ?', [$hash, (int) $authRow['id']]);
            if (!empty($authRow['examinee_id'])) {
                try {
                    Database::execute('UPDATE examinee_tbl SET exmne_password = ? WHERE exmne_id = ?', [$hash, (int) $authRow['examinee_id']], 'exam');
                } catch (Throwable $e) {
                    // Exam DB sync is best-effort if examinee record is unavailable.
                }
            }
        } else {
            Database::insert(
                'INSERT INTO student_auth (student_data_id, u_card, password_hash) VALUES (?, ?, ?)',
                [$id, (string) $student['u_card'], $hash]
            );
        }

        Auth::logAudit('student.password_reset', 'student_data', (string) $id);
        Response::success([], 'Student password updated.');
    }

    if ($action === 'delete') {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::error('Invalid student ID.', 422);
        }
        $affected = Database::execute('DELETE FROM student_data WHERE id = ?', [$id]);
        if ($affected === 0) {
            Response::error('Student not found.', 404);
        }
        Auth::logAudit('student.delete', 'student_data', (string) $id);
        Response::success([], 'Student deleted.');
    }

    // Create or Update student_data
    $id          = (int) ($input['id'] ?? 0);
    $uCard       = trim((string) ($input['u_card'] ?? ''));
    $fName       = trim((string) ($input['u_f_name'] ?? ''));
    $lName       = trim((string) ($input['u_l_name'] ?? ''));
    $father      = trim((string) ($input['u_father'] ?? ''));
    $dob         = trim((string) ($input['u_birthday'] ?? ''));
    $gender      = trim((string) ($input['u_gender'] ?? ''));
    $email       = trim((string) ($input['u_email'] ?? ''));
    $phone       = trim((string) ($input['u_phone'] ?? ''));
    $course      = trim((string) ($input['u_course'] ?? ''));
    // Preserved legacy mappings:
    $joiningDate = trim((string) ($input['u_aadhar'] ?? $input['joining_date'] ?? ''));
    $batchTiming = trim((string) ($input['u_mother'] ?? $input['batch_timing'] ?? ''));
    $lmcValid    = trim((string) ($input['u_family'] ?? $input['lmc_validation'] ?? 'Approved'));
    $staffId     = trim((string) ($input['staff_id'] ?? '001'));
    $state       = trim((string) ($input['u_state'] ?? ''));
    $dist        = trim((string) ($input['u_dist'] ?? ''));
    $village     = trim((string) ($input['u_village'] ?? ''));
    $pincode     = trim((string) ($input['u_pincode'] ?? ''));

    if ($fName === '' || $phone === '') {
        Response::error('First name and phone number are required.', 422);
    }

    if ($action === 'create' || $id === 0) {
        if ($uCard === '') {
            $uCard = 'SET' . date('ym') . str_pad((string) random_int(10, 9999), 4, '0', STR_PAD_LEFT);
        }
        $uCard = mb_substr($uCard, 0, 12);

        $newId = Database::insert(
            'INSERT INTO student_data
             (u_card, u_f_name, u_l_name, u_father, u_aadhar, u_birthday, u_gender, u_email, u_phone,
              u_state, u_dist, u_village, u_police, u_pincode, file, u_mother, u_course, u_family, staff_id, image, uploaded)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [
                $uCard,
                $fName,
                $lName,
                $father,
                mb_substr($joiningDate !== '' ? $joiningDate : date('Y-m-d'), 0, 12),
                $dob,
                mb_substr($gender, 0, 6),
                $email,
                mb_substr(preg_replace('/\D+/', '', $phone) ?: $phone, 0, 10),
                mb_substr($state, 0, 100),
                $dist,
                $village,
                '',
                $pincode,
                '',
                mb_substr($batchTiming, 0, 30),
                mb_substr($course, 0, 10),
                $lmcValid !== '' ? $lmcValid : 'Approved',
                mb_substr($staffId !== '' ? $staffId : '001', 0, 12),
                '',
            ]
        );

        Auth::logAudit('student.create', 'student_data', $newId, ['u_card' => $uCard]);
        Response::success(['id' => (int) $newId, 'u_card' => $uCard], 'Student created successfully.', 201);
    }

    // Update
    Database::execute(
        'UPDATE student_data SET
            u_card = COALESCE(NULLIF(?, ""), u_card),
            u_f_name = ?,
            u_l_name = ?,
            u_father = ?,
            u_aadhar = ?,
            u_birthday = ?,
            u_gender = ?,
            u_email = ?,
            u_phone = ?,
            u_state = ?,
            u_dist = ?,
            u_village = ?,
            u_pincode = ?,
            u_mother = ?,
            u_course = ?,
            u_family = ?,
            staff_id = ?
         WHERE id = ?',
        [
            mb_substr($uCard, 0, 12),
            $fName,
            $lName,
            $father,
            mb_substr($joiningDate, 0, 12),
            $dob,
            mb_substr($gender, 0, 6),
            $email,
            mb_substr(preg_replace('/\D+/', '', $phone) ?: $phone, 0, 10),
            mb_substr($state, 0, 100),
            $dist,
            $village,
            $pincode,
            mb_substr($batchTiming, 0, 30),
            mb_substr($course, 0, 10),
            $lmcValid,
            mb_substr($staffId, 0, 12),
            $id,
        ]
    );

    Auth::logAudit('student.update', 'student_data', (string) $id);
    Response::success(['id' => $id], 'Student updated successfully.');
}

Response::error('Method not allowed.', 405);
