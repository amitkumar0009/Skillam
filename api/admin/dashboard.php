<?php
/**
 * Admin Dashboard API
 * Real-time counts, recent registrations, attendance summary, and chart series.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

Auth::requireApiAuth([ROLE_SUPER_ADMIN, ROLE_ADMIN]);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Method not allowed.', 405);
}

$range = (string) ($_GET['range'] ?? '30d');
$fromParam = trim((string) ($_GET['from'] ?? ''));
$toParam = trim((string) ($_GET['to'] ?? ''));

$toDate = date('Y-m-d');
$fromDate = match ($range) {
    '7d'  => date('Y-m-d', strtotime('-6 days')),
    '30d' => date('Y-m-d', strtotime('-29 days')),
    '90d' => date('Y-m-d', strtotime('-89 days')),
    '1y'  => date('Y-m-d', strtotime('-364 days')),
    'all' => '2000-01-01',
    default => date('Y-m-d', strtotime('-29 days')),
};

if ($fromParam !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromParam)) {
    $fromDate = $fromParam;
}
if ($toParam !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toParam)) {
    $toDate = $toParam;
}

$fromDt = $fromDate . ' 00:00:00';
$toDt   = $toDate . ' 23:59:59';

// Core counts
$totalStudents = (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM student_data')['c'] ?? 0);
$activeStudents = (int) (Database::fetchOne(
    "SELECT COUNT(*) AS c FROM student_data WHERE COALESCE(NULLIF(TRIM(u_family), ''), 'Approved') NOT IN ('Rejected', 'Inactive', 'Dropped')"
)['c'] ?? 0);

$pendingEnquiries = (int) (Database::fetchOne(
    "SELECT COUNT(*) AS c FROM enquiries WHERE status IN ('new','contacted','interested','applied','follow_up')"
)['c'] ?? 0);

$totalCourses = (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM courses WHERE is_active = 1')['c'] ?? 0);
$activeBatches = (int) (Database::fetchOne("SELECT COUNT(*) AS c FROM batches WHERE status IN ('active','upcoming')")['c'] ?? 0);
$totalFaculty = (int) (Database::fetchOne("SELECT COUNT(*) AS c FROM faculty_profiles WHERE status = 'active'")['c'] ?? 0);

$upcomingExams = 0;
try {
    $upcomingExams = (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM exam_tbl', [], 'exam')['c'] ?? 0);
} catch (Throwable $e) {
    $upcomingExams = 0;
}

// Recent registrations
$recentRegistrations = Database::fetchAll(
    'SELECT id, u_card, u_f_name, u_l_name, u_course, u_aadhar AS joining_date, u_mother AS batch_timing, u_family AS lmc_validation, uploaded
     FROM student_data
     ORDER BY id DESC
     LIMIT 8'
);

// Attendance summary in date range
$attRows = Database::fetchAll(
    'SELECT status, COUNT(*) AS cnt
     FROM attendance
     WHERE attendance_date BETWEEN ? AND ?
     GROUP BY status',
    [$fromDate, $toDate]
);
$attendanceSummary = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0, 'total' => 0];
foreach ($attRows as $r) {
    $st = (string) $r['status'];
    $cnt = (int) $r['cnt'];
    if (isset($attendanceSummary[$st])) {
        $attendanceSummary[$st] = $cnt;
    }
    $attendanceSummary['total'] += $cnt;
}

// Registrations trend (group by day if <= 45 days, else by month)
$diffDays = (int) round((strtotime($toDate) - strtotime($fromDate)) / 86400);
if ($diffDays <= 45) {
    $trendRows = Database::fetchAll(
        "SELECT DATE(uploaded) AS label, COUNT(*) AS cnt
         FROM student_data
         WHERE uploaded BETWEEN ? AND ?
         GROUP BY DATE(uploaded)
         ORDER BY label ASC",
        [$fromDt, $toDt]
    );
} else {
    $trendRows = Database::fetchAll(
        "SELECT DATE_FORMAT(uploaded, '%Y-%m') AS label, COUNT(*) AS cnt
         FROM student_data
         WHERE uploaded BETWEEN ? AND ?
         GROUP BY DATE_FORMAT(uploaded, '%Y-%m')
         ORDER BY label ASC",
        [$fromDt, $toDt]
    );
}

// Course distribution
$courseDist = Database::fetchAll(
    "SELECT COALESCE(NULLIF(TRIM(u_course), ''), 'Unspecified') AS label, COUNT(*) AS cnt
     FROM student_data
     GROUP BY COALESCE(NULLIF(TRIM(u_course), ''), 'Unspecified')
     ORDER BY cnt DESC
     LIMIT 8"
);

// Enquiry funnel
$funnelRows = Database::fetchAll(
    'SELECT status, COUNT(*) AS cnt FROM enquiries GROUP BY status'
);
$funnelMap = ['new' => 0, 'contacted' => 0, 'interested' => 0, 'applied' => 0, 'admitted' => 0, 'rejected' => 0];
foreach ($funnelRows as $r) {
    $k = (string) $r['status'];
    if ($k === 'follow_up') {
        $funnelMap['contacted'] += (int) $r['cnt'];
    } elseif ($k === 'converted') {
        $funnelMap['admitted'] += (int) $r['cnt'];
    } elseif ($k === 'closed') {
        $funnelMap['rejected'] += (int) $r['cnt'];
    } elseif (isset($funnelMap[$k])) {
        $funnelMap[$k] += (int) $r['cnt'];
    }
}

Response::success([
    'range' => ['from' => $fromDate, 'to' => $toDate, 'preset' => $range],
    'counts' => [
        'total_students'    => $totalStudents,
        'active_students'   => $activeStudents,
        'pending_enquiries' => $pendingEnquiries,
        'total_courses'     => $totalCourses,
        'active_batches'    => $activeBatches,
        'upcoming_exams'    => $upcomingExams,
        'total_faculty'     => $totalFaculty,
    ],
    'recent_registrations' => $recentRegistrations,
    'attendance_summary'   => $attendanceSummary,
    'charts' => [
        'registrations_trend' => $trendRows,
        'course_distribution' => $courseDist,
        'enquiry_funnel'      => $funnelMap,
    ],
]);
