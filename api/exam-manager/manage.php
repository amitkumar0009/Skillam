<?php
/**
 * Exam Manager & Admin Console API
 *
 * Manages exams, scheduling, negative marking, question bank (all 6 types),
 * descriptive/short-answer evaluation, result publishing, CSV report export,
 * and exam audit logs.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once CORE_PATH . '/ExamEngine.php';
require_once CORE_PATH . '/Notifier.php';

if (!Auth::check()) {
    Response::error('Authentication required.', 401);
}

$role = Auth::role() ?? ROLE_STUDENT;
if (!in_array($role, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_EXAM_MANAGER], true)) {
    Response::error('Forbidden: Exam Manager or Admin role required.', 403);
}

$user = Auth::user() ?? [];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $action = (string) ($_GET['action'] ?? 'overview');

        if ($action === 'overview') {
            $courses = Database::fetchAll('SELECT cou_id, cou_name FROM course_tbl ORDER BY cou_name ASC', [], 'exam');
            $exams = Database::fetchAll(
                "SELECT e.ex_id, e.cou_id, e.ex_title, e.ex_time_limit, e.ex_questlimit_display, e.ex_description, e.ex_created,
                        c.cou_name,
                        COALESCE(s.is_published, 1) AS is_published,
                        s.scheduled_start, s.scheduled_end, s.result_release_at,
                        COALESCE(s.results_published, 1) AS results_published,
                        COALESCE(s.negative_marking_enabled, 0) AS negative_marking_enabled,
                        COALESCE(s.default_marks, 1.00) AS default_marks,
                        COALESCE(s.default_negative_marks, 0.00) AS default_negative_marks,
                        COALESCE(s.pass_percentage, 50.00) AS pass_percentage,
                        COALESCE(s.shuffle_questions, 0) AS shuffle_questions,
                        COALESCE(s.max_attempts, 1) AS max_attempts,
                        (SELECT COUNT(*) FROM exam_question_tbl q WHERE q.exam_id = e.ex_id AND q.exam_status = 'active') AS question_count,
                        (SELECT COUNT(*) FROM exam_attempt ea WHERE ea.exam_id = e.ex_id) AS attempt_count,
                        (SELECT COUNT(*) FROM exam_answer_evaluations ev WHERE ev.exam_id = e.ex_id AND ev.evaluation_status = 'pending') AS pending_eval_count
                 FROM exam_tbl e
                 LEFT JOIN course_tbl c ON c.cou_id = e.cou_id
                 LEFT JOIN exam_settings s ON s.exam_id = e.ex_id
                 ORDER BY e.ex_id DESC",
                [],
                'exam'
            );

            $pendingEvaluations = Database::fetchAll(
                "SELECT ev.id, ev.exam_id, ev.exmne_id, ev.quest_id, ev.marks_awarded, ev.max_marks,
                        ev.evaluation_status, ev.feedback,
                        e.ex_title, ex.exmne_fullname, ex.exmne_email,
                        q.exam_question, COALESCE(m.question_type, 'descriptive') AS question_type,
                        COALESCE(sa.answer_text,
                            (SELECT a.exans_answer FROM exam_answers a
                             WHERE a.axmne_id = ev.exmne_id AND a.exam_id = ev.exam_id AND a.quest_id = ev.quest_id
                             ORDER BY a.exans_id DESC LIMIT 1)
                        ) AS student_answer
                 FROM exam_answer_evaluations ev
                 INNER JOIN exam_tbl e ON e.ex_id = ev.exam_id
                 INNER JOIN examinee_tbl ex ON ex.exmne_id = ev.exmne_id
                 INNER JOIN exam_question_tbl q ON q.eqt_id = ev.quest_id
                 LEFT JOIN exam_questions_meta m ON m.eqt_id = q.eqt_id
                 LEFT JOIN exam_session_answers sa ON sa.session_id = ev.session_id AND sa.quest_id = ev.quest_id
                 WHERE ev.evaluation_status = 'pending'
                 ORDER BY ev.id DESC
                 LIMIT 100",
                [],
                'exam'
            );

            $auditLogs = Database::fetchAll(
                "SELECT id, actor_user_id, actor_role, action, entity_type, entity_id, details_json, ip_address, created_at
                 FROM audit_logs
                 WHERE action LIKE 'exam.%'
                 ORDER BY id DESC
                 LIMIT 50",
                [],
                'admission'
            );

            Response::success([
                'courses'             => $courses,
                'exams'               => $exams,
                'pending_evaluations' => $pendingEvaluations,
                'audit_logs'          => $auditLogs,
            ]);
        }

        if ($action === 'questions') {
            $examId = (int) ($_GET['exam_id'] ?? 0);
            if ($examId <= 0) {
                Response::error('Invalid exam_id.', 400);
            }
            $questions = Database::fetchAll(
                "SELECT q.eqt_id, q.exam_id, q.exam_question, q.exam_ch1, q.exam_ch2, q.exam_ch3, q.exam_ch4,
                        q.exam_answer, q.exam_status,
                        COALESCE(m.question_type, 'single_mcq') AS question_type,
                        COALESCE(m.difficulty, 'medium') AS difficulty,
                        m.topic_tag,
                        COALESCE(m.marks, 1.00) AS marks,
                        COALESCE(m.negative_marks, 0.00) AS negative_marks,
                        m.explanation,
                        m.options_json
                 FROM exam_question_tbl q
                 LEFT JOIN exam_questions_meta m ON m.eqt_id = q.eqt_id
                 WHERE q.exam_id = ?
                 ORDER BY q.eqt_id DESC",
                [$examId],
                'exam'
            );
            Response::success(['questions' => $questions]);
        }

        if ($action === 'results') {
            $examId = (int) ($_GET['exam_id'] ?? 0);
            if ($examId <= 0) {
                Response::error('Invalid exam_id.', 400);
            }
            $rows = Database::fetchAll(
                "SELECT ea.examat_id, ea.exmne_id, ex.exmne_fullname, ex.exmne_email, c.cou_name,
                        ers.total_questions, ers.answered_count, ers.correct_count, ers.incorrect_count,
                        ers.unanswered_count, ers.pending_eval_count, ers.obtained_marks, ers.total_marks,
                        ers.percentage, ers.time_taken_seconds, ers.passed, ers.evaluated_at
                 FROM exam_attempt ea
                 INNER JOIN examinee_tbl ex ON ex.exmne_id = ea.exmne_id
                 LEFT JOIN course_tbl c ON c.cou_id = CAST(ex.exmne_course AS UNSIGNED)
                 LEFT JOIN exam_results_summary ers ON ers.exam_id = ea.exam_id AND ers.exmne_id = ea.exmne_id
                 WHERE ea.exam_id = ?
                 ORDER BY ea.examat_id DESC
                 LIMIT 500",
                [$examId],
                'exam'
            );
            Response::success(['results' => $rows]);
        }

        if ($action === 'export_csv') {
            $examId = (int) ($_GET['exam_id'] ?? 0);
            if ($examId <= 0) {
                Response::error('Invalid exam_id.', 400);
            }
            $exam = Database::fetchOne('SELECT ex_title FROM exam_tbl WHERE ex_id = ? LIMIT 1', [$examId], 'exam');
            $rows = Database::fetchAll(
                "SELECT ex.exmne_id, ex.exmne_fullname, ex.exmne_email,
                        COALESCE(ers.total_questions, 0) AS total_questions,
                        COALESCE(ers.answered_count, 0) AS answered_count,
                        COALESCE(ers.correct_count, 0) AS correct_count,
                        COALESCE(ers.incorrect_count, 0) AS incorrect_count,
                        COALESCE(ers.unanswered_count, 0) AS unanswered_count,
                        COALESCE(ers.obtained_marks, 0) AS obtained_marks,
                        COALESCE(ers.total_marks, 0) AS total_marks,
                        COALESCE(ers.percentage, 0) AS percentage,
                        COALESCE(ers.time_taken_seconds, 0) AS time_taken_seconds,
                        CASE WHEN ers.passed = 1 THEN 'PASS' WHEN ers.id IS NULL THEN 'LEGACY' ELSE 'FAIL' END AS result_status
                 FROM exam_attempt ea
                 INNER JOIN examinee_tbl ex ON ex.exmne_id = ea.exmne_id
                 LEFT JOIN exam_results_summary ers ON ers.exam_id = ea.exam_id AND ers.exmne_id = ea.exmne_id
                 WHERE ea.exam_id = ?
                 ORDER BY ea.examat_id DESC",
                [$examId],
                'exam'
            );

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="exam_' . $examId . '_results.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Exam', $exam['ex_title'] ?? ('Exam #' . $examId)]);
            fputcsv($out, ['Examinee ID', 'Full Name', 'Email', 'Total Qs', 'Answered', 'Correct', 'Incorrect', 'Unanswered', 'Obtained Marks', 'Total Marks', 'Percentage %', 'Time Taken (s)', 'Status']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['exmne_id'],
                    $r['exmne_fullname'],
                    $r['exmne_email'],
                    $r['total_questions'],
                    $r['answered_count'],
                    $r['correct_count'],
                    $r['incorrect_count'],
                    $r['unanswered_count'],
                    $r['obtained_marks'],
                    $r['total_marks'],
                    $r['percentage'],
                    $r['time_taken_seconds'],
                    $r['result_status'],
                ]);
            }
            fclose($out);
            exit;
        }

        Response::error('Unsupported GET action.', 400);
    }

    if ($method === 'POST') {
        $input = api_input();
        api_verify_csrf($input);
        $action = (string) ($input['action'] ?? '');

        if ($action === 'save_exam') {
            $examId = (int) ($input['exam_id'] ?? 0);
            $couId = (int) ($input['cou_id'] ?? 0);
            $title = trim((string) ($input['ex_title'] ?? ''));
            $timeLimit = max(1, (int) ($input['ex_time_limit'] ?? 30));
            $questLimit = max(1, (int) ($input['ex_questlimit_display'] ?? 20));
            $desc = trim((string) ($input['ex_description'] ?? ''));

            if ($title === '' || $couId <= 0) {
                Response::error('Exam title and course are required.', 400);
            }

            $isPublished = !empty($input['is_published']) ? 1 : 0;
            $schedStart = !empty($input['scheduled_start']) ? str_replace('T', ' ', trim((string) $input['scheduled_start'])) : null;
            $schedEnd = !empty($input['scheduled_end']) ? str_replace('T', ' ', trim((string) $input['scheduled_end'])) : null;
            $releaseAt = !empty($input['result_release_at']) ? str_replace('T', ' ', trim((string) $input['result_release_at'])) : null;
            $resultsPublished = !empty($input['results_published']) ? 1 : 0;
            $negEnabled = !empty($input['negative_marking_enabled']) ? 1 : 0;
            $defMarks = max(0.25, (float) ($input['default_marks'] ?? 1.0));
            $defNeg = max(0.0, (float) ($input['default_negative_marks'] ?? 0.0));
            $passPct = max(0.0, min(100.0, (float) ($input['pass_percentage'] ?? 50.0)));
            $shuffleQ = !empty($input['shuffle_questions']) ? 1 : 0;
            $maxAttempts = max(1, (int) ($input['max_attempts'] ?? 1));

            if ($examId > 0) {
                Database::execute(
                    'UPDATE exam_tbl SET cou_id = ?, ex_title = ?, ex_time_limit = ?, ex_questlimit_display = ?, ex_description = ? WHERE ex_id = ?',
                    [$couId, $title, (string) $timeLimit, $questLimit, $desc, $examId],
                    'exam'
                );
            } else {
                $examId = (int) Database::insert(
                    'INSERT INTO exam_tbl (cou_id, ex_title, ex_time_limit, ex_questlimit_display, ex_description) VALUES (?, ?, ?, ?, ?)',
                    [$couId, $title, (string) $timeLimit, $questLimit, $desc],
                    'exam'
                );
            }

            Database::execute(
                "INSERT INTO exam_settings
                    (exam_id, is_published, scheduled_start, scheduled_end, result_release_at, results_published,
                     negative_marking_enabled, default_marks, default_negative_marks, pass_percentage, shuffle_questions, max_attempts)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    is_published = VALUES(is_published),
                    scheduled_start = VALUES(scheduled_start),
                    scheduled_end = VALUES(scheduled_end),
                    result_release_at = VALUES(result_release_at),
                    results_published = VALUES(results_published),
                    negative_marking_enabled = VALUES(negative_marking_enabled),
                    default_marks = VALUES(default_marks),
                    default_negative_marks = VALUES(default_negative_marks),
                    pass_percentage = VALUES(pass_percentage),
                    shuffle_questions = VALUES(shuffle_questions),
                    max_attempts = VALUES(max_attempts)",
                [$examId, $isPublished, $schedStart, $schedEnd, $releaseAt, $resultsPublished, $negEnabled, $defMarks, $defNeg, $passPct, $shuffleQ, $maxAttempts],
                'exam'
            );

            Auth::logAudit('exam.saved', 'exam', (string) $examId, ['title' => $title]);
            if ($isPublished === 1) {
                Notifier::notifyExamCourseStudents(
                    $couId,
                    'exam_scheduled',
                    'Exam Scheduled: ' . $title,
                    $schedStart ? ('Starts: ' . $schedStart . ' | Duration: ' . $timeLimit . ' mins') : ('Duration: ' . $timeLimit . ' mins'),
                    BASE_URL . '/portal/student/exams.php'
                );
            }
            Response::success(['exam_id' => $examId], 'Examination saved successfully.');
        }

        if ($action === 'toggle_results') {
            $examId = (int) ($input['exam_id'] ?? 0);
            $published = !empty($input['results_published']) ? 1 : 0;
            if ($examId <= 0) {
                Response::error('Invalid exam_id.', 400);
            }
            Database::execute(
                'INSERT INTO exam_settings (exam_id, results_published) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE results_published = VALUES(results_published)',
                [$examId, $published],
                'exam'
            );
            Auth::logAudit('exam.results_toggled', 'exam', (string) $examId, ['results_published' => $published]);
            if ($published === 1) {
                $exRow = Database::fetchOne('SELECT ex_title FROM exam_tbl WHERE ex_id = ? LIMIT 1', [$examId], 'exam');
                $exTitle = (string) ($exRow['ex_title'] ?? ('Exam #' . $examId));
                $attempts = Database::fetchAll('SELECT DISTINCT exmne_id FROM exam_attempt WHERE exam_id = ?', [$examId], 'exam');
                foreach ($attempts as $att) {
                    Notifier::notifyExaminee(
                        (int) $att['exmne_id'],
                        'result_published',
                        'Result Published: ' . $exTitle,
                        'Your examination result is now available in the Student Portal.',
                        BASE_URL . '/portal/student/exams.php'
                    );
                }
            }
            Response::success(['exam_id' => $examId, 'results_published' => $published]);
        }

        if ($action === 'save_question') {
            $eqtId = (int) ($input['eqt_id'] ?? 0);
            $examId = (int) ($input['exam_id'] ?? 0);
            $qType = (string) ($input['question_type'] ?? 'single_mcq');
            if (!array_key_exists($qType, ExamEngine::QUESTION_TYPES)) {
                $qType = 'single_mcq';
            }
            $questionText = trim((string) ($input['exam_question'] ?? ''));
            $ch1 = trim((string) ($input['exam_ch1'] ?? ''));
            $ch2 = trim((string) ($input['exam_ch2'] ?? ''));
            $ch3 = trim((string) ($input['exam_ch3'] ?? ''));
            $ch4 = trim((string) ($input['exam_ch4'] ?? ''));
            $answer = trim((string) ($input['exam_answer'] ?? ''));
            $status = ($input['exam_status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
            $difficulty = in_array($input['difficulty'] ?? '', ['easy', 'medium', 'hard'], true) ? $input['difficulty'] : 'medium';
            $topicTag = trim((string) ($input['topic_tag'] ?? ''));
            $marks = max(0.25, (float) ($input['marks'] ?? 1.0));
            $negMarks = max(0.0, (float) ($input['negative_marks'] ?? 0.0));
            $explanation = trim((string) ($input['explanation'] ?? ''));
            $acceptedRaw = trim((string) ($input['accepted_answers'] ?? ''));

            if ($examId <= 0 || $questionText === '') {
                Response::error('Exam and question text are required.', 400);
            }

            if ($qType === 'true_false') {
                $ch1 = 'True';
                $ch2 = 'False';
                $ch3 = '';
                $ch4 = '';
            }

            $optionsMeta = [];
            if ($qType === 'multi_mcq' && $answer !== '') {
                $optionsMeta['correct_answers'] = array_values(array_filter(array_map('trim', explode(',', $answer))));
            }
            if ($qType === 'fill_blank' && $acceptedRaw !== '') {
                $optionsMeta['accepted_answers'] = array_values(array_filter(array_map('trim', explode('|', $acceptedRaw))));
            }
            $optionsJson = $optionsMeta !== [] ? json_encode($optionsMeta) : null;

            if ($eqtId > 0) {
                Database::execute(
                    'UPDATE exam_question_tbl
                     SET exam_question = ?, exam_ch1 = ?, exam_ch2 = ?, exam_ch3 = ?, exam_ch4 = ?, exam_answer = ?, exam_status = ?
                     WHERE eqt_id = ? AND exam_id = ?',
                    [$questionText, $ch1, $ch2, $ch3, $ch4, $answer, $status, $eqtId, $examId],
                    'exam'
                );
            } else {
                $eqtId = (int) Database::insert(
                    'INSERT INTO exam_question_tbl (exam_id, exam_question, exam_ch1, exam_ch2, exam_ch3, exam_ch4, exam_answer, exam_status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$examId, $questionText, $ch1, $ch2, $ch3, $ch4, $answer, $status],
                    'exam'
                );
            }

            Database::execute(
                "INSERT INTO exam_questions_meta
                    (eqt_id, question_type, difficulty, topic_tag, marks, negative_marks, explanation, options_json)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    question_type = VALUES(question_type),
                    difficulty = VALUES(difficulty),
                    topic_tag = VALUES(topic_tag),
                    marks = VALUES(marks),
                    negative_marks = VALUES(negative_marks),
                    explanation = VALUES(explanation),
                    options_json = VALUES(options_json)",
                [$eqtId, $qType, $difficulty, $topicTag !== '' ? $topicTag : null, $marks, $negMarks, $explanation !== '' ? $explanation : null, $optionsJson],
                'exam'
            );

            Auth::logAudit('exam.question_saved', 'exam_question', (string) $eqtId, ['exam_id' => $examId, 'type' => $qType]);
            Response::success(['eqt_id' => $eqtId], 'Question saved.');
        }

        if ($action === 'grade_descriptive') {
            $evalId = (int) ($input['eval_id'] ?? 0);
            $marksAwarded = (float) ($input['marks_awarded'] ?? 0);
            $feedback = trim((string) ($input['feedback'] ?? ''));

            $ev = Database::fetchOne('SELECT * FROM exam_answer_evaluations WHERE id = ? LIMIT 1', [$evalId], 'exam');
            if (!$ev) {
                Response::error('Evaluation record not found.', 404);
            }

            $maxMarks = (float) $ev['max_marks'];
            $marksAwarded = max(0.0, min($maxMarks, $marksAwarded));
            $isCorrect = $marksAwarded >= ($maxMarks * 0.5) ? 1 : 0;

            Database::execute(
                "UPDATE exam_answer_evaluations
                 SET marks_awarded = ?, is_correct = ?, evaluation_status = 'graded',
                     evaluator_user_id = ?, feedback = ?, evaluated_at = NOW()
                 WHERE id = ?",
                [$marksAwarded, $isCorrect, (int) ($user['id'] ?? 0), $feedback !== '' ? $feedback : null, $evalId],
                'exam'
            );

            ExamEngine::recalculateSummary((int) $ev['exam_id'], (int) $ev['exmne_id']);
            Auth::logAudit('exam.descriptive_graded', 'exam_answer_evaluation', (string) $evalId, [
                'exam_id' => (int) $ev['exam_id'],
                'exmne_id' => (int) $ev['exmne_id'],
                'marks' => $marksAwarded,
            ]);

            Response::success(['eval_id' => $evalId, 'marks_awarded' => $marksAwarded], 'Answer graded and score updated.');
        }

        Response::error('Unsupported POST action.', 400);
    }

    Response::error('Method not allowed.', 405);
} catch (Throwable $e) {
    Response::error(APP_DEBUG ? $e->getMessage() : 'An unexpected error occurred.', 500);
}
