<?php
/**
 * Exam Manager & Admin Assessment Console
 *
 * Accessible to: super_admin, admin, exam_manager
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

Auth::requireRole([ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_EXAM_MANAGER]);

$user = Auth::user() ?? [];
$name = (string) ($user['name'] ?? 'Exam Manager');
$role = (string) ($user['role'] ?? ROLE_EXAM_MANAGER);
$roleLabel = APP_ROLES[$role]['label'] ?? ucfirst(str_replace('_', ' ', $role));
$logoUrl = BASE_URL . '/images/skillam%20logo.webp';
$adminUrl = portal_url('admin/index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Response::e(Csrf::token()) ?>">
    <title>Exam Manager Console | Skillam EdTech</title>
    <link rel="icon" type="image/webp" href="<?= Response::e($logoUrl) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/components.css') ?>">
    <style>
        body { background: var(--color-warm-cream); color: var(--color-charcoal); margin: 0; }
        .em-topbar {
            background: linear-gradient(135deg, var(--color-deep-wine), var(--color-wine));
            color: var(--color-white);
            padding: 0.875rem 1rem;
        }
        .em-topbar-inner {
            max-width: 1240px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .em-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.625rem;
            color: var(--color-white);
            text-decoration: none;
            font-family: var(--font-serif);
            font-weight: 700;
            font-size: 1.1rem;
        }
        .em-brand img { width: 34px; height: 34px; border-radius: 8px; background: #fff; padding: 2px; }
        .em-main { max-width: 1240px; margin: 1.25rem auto; padding: 0 1rem; }
        .em-tabs {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }
        .em-tab {
            padding: 0.55rem 1rem;
            border-radius: var(--radius-pill);
            border: 1px solid var(--color-border-strong);
            background: var(--color-white);
            color: var(--color-deep-wine);
            font-weight: 600;
            font-size: 0.88rem;
            cursor: pointer;
        }
        .em-tab.active {
            background: var(--color-wine);
            border-color: var(--color-wine);
            color: var(--color-white);
        }
        .em-card {
            background: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-xl);
            padding: 1.25rem;
            margin-bottom: 1rem;
            box-shadow: var(--shadow-xs);
        }
        .em-grid-2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 0.75rem;
        }
        .em-field label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: var(--color-deep-wine);
        }
        .em-input, .em-select, .em-textarea {
            width: 100%;
            padding: 0.55rem 0.75rem;
            border: 1px solid var(--color-border-strong);
            border-radius: var(--radius-md);
            background: var(--color-warm-cream);
            font-family: var(--font-sans);
            font-size: 0.9rem;
        }
        .em-table-wrap { overflow-x: auto; }
        .em-table { width: 100%; border-collapse: collapse; font-size: 0.87rem; }
        .em-table th, .em-table td {
            padding: 0.65rem 0.75rem;
            border-bottom: 1px solid var(--color-border);
            text-align: left;
            vertical-align: top;
        }
        .em-table th {
            background: var(--color-light-beige);
            color: var(--color-deep-wine);
            font-weight: 700;
        }
        .em-pill {
            display: inline-block;
            padding: 0.18rem 0.55rem;
            border-radius: var(--radius-pill);
            font-size: 0.74rem;
            font-weight: 600;
            background: var(--color-light-beige);
            color: var(--color-deep-wine);
        }
        .em-pill.ok { background: var(--color-success-soft); color: var(--color-success); }
        .em-pill.warn { background: var(--color-warning-soft); color: var(--color-warning); }
        .em-pill.bad { background: var(--color-danger-soft); color: var(--color-danger); }
    </style>
</head>
<body>
    <header class="em-topbar">
        <div class="em-topbar-inner">
            <a class="em-brand" href="<?= Response::e(Auth::dashboardUrl()) ?>">
                <img src="<?= Response::e($logoUrl) ?>" alt="Skillam Logo">
                <span>Exam Manager Console</span>
            </a>
            <div style="display:flex;align-items:center;gap:0.6rem;flex-wrap:wrap;">
                <span class="em-pill"><?= Response::e($roleLabel) ?>: <?= Response::e($name) ?></span>
                <?php if (in_array($role, [ROLE_SUPER_ADMIN, ROLE_ADMIN], true)): ?>
                    <a href="<?= Response::e($adminUrl) ?>" class="btn btn-secondary btn-sm">Admin EMS</a>
                <?php endif; ?>
                <a href="<?= Response::e(portal_url('test/')) ?>" class="btn btn-secondary btn-sm" target="_blank" rel="noopener">
                    <i class="fas fa-laptop-code"></i> Test Portal
                </a>
                <form method="post" action="<?= Response::e(portal_url('auth/logout.php')) ?>" style="margin:0;">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-secondary btn-sm">Sign Out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="em-main">
        <nav class="em-tabs" role="tablist">
            <button type="button" class="em-tab active" data-tab="exams"><i class="fas fa-calendar-check"></i> Exams &amp; Scheduling</button>
            <button type="button" class="em-tab" data-tab="questions"><i class="fas fa-database"></i> Question Bank</button>
            <button type="button" class="em-tab" data-tab="evaluate"><i class="fas fa-pen-nib"></i> Descriptive Evaluation <span id="emPendingBadge" class="em-pill warn">0</span></button>
            <button type="button" class="em-tab" data-tab="results"><i class="fas fa-chart-column"></i> Results &amp; Export</button>
            <button type="button" class="em-tab" data-tab="audit"><i class="fas fa-shield-halved"></i> Audit Logs</button>
        </nav>

        <div id="emContent">
            <div class="em-card"><i class="fas fa-spinner fa-spin"></i> Loading Exam Manager Console...</div>
        </div>
    </main>

    <script>
        window.SKILLAM_EM_CONFIG = {
            apiUrl: <?= json_encode(BASE_URL . '/api/exam-manager/manage.php') ?>,
            csrfToken: <?= json_encode(Csrf::token()) ?>
        };
    </script>
    <script src="<?= Response::e(portal_url('exam-manager/assets/exam-manager.js')) ?>"></script>
</body>
</html>
