<?php
/**
 * Legacy admin/student-details.php retired in Phase 5.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/config.php';
header('Location: ' . BASE_URL . '/portal/student/', true, 301);
exit;
