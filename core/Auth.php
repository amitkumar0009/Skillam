<?php
/**
 * Unified Authentication & Role-Based Access Control (RBAC) Helper
 *
 * Supports:
 *  - Staff/Admin accounts (`skil3775_admission.users` + `user_roles`)
 *  - Examinee accounts (`skil3775_skillam_test.examinee_tbl`) with seamless
 *    plaintext -> password_hash() upgrade on first login
 *  - Student ID records (`skil3775_admission.student_data`) via U-Card + DOB
 *    verification or activated password (`student_auth`)
 *  - Password resets (`skil3775_admission.password_resets`)
 */

declare(strict_types=1);

class Auth
{
    private const SESSION_USER_KEY = '_skillam_user';
    private const RESET_EXPIRY_MINUTES = 30;

    /**
     * Start a hardened PHP session if not already active.
     */
    public static function startSession(): void
    {
        if (PHP_SAPI === 'cli') {
            if (!isset($_SESSION) || !is_array($_SESSION)) {
                $_SESSION = [];
            }
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        session_name(defined('SESSION_NAME') ? SESSION_NAME : 'SKILLAM_SESSID');
        session_set_cookie_params([
            'lifetime' => defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 7200,
            'path'     => '/',
            'domain'   => '',
            'secure'   => defined('SESSION_COOKIE_SECURE') ? SESSION_COOKIE_SECURE : false,
            'httponly' => defined('SESSION_COOKIE_HTTPONLY') ? SESSION_COOKIE_HTTPONLY : true,
            'samesite' => defined('SESSION_COOKIE_SAMESITE') ? SESSION_COOKIE_SAMESITE : 'Lax',
        ]);

        session_start();
    }

    /**
     * Normalize legacy/alias role names to canonical RBAC roles.
     */
    public static function normalizeRole(string $role): string
    {
        $role = strtolower(trim($role));
        return match ($role) {
            'counselor', 'counsellor' => 'counsellor',
            'faculty', 'teacher'      => 'teacher',
            'examinee', 'student'     => 'student',
            'exam_manager'            => 'exam_manager',
            'super_admin'             => 'super_admin',
            'admin'                   => 'admin',
            default                   => 'student',
        };
    }

    /**
     * Log in a user and regenerate the session ID to prevent session fixation.
     *
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        self::startSession();
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION[self::SESSION_USER_KEY] = [
            'id'              => (int) $user['id'],
            'username'        => (string) $user['username'],
            'role'            => self::normalizeRole((string) $user['role']),
            'name'            => (string) ($user['name'] ?? $user['username']),
            'email'           => (string) ($user['email'] ?? ''),
            'account_type'    => (string) ($user['account_type'] ?? 'staff'),
            'u_card'          => isset($user['u_card']) ? (string) $user['u_card'] : null,
            'exmne_id'        => isset($user['exmne_id']) ? (int) $user['exmne_id'] : null,
            'student_data_id' => isset($user['student_data_id']) ? (int) $user['student_data_id'] : null,
            'logged_at'       => time(),
        ];
    }

    /**
     * Destroy the current authenticated session and expire its cookie.
     */
    public static function logout(): void
    {
        self::startSession();

        if (isset($_SESSION[self::SESSION_USER_KEY])) {
            self::logAudit('auth.logout', (string) ($_SESSION[self::SESSION_USER_KEY]['account_type'] ?? 'user'), (string) ($_SESSION[self::SESSION_USER_KEY]['id'] ?? ''));
        }

        unset($_SESSION[self::SESSION_USER_KEY]);

        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'] ?: '/',
                    'domain'   => $params['domain'] ?: '',
                    'secure'   => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]);
            }
            session_destroy();
        }
    }

    /**
     * Check if a user is currently authenticated.
     */
    public static function check(): bool
    {
        self::startSession();
        return isset($_SESSION[self::SESSION_USER_KEY]['id']);
    }

    /**
     * Return the current authenticated user array, or null.
     *
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        self::startSession();
        return $_SESSION[self::SESSION_USER_KEY] ?? null;
    }

    /**
     * Return the current user's ID, or null.
     */
    public static function id(): ?int
    {
        $user = self::user();
        return $user !== null ? (int) $user['id'] : null;
    }

    /**
     * Return the current user's normalized role, or null.
     */
    public static function role(): ?string
    {
        $user = self::user();
        return $user !== null ? (string) $user['role'] : null;
    }

    /**
     * Check if the current user has one of the allowed roles.
     *
     * @param string|array<int, string> $roles
     */
    public static function hasRole($roles): bool
    {
        $currentRole = self::role();
        if ($currentRole === null) {
            return false;
        }

        $allowed = array_map([self::class, 'normalizeRole'], is_array($roles) ? $roles : [$roles]);
        return in_array($currentRole, $allowed, true);
    }

    /**
     * Check if the current user's role level meets or exceeds a minimum role.
     */
    public static function hasMinRole(string $minRole): bool
    {
        $currentRole = self::role();
        if ($currentRole === null || !defined('APP_ROLES')) {
            return false;
        }

        $currentLevel = APP_ROLES[$currentRole]['level'] ?? 0;
        $requiredLevel = APP_ROLES[self::normalizeRole($minRole)]['level'] ?? PHP_INT_MAX;

        return $currentLevel >= $requiredLevel;
    }

    /**
     * Return the default portal dashboard URL for a role.
     */
    public static function dashboardUrl(?string $role = null): string
    {
        $base = defined('BASE_URL') ? BASE_URL : '/Skillam';
        $resolved = self::normalizeRole($role ?? (self::role() ?? 'student'));

        return match ($resolved) {
            'super_admin', 'admin' => $base . '/portal/admin/',
            'counsellor'           => $base . '/portal/counsellor/',
            'teacher'              => $base . '/portal/teacher/',
            'exam_manager'         => $base . '/portal/exam-manager/',
            default                => $base . '/portal/student/',
        };
    }

    /**
     * Require authentication (and optionally specific roles), otherwise abort/redirect.
     *
     * @param string|array<int, string>|null $roles
     */
    public static function requireAuth($roles = null, bool $jsonResponse = false): void
    {
        $base = defined('BASE_URL') ? BASE_URL : '/Skillam';

        if (!self::check()) {
            if ($jsonResponse && class_exists('Response')) {
                Response::error('Authentication required.', 401);
            }
            http_response_code(401);
            $redirect = isset($_SERVER['REQUEST_URI']) ? '?redirect=' . urlencode((string) $_SERVER['REQUEST_URI']) : '';
            header('Location: ' . $base . '/portal/auth/login.php' . $redirect);
            exit;
        }

        if ($roles !== null && !self::hasRole($roles)) {
            self::logAudit('auth.access_denied', 'route', (string) ($_SERVER['REQUEST_URI'] ?? ''), [
                'required_roles' => is_array($roles) ? $roles : [$roles],
                'actual_role'    => self::role(),
            ]);

            if ($jsonResponse && class_exists('Response')) {
                Response::error('Access denied for your role.', 403);
            }
            http_response_code(403);
            self::renderForbiddenPage();
            exit;
        }
    }

    /**
     * Convenience middleware for portal pages requiring specific roles.
     *
     * @param string|array<int, string> $roles
     */
    public static function requireRole($roles, bool $jsonResponse = false): void
    {
        self::requireAuth($roles, $jsonResponse);
    }

    /**
     * Convenience middleware for JSON API endpoints.
     *
     * @param string|array<int, string>|null $roles
     */
    public static function requireApiAuth($roles = null): void
    {
        self::requireAuth($roles, true);
    }

    /**
     * Render a clean Wine & Beige 403 Forbidden page for unauthorized portal access.
     */
    private static function renderForbiddenPage(): void
    {
        $base = defined('BASE_URL') ? BASE_URL : '/Skillam';
        $assets = defined('ASSETS_URL') ? ASSETS_URL : ($base . '/public/assets');
        $dashboard = self::dashboardUrl();
        $role = htmlspecialchars((string) (self::role() ?? 'guest'), ENT_QUOTES, 'UTF-8');

        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>403 Access Denied | Skillam</title>'
            . '<link rel="stylesheet" href="' . htmlspecialchars($assets . '/css/design-system.css', ENT_QUOTES, 'UTF-8') . '">'
            . '<link rel="stylesheet" href="' . htmlspecialchars($assets . '/css/components.css', ENT_QUOTES, 'UTF-8') . '">'
            . '</head><body style="background:var(--color-warm-cream);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1.5rem;">'
            . '<main class="card" style="max-width:440px;width:100%;padding:2rem;text-align:center;border:1px solid var(--color-border);border-radius:var(--radius-xl);background:var(--color-white);box-shadow:var(--shadow-md);">'
            . '<div style="width:56px;height:56px;margin:0 auto 1rem;border-radius:999px;background:var(--color-danger-soft);color:var(--color-danger);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:1.25rem;">403</div>'
            . '<h1 style="margin:0 0 0.5rem;font-family:var(--font-serif);color:var(--color-deep-wine);font-size:1.5rem;">Access Denied</h1>'
            . '<p style="margin:0 0 1.25rem;color:var(--color-text-muted);font-size:0.95rem;">Your current role (<strong>' . $role . '</strong>) does not have permission to view this page.</p>'
            . '<a href="' . htmlspecialchars($dashboard, ENT_QUOTES, 'UTF-8') . '" class="btn btn-primary btn-block">Go to My Dashboard</a>'
            . '</main></body></html>';
    }

    /**
     * Resolve a staff/admin user's normalized role from user_roles (defaults to admin for legacy users).
     */
    public static function resolveStaffRole(int $userId, ?string $username = null): string
    {
        if (!class_exists('Database')) {
            return 'admin';
        }

        $row = Database::fetchOne(
            'SELECT role FROM user_roles WHERE user_id = ? LIMIT 1',
            [$userId],
            'admission'
        );

        if ($row && !empty($row['role'])) {
            return self::normalizeRole((string) $row['role']);
        }

        if ($username !== null && strtolower(trim($username)) === 'admin') {
            return 'super_admin';
        }

        return 'admin';
    }

    /**
     * Authenticate a staff/admin account against `skil3775_admission.users`.
     *
     * @return array{ok:bool, message:string, user?:array<string,mixed>}
     */
    public static function attemptStaffLogin(string $username, string $password): array
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return ['ok' => false, 'message' => 'Please enter both username and password.'];
        }

        $row = Database::fetchOne(
            'SELECT id, username, password FROM users WHERE username = ? LIMIT 1',
            [$username],
            'admission'
        );

        if (!$row || !password_verify($password, (string) $row['password'])) {
            self::logAudit('auth.login_failed', 'staff', $username);
            return ['ok' => false, 'message' => 'Invalid staff username or password.'];
        }

        if (password_needs_rehash((string) $row['password'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            Database::execute('UPDATE users SET password = ? WHERE id = ?', [$newHash, (int) $row['id']], 'admission');
        }

        $role = self::resolveStaffRole((int) $row['id'], (string) $row['username']);
        $user = [
            'id'           => (int) $row['id'],
            'username'     => (string) $row['username'],
            'role'         => $role,
            'name'         => (string) $row['username'],
            'email'        => '',
            'account_type' => 'staff',
        ];

        self::login($user);
        self::logAudit('auth.login_success', 'staff', (string) $row['id'], ['role' => $role]);

        return ['ok' => true, 'message' => 'Signed in successfully.', 'user' => self::user()];
    }

    /**
     * Authenticate an examinee against `skil3775_skillam_test.examinee_tbl`.
     * Seamlessly upgrades legacy plaintext passwords to password_hash() on first login.
     *
     * @return array{ok:bool, message:string, user?:array<string,mixed>, upgraded?:bool}
     */
    public static function attemptExamineeLogin(string $email, string $password): array
    {
        $email = trim($email);
        if ($email === '' || $password === '') {
            return ['ok' => false, 'message' => 'Please enter both email and password.'];
        }

        $row = Database::fetchOne(
            'SELECT exmne_id, exmne_fullname, exmne_email, exmne_password, exmne_status
             FROM examinee_tbl
             WHERE exmne_email = ?
             LIMIT 1',
            [$email],
            'exam'
        );

        if (!$row) {
            self::logAudit('auth.login_failed', 'examinee', $email);
            return ['ok' => false, 'message' => 'Invalid examinee email or password.'];
        }

        if (strtolower((string) ($row['exmne_status'] ?? 'active')) !== 'active') {
            return ['ok' => false, 'message' => 'This examinee account is currently inactive. Please contact Skillam support.'];
        }

        $stored = (string) $row['exmne_password'];
        $info = password_get_info($stored);
        $upgraded = false;

        if ($info['algo'] !== null) {
            $valid = password_verify($password, $stored);
            if ($valid && password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                Database::execute('UPDATE examinee_tbl SET exmne_password = ? WHERE exmne_id = ?', [$newHash, (int) $row['exmne_id']], 'exam');
            }
        } else {
            // Legacy plaintext comparison + seamless upgrade to password_hash()
            $valid = hash_equals($stored, $password);
            if ($valid) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                Database::execute('UPDATE examinee_tbl SET exmne_password = ? WHERE exmne_id = ?', [$newHash, (int) $row['exmne_id']], 'exam');
                $upgraded = true;
            }
        }

        if (!$valid) {
            self::logAudit('auth.login_failed', 'examinee', $email);
            return ['ok' => false, 'message' => 'Invalid examinee email or password.'];
        }

        $user = [
            'id'           => (int) $row['exmne_id'],
            'username'     => (string) $row['exmne_email'],
            'role'         => 'student',
            'name'         => trim((string) $row['exmne_fullname']) ?: (string) $row['exmne_email'],
            'email'        => (string) $row['exmne_email'],
            'account_type' => 'examinee',
            'exmne_id'     => (int) $row['exmne_id'],
        ];

        self::login($user);
        self::logAudit('auth.login_success', 'examinee', (string) $row['exmne_id'], ['password_upgraded' => $upgraded]);

        return [
            'ok'       => true,
            'message'  => 'Signed in successfully.',
            'user'     => self::user(),
            'upgraded' => $upgraded,
        ];
    }

    /**
     * Normalize date strings (YYYY-MM-DD, DD-MM-YYYY, DD/MM/YYYY) to YYYY-MM-DD for DOB matching.
     */
    public static function normalizeDate(string $input): ?string
    {
        $input = trim($input);
        if ($input === '') {
            return null;
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $fmt) {
            $dt = DateTimeImmutable::createFromFormat('!' . $fmt, $input);
            if ($dt !== false && $dt->format($fmt) === $input) {
                return $dt->format('Y-m-d');
            }
        }

        $ts = strtotime($input);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    /**
     * Single smart login: automatically authenticates Students (U-Card or Examinee Email)
     * and Staff/Admins (Username) from one unified login form.
     *
     * @return array{ok:bool, message:string, user?:array<string,mixed>}
     */
    public static function attemptUnifiedLogin(string $identifier, string $credential): array
    {
        $identifier = trim($identifier);
        $credential = trim($credential);

        if ($identifier === '' || $credential === '') {
            return ['ok' => false, 'message' => 'Please enter your Student ID, Email, or Username and your Password or Date of Birth.'];
        }

        if (str_contains($identifier, '@')) {
            $ex = Database::fetchOne(
                'SELECT exmne_id FROM examinee_tbl WHERE exmne_email = ? LIMIT 1',
                [$identifier],
                'exam'
            );
            if ($ex) {
                return self::attemptExamineeLogin($identifier, $credential);
            }

            $staff = Database::fetchOne(
                'SELECT id FROM users WHERE username = ? LIMIT 1',
                [$identifier],
                'admission'
            );
            if ($staff) {
                return self::attemptStaffLogin($identifier, $credential);
            }

            self::logAudit('auth.login_failed', 'unified', $identifier);
            return ['ok' => false, 'message' => 'Invalid Email, Username, or Password.'];
        }

        $student = Database::fetchOne(
            'SELECT id FROM student_data WHERE u_card = ? LIMIT 1',
            [$identifier],
            'admission'
        );
        if ($student) {
            return self::attemptStudentCardLogin($identifier, $credential);
        }

        $staff = Database::fetchOne(
            'SELECT id FROM users WHERE username = ? LIMIT 1',
            [$identifier],
            'admission'
        );
        if ($staff) {
            return self::attemptStaffLogin($identifier, $credential);
        }

        self::logAudit('auth.login_failed', 'unified', $identifier);
        return ['ok' => false, 'message' => 'Invalid Student ID, Username, or Password / Date of Birth.'];
    }

    /**
     * Unified student authentication: supports both Student ID (U-Card + DOB/Password)
     * and Examinee (Email + Password) through a single Student Login form.
     *
     * @return array{ok:bool, message:string, user?:array<string,mixed>}
     */
    public static function attemptStudentLogin(string $identifier, string $credential): array
    {
        $identifier = trim($identifier);
        $credential = trim($credential);

        if ($identifier === '' || $credential === '') {
            return ['ok' => false, 'message' => 'Please enter your Student ID (U-Card) or Email, and your Password or Date of Birth.'];
        }

        if (str_contains($identifier, '@')) {
            return self::attemptExamineeLogin($identifier, $credential);
        }

        return self::attemptStudentCardLogin($identifier, $credential);
    }

    /**
     * Authenticate or activate a student using `student_data` (u_card + DOB or activated password).
     *
     * @return array{ok:bool, message:string, user?:array<string,mixed>}
     */
    public static function attemptStudentCardLogin(string $uCard, string $credential): array
    {
        $uCard = trim($uCard);
        $credential = trim($credential);

        if ($uCard === '' || $credential === '') {
            return ['ok' => false, 'message' => 'Please enter your Student ID (U-Card) and Date of Birth or Password.'];
        }

        $student = Database::fetchOne(
            'SELECT id, u_card, u_f_name, u_l_name, u_birthday, u_email, u_course
             FROM student_data
             WHERE u_card = ?
             LIMIT 1',
            [$uCard],
            'admission'
        );

        if (!$student) {
            self::logAudit('auth.login_failed', 'student', $uCard);
            return ['ok' => false, 'message' => 'Student ID (U-Card) not found.'];
        }

        $authRow = Database::fetchOne(
            'SELECT id, password_hash, examinee_id FROM student_auth WHERE u_card = ? LIMIT 1',
            [$uCard],
            'admission'
        );

        $verified = false;
        if ($authRow && !empty($authRow['password_hash']) && password_verify($credential, (string) $authRow['password_hash'])) {
            $verified = true;
        } else {
            $storedDob = self::normalizeDate((string) $student['u_birthday']);
            $inputDob = self::normalizeDate($credential);
            if ($storedDob !== null && $inputDob !== null && hash_equals($storedDob, $inputDob)) {
                $verified = true;
            }
        }

        if (!$verified) {
            self::logAudit('auth.login_failed', 'student', $uCard);
            return ['ok' => false, 'message' => 'Invalid Date of Birth or Password for this Student ID.'];
        }

        // Record/update activation in student_auth
        if ($authRow) {
            Database::execute('UPDATE student_auth SET last_login_at = NOW() WHERE id = ?', [(int) $authRow['id']], 'admission');
        } else {
            Database::insert(
                'INSERT INTO student_auth (student_data_id, u_card, last_login_at) VALUES (?, ?, NOW())',
                [(int) $student['id'], $uCard],
                'admission'
            );
        }

        $fullName = trim((string) $student['u_f_name'] . ' ' . (string) $student['u_l_name']);
        $user = [
            'id'              => (int) $student['id'],
            'username'        => (string) $student['u_card'],
            'role'            => 'student',
            'name'            => $fullName !== '' ? $fullName : (string) $student['u_card'],
            'email'           => trim((string) ($student['u_email'] ?? '')),
            'account_type'    => 'student',
            'u_card'          => (string) $student['u_card'],
            'student_data_id' => (int) $student['id'],
            'exmne_id'        => $authRow && !empty($authRow['examinee_id']) ? (int) $authRow['examinee_id'] : null,
        ];

        self::login($user);
        self::logAudit('auth.login_success', 'student', $uCard);

        return ['ok' => true, 'message' => 'Signed in successfully.', 'user' => self::user()];
    }

    /**
     * Activate a student portal password using U-Card + DOB verification.
     *
     * @return array{ok:bool, message:string, user?:array<string,mixed>}
     */
    public static function activateStudentAccount(string $uCard, string $dob, string $newPassword): array
    {
        $uCard = trim($uCard);
        if (mb_strlen($newPassword) < 6) {
            return ['ok' => false, 'message' => 'Password must be at least 6 characters long.'];
        }

        $student = Database::fetchOne(
            'SELECT id, u_card, u_f_name, u_l_name, u_birthday, u_email
             FROM student_data
             WHERE u_card = ?
             LIMIT 1',
            [$uCard],
            'admission'
        );

        if (!$student) {
            return ['ok' => false, 'message' => 'Student ID (U-Card) not found.'];
        }

        $storedDob = self::normalizeDate((string) $student['u_birthday']);
        $inputDob = self::normalizeDate($dob);
        if ($storedDob === null || $inputDob === null || !hash_equals($storedDob, $inputDob)) {
            return ['ok' => false, 'message' => 'Date of Birth does not match our records.'];
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $existing = Database::fetchOne('SELECT id FROM student_auth WHERE u_card = ? LIMIT 1', [$uCard], 'admission');

        if ($existing) {
            Database::execute(
                'UPDATE student_auth SET password_hash = ?, last_login_at = NOW() WHERE id = ?',
                [$hash, (int) $existing['id']],
                'admission'
            );
        } else {
            Database::insert(
                'INSERT INTO student_auth (student_data_id, u_card, password_hash, last_login_at) VALUES (?, ?, ?, NOW())',
                [(int) $student['id'], $uCard, $hash],
                'admission'
            );
        }

        $fullName = trim((string) $student['u_f_name'] . ' ' . (string) $student['u_l_name']);
        self::login([
            'id'              => (int) $student['id'],
            'username'        => $uCard,
            'role'            => 'student',
            'name'            => $fullName !== '' ? $fullName : $uCard,
            'email'           => trim((string) ($student['u_email'] ?? '')),
            'account_type'    => 'student',
            'u_card'          => $uCard,
            'student_data_id' => (int) $student['id'],
        ]);

        self::logAudit('auth.student_activated', 'student', $uCard);
        return ['ok' => true, 'message' => 'Student portal activated successfully.', 'user' => self::user()];
    }

    /**
     * Create a password reset token for staff, examinee, or student (with DOB verification).
     *
     * @return array{ok:bool, message:string, token?:string, expires_at?:string}
     */
    public static function createPasswordReset(string $accountType, string $identifier, ?string $dob = null): array
    {
        $accountType = strtolower(trim($accountType));
        $identifier = trim($identifier);
        if ($identifier === '') {
            return ['ok' => false, 'message' => 'Please enter your username, email, or Student ID.'];
        }

        $accountId = null;

        if ($accountType === 'staff') {
            $row = Database::fetchOne('SELECT id FROM users WHERE username = ? LIMIT 1', [$identifier], 'admission');
            if ($row) {
                $accountId = (int) $row['id'];
            }
        } elseif ($accountType === 'examinee') {
            $row = Database::fetchOne('SELECT exmne_id FROM examinee_tbl WHERE exmne_email = ? LIMIT 1', [$identifier], 'exam');
            if ($row) {
                $accountId = (int) $row['exmne_id'];
            }
        } elseif ($accountType === 'student') {
            $row = Database::fetchOne('SELECT id, u_birthday FROM student_data WHERE u_card = ? LIMIT 1', [$identifier], 'admission');
            if ($row) {
                $storedDob = self::normalizeDate((string) $row['u_birthday']);
                $inputDob = self::normalizeDate((string) $dob);
                if ($storedDob === null || $inputDob === null || !hash_equals($storedDob, $inputDob)) {
                    return ['ok' => false, 'message' => 'Student ID and Date of Birth do not match our records.'];
                }
                $accountId = (int) $row['id'];
            }
        } else {
            return ['ok' => false, 'message' => 'Unsupported account type.'];
        }

        if ($accountId === null) {
            return ['ok' => false, 'message' => 'No matching account was found.'];
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', time() + (self::RESET_EXPIRY_MINUTES * 60));

        Database::insert(
            'INSERT INTO password_resets (account_type, account_id, identifier, token_hash, expires_at, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $accountType,
                $accountId,
                mb_substr($identifier, 0, 190),
                $tokenHash,
                $expiresAt,
                $_SERVER['REMOTE_ADDR'] ?? null,
            ],
            'admission'
        );

        self::logAudit('auth.password_reset_requested', $accountType, (string) $accountId);

        return [
            'ok'         => true,
            'message'    => 'Password reset link generated. It is valid for ' . self::RESET_EXPIRY_MINUTES . ' minutes.',
            'token'      => $rawToken,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Verify a raw password reset token and return its record if valid and unexpired.
     *
     * @return array<string, mixed>|null
     */
    public static function verifyPasswordResetToken(string $token): ?array
    {
        $token = trim($token);
        if ($token === '' || !ctype_xdigit($token)) {
            return null;
        }

        $row = Database::fetchOne(
            'SELECT * FROM password_resets
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
             LIMIT 1',
            [hash('sha256', $token)],
            'admission'
        );

        return $row;
    }

    /**
     * Complete a password reset using a valid token and update the account with password_hash().
     *
     * @return array{ok:bool, message:string}
     */
    public static function completePasswordReset(string $token, string $newPassword): array
    {
        if (mb_strlen($newPassword) < 6) {
            return ['ok' => false, 'message' => 'New password must be at least 6 characters long.'];
        }

        $reset = self::verifyPasswordResetToken($token);
        if (!$reset) {
            return ['ok' => false, 'message' => 'This password reset link is invalid or has expired.'];
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $type = (string) $reset['account_type'];
        $accountId = (int) $reset['account_id'];

        if ($type === 'staff') {
            Database::execute('UPDATE users SET password = ? WHERE id = ?', [$hash, $accountId], 'admission');
        } elseif ($type === 'examinee') {
            Database::execute('UPDATE examinee_tbl SET exmne_password = ? WHERE exmne_id = ?', [$hash, $accountId], 'exam');
        } elseif ($type === 'student') {
            $existing = Database::fetchOne('SELECT id FROM student_auth WHERE student_data_id = ? LIMIT 1', [$accountId], 'admission');
            if ($existing) {
                Database::execute('UPDATE student_auth SET password_hash = ? WHERE id = ?', [$hash, (int) $existing['id']], 'admission');
            } else {
                Database::insert(
                    'INSERT INTO student_auth (student_data_id, u_card, password_hash) VALUES (?, ?, ?)',
                    [$accountId, (string) $reset['identifier'], $hash],
                    'admission'
                );
            }
        }

        Database::execute('UPDATE password_resets SET used_at = NOW() WHERE id = ?', [(int) $reset['id']], 'admission');
        self::logAudit('auth.password_reset_completed', $type, (string) $accountId);

        return ['ok' => true, 'message' => 'Your password has been updated. You can now sign in.'];
    }

    /**
     * Write an audit log entry safely without interrupting auth flow.
     *
     * @param array<string, mixed> $details
     */
    public static function logAudit(string $action, ?string $entityType = null, ?string $entityId = null, array $details = []): void
    {
        if (!class_exists('Database')) {
            return;
        }

        try {
            $user = $_SESSION[self::SESSION_USER_KEY] ?? null;
            Database::insert(
                'INSERT INTO audit_logs (user_id, user_role, action, entity_type, entity_id, details, ip_address, user_agent)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $user !== null ? (int) $user['id'] : null,
                    $user !== null ? (string) $user['role'] : null,
                    mb_substr($action, 0, 100),
                    $entityType !== null ? mb_substr($entityType, 0, 64) : null,
                    $entityId !== null ? mb_substr($entityId, 0, 64) : null,
                    $details !== [] ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                    $_SERVER['REMOTE_ADDR'] ?? null,
                    isset($_SERVER['HTTP_USER_AGENT']) ? mb_substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255) : null,
                ],
                'admission'
            );
        } catch (Throwable $e) {
            // Do not break auth flow if audit logging fails
        }
    }
}
