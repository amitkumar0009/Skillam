<?php
/**
 * Forgot Password Page
 * Generates a secure time-limited reset token for Staff, Examinee, or Student (U-Card + DOB).
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once __DIR__ . '/_layout.php';

if (Auth::check()) {
    Response::redirect(Auth::dashboardUrl());
}

$error = '';
$success = '';
$devResetLink = '';
$accountType = (string) ($_POST['account_type'] ?? 'examinee');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrAbort();

    $accountType = (string) ($_POST['account_type'] ?? 'examinee');
    $identifier  = (string) ($_POST['identifier'] ?? '');
    $dob         = (string) ($_POST['dob'] ?? '');

    $result = Auth::createPasswordReset($accountType, $identifier, $dob);
    if ($result['ok']) {
        $success = (string) $result['message'];
        if (APP_DEBUG && !empty($result['token'])) {
            $devResetLink = portal_url('auth/reset-password.php?token=' . urlencode((string) $result['token']));
        }
    } else {
        $error = (string) $result['message'];
    }
}

render_auth_header('Forgot Password', 'Verify your identity to reset your Skillam password');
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
        <div>
            <div><?= Response::e($success) ?></div>
            <?php if ($devResetLink !== ''): ?>
                <div style="margin-top:0.5rem;">
                    <a href="<?= Response::e($devResetLink) ?>" style="color:var(--color-deep-wine);font-weight:700;text-decoration:underline;">
                        Open Password Reset Link
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<form method="post" action="<?= Response::e(portal_url('auth/forgot-password.php')) ?>">
    <?= Csrf::field() ?>

    <div class="form-group">
        <label class="form-label" for="fp-type">Account Type</label>
        <select class="form-select" id="fp-type" name="account_type">
            <option value="student" <?= $accountType === 'student' ? 'selected' : '' ?>>Student (U-Card + DOB)</option>
            <option value="examinee" <?= $accountType === 'examinee' ? 'selected' : '' ?>>Student (Email)</option>
            <option value="staff" <?= $accountType === 'staff' ? 'selected' : '' ?>>Admin / Staff (Username)</option>
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="fp-id">Email, U-Card, or Username</label>
        <input class="form-control" type="text" id="fp-id" name="identifier" required placeholder="Enter your email, U-Card, or username" value="<?= Response::e((string) ($_POST['identifier'] ?? '')) ?>">
    </div>

    <div class="form-group" id="fp-dob-wrap" style="<?= $accountType === 'student' ? '' : 'display:none;' ?>">
        <label class="form-label" for="fp-dob">Date of Birth (Required for Student ID)</label>
        <input class="form-control" type="date" id="fp-dob" name="dob" value="<?= Response::e((string) ($_POST['dob'] ?? '')) ?>">
    </div>

    <button type="submit" class="btn btn-primary btn-block">
        <i class="fas fa-key" aria-hidden="true"></i> Generate Reset Link
    </button>
</form>

<div class="auth-links">
    <a href="<?= Response::e(portal_url('auth/login.php')) ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to Sign In</a>
    <a href="<?= Response::e(PUBLIC_URL . '/index.php') ?>">Website Home</a>
</div>

<script>
(function () {
    const sel = document.getElementById('fp-type');
    const dobWrap = document.getElementById('fp-dob-wrap');
    if (sel && dobWrap) {
        sel.addEventListener('change', function () {
            dobWrap.style.display = sel.value === 'student' ? 'block' : 'none';
        });
    }
})();
</script>

<?php render_auth_footer(); ?>
