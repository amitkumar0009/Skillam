<?php
/**
 * Modernized Wine & Beige Digital Student ID Card
 * Preserves all student_data fields:
 *   u_card, u_f_name, u_l_name, u_father, u_aadhar (Joining Date),
 *   u_mother (Batch Timing), u_family (LMC Validation), u_course,
 *   u_birthday, u_gender, u_phone, u_email, u_village/u_dist/u_state/u_pincode,
 *   staff_id, image
 */

declare(strict_types=1);

require_once __DIR__ . '/_layout.php';

$ctx = student_resolve_context();
$s = $ctx['student'];
$exm = $ctx['examinee'];
$logoUrl = BASE_URL . '/images/skillam%20logo.webp';
$avatarUrl = BASE_URL . '/api/student/avatar.php';

$fullName = $ctx['display_name'];
$uCard = $ctx['u_card'];
$course = $s ? (string) ($s['u_course'] ?: '—') : (string) ($exm['cou_name'] ?? '—');
$father = $s ? (string) ($s['u_father'] ?: '—') : '—';
$joiningDate = $s ? (string) ($s['u_aadhar'] ?: '—') : '—';
$batchTiming = $s ? (string) ($s['u_mother'] ?: '—') : '—';
$lmcValidation = $s ? (string) ($s['u_family'] ?: '—') : '—';
$dob = $s ? (string) ($s['u_birthday'] ?: '—') : (string) ($exm['exmne_birthdate'] ?? '—');
$gender = $s ? (string) ($s['u_gender'] ?: '—') : (string) ($exm['exmne_gender'] ?? '—');
$phone = $s ? (string) ($s['u_phone'] ?: '—') : '—';
$email = $s ? (string) ($s['u_email'] ?: '—') : (string) ($exm['exmne_email'] ?? '—');
$staffId = $s ? (string) ($s['staff_id'] ?: '—') : '—';

$addrParts = $s ? array_filter([
    trim((string) ($s['u_village'] ?? '')),
    trim((string) ($s['u_dist'] ?? '')),
    trim((string) ($s['u_state'] ?? '')),
    trim((string) ($s['u_pincode'] ?? '')),
]) : [];
$address = $addrParts !== [] ? implode(', ', $addrParts) : '—';

student_render_header('Digital Student ID Card', 'id-card', $ctx);
?>

<div class="st-idcard-wrap">
    <div class="no-print" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;gap:0.5rem;">
        <a href="<?= Response::e(portal_url('student/profile.php')) ?>" class="btn btn-secondary btn-sm">
            <i class="fas fa-user"></i> View Profile
        </a>
        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">
            <i class="fas fa-print"></i> Print / Save ID Card
        </button>
    </div>

    <article class="st-idcard" aria-label="Digital Student ID Card">
        <header class="st-idcard-header">
            <div class="st-idcard-brand">
                <img src="<?= Response::e($logoUrl) ?>" alt="Skillam Logo">
                <div>
                    <div style="font-family:var(--font-serif);font-weight:700;font-size:1.0625rem;line-height:1.1;">SKILLAM</div>
                    <div style="font-size:0.6875rem;color:var(--color-beige);letter-spacing:0.06em;text-transform:uppercase;">Student Identity Card</div>
                </div>
            </div>
            <span style="background:rgba(255,255,255,0.16);border:1px solid rgba(255,255,255,0.3);padding:0.25rem 0.65rem;border-radius:999px;font-family:var(--font-mono);font-size:0.75rem;font-weight:700;">
                <?= Response::e($uCard) ?>
            </span>
        </header>

        <div class="st-idcard-body">
            <div class="st-idcard-top">
                <img src="<?= Response::e($avatarUrl) ?>" alt="<?= Response::e($fullName) ?>" class="st-idcard-photo">
                <div style="min-width:0;">
                    <div style="font-size:0.7rem;text-transform:uppercase;letter-spacing:0.06em;color:var(--color-wine);font-weight:700;">Verified Learner</div>
                    <h2 style="margin:0.15rem 0 0.25rem;font-family:var(--font-serif);font-size:1.25rem;color:var(--color-deep-wine);word-break:break-word;">
                        <?= Response::e($fullName) ?>
                    </h2>
                    <div style="font-size:var(--text-sm);font-weight:600;color:var(--color-charcoal);">
                        Course: <?= Response::e($course) ?>
                    </div>
                    <div style="font-size:var(--text-xs);color:var(--color-text-muted);margin-top:0.15rem;">
                        Batch Timing: <strong><?= Response::e($batchTiming) ?></strong>
                    </div>
                </div>
            </div>

            <div class="st-idcard-grid">
                <div>
                    <div class="st-idfield-label">Student ID (U-Card)</div>
                    <div class="st-idfield-val" style="font-family:var(--font-mono);"><?= Response::e($uCard) ?></div>
                </div>
                <div>
                    <div class="st-idfield-label">Joining Date</div>
                    <div class="st-idfield-val"><?= Response::e($joiningDate) ?></div>
                </div>
                <div>
                    <div class="st-idfield-label">Father's Name</div>
                    <div class="st-idfield-val"><?= Response::e($father) ?></div>
                </div>
                <div>
                    <div class="st-idfield-label">Date of Birth</div>
                    <div class="st-idfield-val"><?= Response::e($dob) ?></div>
                </div>
                <div>
                    <div class="st-idfield-label">Gender</div>
                    <div class="st-idfield-val"><?= Response::e($gender) ?></div>
                </div>
                <div>
                    <div class="st-idfield-label">LMC Validation</div>
                    <div class="st-idfield-val"><?= Response::e($lmcValidation) ?></div>
                </div>
                <div>
                    <div class="st-idfield-label">Phone</div>
                    <div class="st-idfield-val"><?= Response::e($phone) ?></div>
                </div>
                <div>
                    <div class="st-idfield-label">Staff / Counsellor ID</div>
                    <div class="st-idfield-val"><?= Response::e($staffId) ?></div>
                </div>
                <div style="grid-column:span 2;">
                    <div class="st-idfield-label">Email</div>
                    <div class="st-idfield-val"><?= Response::e($email) ?></div>
                </div>
                <div style="grid-column:span 2;">
                    <div class="st-idfield-label">Address</div>
                    <div class="st-idfield-val"><?= Response::e($address) ?></div>
                </div>
            </div>
        </div>

        <footer class="st-idcard-foot">
            <span><i class="fas fa-shield-check"></i> Skillam EdTech Institute</span>
            <span>Valid Digital ID</span>
        </footer>
    </article>
</div>

<?php student_render_footer('id-card', $ctx); ?>
