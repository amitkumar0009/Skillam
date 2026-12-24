<?php
/**
 * Reset Password Page
 * Validates reset token and updates password using password_hash().
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once __DIR__ . '/_layout.php';

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$resetRecord = $token !== '' ? Auth::verifyPasswordResetToken($token) : null;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrAbort();

    $newPassword = (string) ($_POST['password'] ?? '');
    $confirm     = (string) ($_POST['password_confirm'] ?? '');

    if ($newPassword !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $result = Auth::completePasswordReset($token, $newPassword);
        if ($result['ok']) {
            Response::redirect(portal_url('auth/login.php?reset=1'));
        }
        $error = (string) $result['message'];
    }
}

render_auth_header('Reset Password', 'Choose a new strong password for your account');
?>

<?php if ($error !== ''): ?>
    <div class="auth-alert auth-alert-error" role="alert">
        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
        <span><?= Response::e($error) ?></span>
    </div>
<?php endif; ?>

<?php if (!$resetRecord): ?>
    <div class="auth-alert auth-alert-error" role="alert">
        <i class="fas fa-triangle-exclamation" aria-hidden="true"></i>
        <span>This password reset link is invalid or has expired. Please request a new one.</span>
    </div>
    <a href="<?= Response::e(portal_url('auth/forgot-password.php')) ?>" class="btn btn-primary btn-block">Request New Reset Link</a>
<?php else: ?>
    <p style="font-size:var(--text-sm);color:var(--color-text-muted);margin-top:0;">
        Resetting password for <strong><?= Response::e((string) $resetRecord['identifier']) ?></strong>
        (<?= Response::e((string) $resetRecord['account_type']) ?>).
    </p>
    <form method="post" action="<?= Response::e(portal_url('auth/reset-password.php')) ?>">
        <?= Csrf::field() ?>
        <input type="hidden" name="token" value="<?= Response::e($token) ?>">

        <div class="form-group">
            <label class="form-label" for="rp-pw">New Password</label>
            <input class="form-control" type="password" id="rp-pw" name="password" required minlength="6" autocomplete="new-password" placeholder="Minimum 6 characters">
        </div>

        <div class="form-group">
            <label class="form-label" for="rp-pw2">Confirm New Password</label>
            <input class="form-control" type="password" id="rp-pw2" name="password_confirm" required minlength="6" autocomplete="new-password" placeholder="Re-enter new password">
        </div>

        <button type="submit" class="btn btn-primary btn-block">
            <i class="fas fa-check" aria-hidden="true"></i> Update Password
        </button>
    </form>
<?php endif; ?>

<div class="auth-links">
    <a href="<?= Response::e(portal_url('auth/login.php')) ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to Sign In</a>
</div>

<?php render_auth_footer(); ?>
