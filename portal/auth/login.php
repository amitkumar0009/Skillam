<?php
/**
 * Unified Smart Portal Login
 * Single login form for Students (U-Card / Email), Teachers, Counsellors, Exam Managers & Admins.
 * Automatically detects account type and routes to the appropriate portal.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once __DIR__ . '/_layout.php';

$redirectParam = isset($_GET['redirect']) ? (string) $_GET['redirect'] : '';
$safeRedirect = '';
if ($redirectParam !== '' && str_starts_with($redirectParam, '/Skillam/') && !str_contains($redirectParam, '//')) {
    $safeRedirect = $redirectParam;
}

if (Auth::check()) {
    Response::redirect($safeRedirect !== '' ? $safeRedirect : Auth::dashboardUrl());
}

$error = '';
$success = isset($_GET['logged_out']) ? 'You have been signed out safely.' : '';
if (isset($_GET['reset']) && $_GET['reset'] === '1') {
    $success = 'Your password has been reset. Please sign in with your new password.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrAbort();

    $activate = !empty($_POST['activate_account']);
    if ($activate) {
        $result = Auth::activateStudentAccount(
            (string) ($_POST['identifier'] ?? ''),
            (string) ($_POST['dob'] ?? ''),
            (string) ($_POST['new_password'] ?? '')
        );
    } else {
        $result = Auth::attemptUnifiedLogin(
            (string) ($_POST['identifier'] ?? ''),
            (string) ($_POST['credential'] ?? '')
        );
    }

    if ($result['ok']) {
        $target = $safeRedirect !== '' ? $safeRedirect : Auth::dashboardUrl();
        Response::redirect($target);
    } else {
        $error = (string) $result['message'];
    }
}

render_auth_header('Sign In', 'Sign in to Student, Test, Teacher, Counsellor, or Admin Portal');
?>

<?php if ($error !== ''): ?>
    <div class="auth-alert auth-alert-error" role="alert">
        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
        <span><?= Response::e($error) ?></span>
    </div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="auth-alert auth-alert-success" role="status">
        <i class="fas fa-circle-check" aria-hidden="true"></i>
        <span><?= Response::e($success) ?></span>
    </div>
<?php endif; ?>

<form method="post" action="<?= Response::e(portal_url('auth/login.php') . ($safeRedirect !== '' ? '?redirect=' . urlencode($safeRedirect) : '')) ?>">
    <?= Csrf::field() ?>

    <div class="form-group">
        <label class="form-label" for="login-identifier">Student ID (U-Card), Email, or Staff Username</label>
        <input class="form-control" type="text" id="login-identifier" name="identifier" required autocomplete="username" placeholder="e.g. 20210014, you@example.com, or username" value="<?= Response::e((string) ($_POST['identifier'] ?? '')) ?>">
    </div>

    <div id="login-cred-fields">
        <div class="form-group">
            <label class="form-label" for="login-credential">Password or Date of Birth (YYYY-MM-DD)</label>
            <input class="form-control" type="password" id="login-credential" name="credential" autocomplete="current-password" placeholder="Enter your password or DOB">
            <div class="auth-hint">Students can access their Portal &amp; Online Tests after signing in.</div>
        </div>
    </div>

    <div id="student-activate-fields" style="display:none;">
        <div class="form-group">
            <label class="form-label" for="student-dob">Date of Birth (for U-Card verification)</label>
            <input class="form-control" type="date" id="student-dob" name="dob">
        </div>
        <div class="form-group">
            <label class="form-label" for="student-newpw">Create Portal Password</label>
            <input class="form-control" type="password" id="student-newpw" name="new_password" minlength="6" placeholder="Minimum 6 characters">
        </div>
    </div>

    <label style="display:flex;align-items:center;gap:0.5rem;font-size:var(--text-sm);margin-bottom:1rem;cursor:pointer;">
        <input type="checkbox" id="activate-toggle" name="activate_account" value="1">
        <span>First time with Student ID? Activate &amp; set a password</span>
    </label>

    <button type="submit" class="btn btn-primary btn-block">
        <i class="fas fa-right-to-bracket" aria-hidden="true"></i> Sign In
    </button>
</form>

<div class="auth-links">
    <a href="<?= Response::e(portal_url('auth/forgot-password.php')) ?>">Forgot password?</a>
    <a href="<?= Response::e(PUBLIC_URL . '/index.php') ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to Website</a>
</div>

<script>
(function () {
    const toggle = document.getElementById('activate-toggle');
    const loginFields = document.getElementById('login-cred-fields');
    const activateFields = document.getElementById('student-activate-fields');
    if (toggle && loginFields && activateFields) {
        toggle.addEventListener('change', function () {
            loginFields.style.display = toggle.checked ? 'none' : 'block';
            activateFields.style.display = toggle.checked ? 'block' : 'none';
        });
    }
})();
</script>

<?php render_auth_footer(); ?>
