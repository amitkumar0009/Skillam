<?php
/**
 * Admin Courses Management API
 * CRUD for courses, categories, curriculum, duration, fees, and eligibility.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

Auth::requireApiAuth([ROLE_SUPER_ADMIN, ROLE_ADMIN]);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $q = trim((string) ($_GET['q'] ?? ''));
    $category = trim((string) ($_GET['category'] ?? ''));

    $where = [];
    $params = [];
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(c.course_code LIKE ? OR c.title LIKE ? OR c.description LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    if ($category !== '') {
        $where[] = 'c.category = ?';
        $params[] = $category;
    }
    $sqlWhere = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

    $courses = Database::fetchAll(
        "SELECT c.*,
                (SELECT COUNT(*) FROM batches b WHERE b.course_code = c.course_code) AS batch_count
         FROM courses c
         {$sqlWhere}
         ORDER BY c.id ASC",
        $params
    );

    $categories = array_column(
        Database::fetchAll("SELECT DISTINCT category FROM courses WHERE category != '' ORDER BY category ASC"),
        'category'
    );

    Response::success(['courses' => $courses, 'categories' => $categories]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($input['action'] ?? 'save');

    if ($action === 'delete') {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::error('Invalid course ID.', 422);
        }
        Database::execute('DELETE FROM courses WHERE id = ?', [$id]);
        Auth::logAudit('course.delete', 'courses', (string) $id);
        Response::success([], 'Course deleted.');
    }

    $id          = (int) ($input['id'] ?? 0);
    $courseCode  = strtolower(trim((string) ($input['course_code'] ?? '')));
    $courseCode  = preg_replace('/[^a-z0-9_-]/', '-', $courseCode) ?: '';
    $title       = trim((string) ($input['title'] ?? ''));
    $category    = trim((string) ($input['category'] ?? 'General'));
    $duration    = trim((string) ($input['duration'] ?? ''));
    $fees        = (float) ($input['fees'] ?? 0);
    $eligibility = trim((string) ($input['eligibility'] ?? ''));
    $curriculum  = trim((string) ($input['curriculum'] ?? ''));
    $description = trim((string) ($input['description'] ?? ''));
    $isActive    = isset($input['is_active']) ? (int) (bool) $input['is_active'] : 1;

    if ($courseCode === '' || $title === '') {
        Response::error('Course code and title are required.', 422);
    }

    if ($id > 0) {
        Database::execute(
            'UPDATE courses
             SET course_code = ?, title = ?, category = ?, duration = ?, fees = ?, eligibility = ?, curriculum = ?, description = ?, is_active = ?
             WHERE id = ?',
            [$courseCode, $title, $category, $duration, $fees, $eligibility, $curriculum, $description, $isActive, $id]
        );
        Auth::logAudit('course.update', 'courses', (string) $id, ['course_code' => $courseCode]);
        Response::success(['id' => $id], 'Course updated.');
    }

    $newId = Database::insert(
        'INSERT INTO courses (course_code, title, category, duration, fees, eligibility, curriculum, description, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$courseCode, $title, $category, $duration, $fees, $eligibility, $curriculum, $description, $isActive]
    );
    Auth::logAudit('course.create', 'courses', $newId, ['course_code' => $courseCode]);
    Response::success(['id' => (int) $newId], 'Course created.', 201);
}

Response::error('Method not allowed.', 405);
