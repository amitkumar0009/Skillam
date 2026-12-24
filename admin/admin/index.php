<?php
/**
 * Legacy admin/admin/ entrypoint retired in Phase 5.
 */
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/config.php';
header('Location: ' . BASE_URL . '/portal/admin/', true, 301);
exit;
