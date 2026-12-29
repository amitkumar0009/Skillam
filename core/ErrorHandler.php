<?php
/**
 * Global PHP Error, Exception & Fatal Shutdown Handler
 *
 * Ensures every uncaught exception, PHP error, or fatal shutdown produces:
 *  - A structured JSON error payload (`ok: false, message, errors?`) on API routes
 *  - A clean, Wine & Beige themed HTML error page/banner on Portal & Public pages
 *  - Full diagnostic logging to `storage/logs/app_errors.log`
 */

declare(strict_types=1);

class ErrorHandler
{
    private static bool $registered = false;
    private static string $mode = 'auto';

    /**
     * Register global error, exception, and shutdown handlers.
     *
     * @param string $mode 'api' | 'html' | 'auto'
     */
    public static function register(string $mode = 'auto'): void
    {
        self::$mode = $mode;

        if (self::$registered) {
            return;
        }
        self::$registered = true;

        // In API mode, never let PHP print raw HTML warnings/notices before JSON output
        if ($mode === 'api' || self::isApiRequest()) {
            ini_set('display_errors', '0');
        }

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    /**
     * Detect whether the current HTTP request expects a JSON API response.
     */
    public static function isApiRequest(): bool
    {
        if (self::$mode === 'api') {
            return true;
        }
        if (self::$mode === 'html') {
            return false;
        }

        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if (preg_match('#/api(?:/|$)#i', $uri) === 1) {
            return true;
        }

        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        if (stripos($accept, 'application/json') !== false) {
            return true;
        }

        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        if (stripos($contentType, 'application/json') !== false) {
            return true;
        }

        $xhr = (string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        if (strcasecmp($xhr, 'XMLHttpRequest') === 0) {
            return true;
        }

        return false;
    }

    /**
     * Handle PHP errors (warnings, notices, user errors).
     *
     * @throws ErrorException
     */
    public static function handleError(int $severity, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        $fatalSeverities = E_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR | E_CORE_ERROR | E_COMPILE_ERROR;
        if (($severity & $fatalSeverities) !== 0) {
            throw new ErrorException($message, 0, $severity, $file, $line);
        }

        // Non-fatal warnings/notices: log cleanly without corrupting JSON/HTML output
        self::logMessage(sprintf(
            '[PHP %s] %s in %s:%d',
            self::severityName($severity),
            $message,
            $file,
            $line
        ));

        return true;
    }

    /**
     * Handle any uncaught Throwable.
     */
    public static function handleException(Throwable $e): void
    {
        $ref = 'ERR-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $status = self::resolveHttpStatus($e);

        self::logMessage(sprintf(
            '[%s] Uncaught %s (%d): %s in %s:%d | URI: %s | Method: %s%s%s',
            $ref,
            get_class($e),
            $status,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            (string) ($_SERVER['REQUEST_URI'] ?? '-'),
            (string) ($_SERVER['REQUEST_METHOD'] ?? '-'),
            PHP_EOL,
            $e->getTraceAsString()
        ));

        $userMessage = self::buildUserMessage($e, $ref);

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "[{$ref}] {$e->getMessage()} in {$e->getFile()}:{$e->getLine()}" . PHP_EOL);
            return;
        }

        self::clearOutputBuffers();

        if (self::isApiRequest()) {
            $errors = [];
            if (defined('APP_DEBUG') && APP_DEBUG) {
                $errors['reference'] = $ref;
                $errors['exception'] = get_class($e);
                $errors['file'] = basename($e->getFile()) . ':' . $e->getLine();
            } else {
                $errors['reference'] = $ref;
            }
            Response::error($userMessage, $status, $errors);
            return;
        }

        self::renderHtmlError($status, $userMessage, $ref, $e);
    }

    /**
     * Catch fatal errors (E_ERROR, E_PARSE, etc.) on shutdown.
     */
    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error === null) {
            return;
        }

        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
        if (!in_array($error['type'], $fatalTypes, true)) {
            return;
        }

        $ref = 'ERR-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        self::logMessage(sprintf(
            '[%s] Fatal %s: %s in %s:%d | URI: %s',
            $ref,
            self::severityName($error['type']),
            $error['message'],
            $error['file'],
            $error['line'],
            (string) ($_SERVER['REQUEST_URI'] ?? '-')
        ));

        if (PHP_SAPI === 'cli') {
            return;
        }

        self::clearOutputBuffers();

        $isDebug = defined('APP_DEBUG') && APP_DEBUG;
        $message = $isDebug
            ? sprintf('Fatal error: %s in %s:%d (%s)', $error['message'], basename($error['file']), $error['line'], $ref)
            : sprintf('A critical server error occurred. Please try again. (Ref: %s)', $ref);

        if (self::isApiRequest()) {
            Response::error($message, 500, ['reference' => $ref]);
            return;
        }

        self::renderHtmlError(500, $message, $ref, null);
    }

    private static function resolveHttpStatus(Throwable $e): int
    {
        if ($e instanceof InvalidArgumentException) {
            return 400;
        }
        $code = (int) $e->getCode();
        if ($code >= 400 && $code <= 599) {
            return $code;
        }
        return 500;
    }

    private static function buildUserMessage(Throwable $e, string $ref): string
    {
        $isDebug = defined('APP_DEBUG') && APP_DEBUG;

        if ($e instanceof PDOException) {
            return $isDebug
                ? sprintf('Database error: %s (%s)', $e->getMessage(), $ref)
                : sprintf('A database error occurred while processing your request. Please try again. (Ref: %s)', $ref);
        }

        if ($e instanceof InvalidArgumentException || $e instanceof RuntimeException) {
            $msg = trim($e->getMessage());
            if ($msg !== '') {
                return $isDebug ? "{$msg} ({$ref})" : $msg;
            }
        }

        return $isDebug
            ? sprintf('%s: %s (%s)', get_class($e), $e->getMessage(), $ref)
            : sprintf('Something went wrong on the server. Please try again. (Ref: %s)', $ref);
    }

    private static function clearOutputBuffers(): void
    {
        if (headers_sent()) {
            return;
        }
        while (ob_get_level() > 0) {
            if (!@ob_end_clean()) {
                break;
            }
        }
    }

    private static function renderHtmlError(int $status, string $message, string $ref, ?Throwable $e): void
    {
        $alreadySent = headers_sent();
        if (!$alreadySent) {
            http_response_code($status);
            header('Content-Type: text/html; charset=utf-8');
        }

        $homeUrl = defined('PUBLIC_URL') ? PUBLIC_URL . '/index.php' : '/Skillam/public/index.php';
        $safeMsg = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $safeRef = htmlspecialchars($ref, ENT_QUOTES, 'UTF-8');
        $isDebug = defined('APP_DEBUG') && APP_DEBUG;
        $traceHtml = '';
        if ($isDebug && $e !== null) {
            $traceText = htmlspecialchars($e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString(), ENT_QUOTES, 'UTF-8');
            $traceHtml = '<details style="margin-top:1rem;text-align:left;background:#FAF7F0;border:1px solid #E8DCC8;border-radius:8px;padding:0.75rem;"><summary style="cursor:pointer;font-weight:600;color:#512333;">Technical Details (Local Debug)</summary><pre style="white-space:pre-wrap;word-break:break-word;font-size:0.78rem;margin:0.5rem 0 0;color:#2B2528;">' . $traceText . '</pre></details>';
        }

        // If headers were already sent mid-page, render a clean inline error alert
        if ($alreadySent) {
            echo '<div role="alert" style="margin:1rem auto;max-width:720px;padding:1rem 1.25rem;background:#FDF2F4;border:1px solid #B83A4B;border-radius:10px;color:#7F1D2B;font-family:Inter,system-ui,sans-serif;">'
                . '<strong style="display:block;margin-bottom:0.25rem;">Something went wrong</strong>'
                . '<div>' . $safeMsg . '</div>'
                . $traceHtml
                . '</div>';
            exit;
        }

        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">'
            . '<title>Error ' . $status . ' | Skillam</title>'
            . '<style>'
            . 'body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1.5rem;background:#FAF7F0;color:#2B2528;font-family:Inter,system-ui,-apple-system,sans-serif;}'
            . '.err-card{max-width:540px;width:100%;background:#fff;border:1px solid #E8DCC8;border-radius:16px;padding:2rem;box-shadow:0 10px 30px rgba(81,35,51,0.08);text-align:center;}'
            . '.err-badge{display:inline-flex;align-items:center;justify-content:center;width:56px;height:56px;border-radius:50%;background:#FDF2F4;color:#B83A4B;font-size:1.5rem;font-weight:700;margin-bottom:1rem;}'
            . 'h1{margin:0 0 0.5rem;font-size:1.35rem;color:#512333;}'
            . 'p{margin:0 0 1.25rem;color:#6B5E63;line-height:1.55;font-size:0.95rem;}'
            . '.err-ref{font-size:0.78rem;color:#6B5E63;margin-bottom:1.25rem;}'
            . '.err-actions{display:flex;gap:0.75rem;justify-content:center;flex-wrap:wrap;}'
            . '.btn{display:inline-flex;align-items:center;gap:0.4rem;padding:0.65rem 1.2rem;border-radius:999px;font-size:0.88rem;font-weight:600;text-decoration:none;cursor:pointer;border:1px solid transparent;}'
            . '.btn-primary{background:#722F45;color:#fff;}'
            . '.btn-secondary{background:#F5EFE5;color:#512333;border-color:#E8DCC8;}'
            . '</style></head><body>'
            . '<div class="err-card" role="alert">'
            . '<div class="err-badge">!</div>'
            . '<h1>Unable to Complete Request</h1>'
            . '<p>' . $safeMsg . '</p>'
            . '<div class="err-ref">Reference: <code>' . $safeRef . '</code></div>'
            . '<div class="err-actions">'
            . '<button type="button" class="btn btn-secondary" onclick="history.back()">Go Back</button>'
            . '<a class="btn btn-primary" href="' . htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') . '">Go to Home</a>'
            . '</div>'
            . $traceHtml
            . '</div></body></html>';
        exit;
    }

    private static function logMessage(string $line): void
    {
        $logDir = defined('LOG_PATH') ? LOG_PATH : (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs');
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        $logFile = $logDir . DIRECTORY_SEPARATOR . 'app_errors.log';
        $entry = '[' . date('Y-m-d H:i:s') . '] ' . $line . PHP_EOL;
        @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
    }

    private static function severityName(int $severity): string
    {
        return match ($severity) {
            E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR => 'ERROR',
            E_WARNING, E_CORE_WARNING, E_COMPILE_WARNING, E_USER_WARNING => 'WARNING',
            E_PARSE => 'PARSE',
            E_NOTICE, E_USER_NOTICE => 'NOTICE',
            E_DEPRECATED, E_USER_DEPRECATED => 'DEPRECATED',
            E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR',
            default => 'UNKNOWN',
        };
    }
}
