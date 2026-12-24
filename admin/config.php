<?php
/**
 * Legacy admin/config.php deprecated in Phase 5.
 * Use config/config.php and core/Database.php instead.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(410);
    header('Content-Type: text/plain; charset=utf-8');
}
exit('Deprecated legacy endpoint. Please use /Skillam/portal/admin/.');
