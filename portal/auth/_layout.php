<?php
/**
 * Shared Wine & Beige Mobile-First Layout for Auth Pages
 */

declare(strict_types=1);

function render_auth_header(string $title, string $subtitle = ''): void
{
    $logoUrl = BASE_URL . '/images/skillam%20logo.webp';
    $homeUrl = PUBLIC_URL . '/index.php';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Response::e($title) ?> | Skillam EdTech</title>
    <link rel="icon" type="image/webp" href="<?= Response::e($logoUrl) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/components.css') ?>">
    <style>
        body {
            background: linear-gradient(155deg, var(--color-warm-cream) 0%, var(--color-light-beige) 55%, var(--color-beige) 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            color: var(--color-charcoal);
        }
        .auth-shell {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem 1rem 2rem;
        }
        .auth-card {
            width: 100%;
            max-width: 460px;
            background: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
        }
        .auth-brand-bar {
            background: linear-gradient(135deg, var(--color-deep-wine) 0%, var(--color-wine) 100%);
            color: var(--color-white);
            padding: 1.5rem 1.5rem 1.25rem;
            text-align: center;
        }
        .auth-brand-link {
            display: inline-flex;
            align-items: center;
            gap: 0.625rem;
            color: var(--color-white);
            text-decoration: none;
            margin-bottom: 0.75rem;
        }
        .auth-brand-link img {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--color-white);
            padding: 3px;
            object-fit: contain;
        }
        .auth-brand-link span {
            font-family: var(--font-serif);
            font-size: 1.25rem;
            font-weight: 700;
            letter-spacing: 0.01em;
        }
        .auth-title {
            margin: 0;
            font-family: var(--font-serif);
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--color-white);
        }
        .auth-subtitle {
            margin: 0.35rem 0 0;
            font-size: var(--text-sm);
            color: rgba(255, 255, 255, 0.86);
        }
        .auth-body {
            padding: 1.5rem;
        }
        .auth-tabs {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.375rem;
            background: var(--color-light-beige);
            padding: 0.3rem;
            border-radius: var(--radius-md);
            border: 1px solid var(--color-border);
            margin-bottom: 1.25rem;
        }
        .auth-tab {
            min-height: 40px;
            border: none;
            background: transparent;
            color: var(--color-text-muted);
            font-family: inherit;
            font-size: 0.78rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            cursor: pointer;
            padding: 0.35rem 0.25rem;
            transition: all var(--duration-fast) var(--ease-standard);
        }
        .auth-tab.is-active {
            background: var(--color-wine);
            color: var(--color-white);
            box-shadow: var(--shadow-xs);
        }
        .auth-alert {
            padding: 0.75rem 1rem;
            border-radius: var(--radius-md);
            font-size: var(--text-sm);
            margin-bottom: 1rem;
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
        }
        .auth-alert-error {
            background: var(--color-danger-soft);
            color: var(--color-danger);
            border: 1px solid rgba(184, 58, 75, 0.25);
        }
        .auth-alert-success {
            background: var(--color-success-soft);
            color: var(--color-success);
            border: 1px solid rgba(46, 125, 91, 0.25);
        }
        .auth-panel {
            display: none;
        }
        .auth-panel.is-active {
            display: block;
        }
        .auth-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 1.25rem;
            padding-top: 1rem;
            border-top: 1px solid var(--color-border);
            font-size: var(--text-sm);
        }
        .auth-links a {
            color: var(--color-wine);
            font-weight: 600;
            text-decoration: none;
        }
        .auth-links a:hover {
            text-decoration: underline;
        }
        .auth-hint {
            font-size: var(--text-xs);
            color: var(--color-text-muted);
            margin-top: 0.25rem;
        }
    </style>
</head>
<body>
<div class="auth-shell">
    <main class="auth-card">
        <header class="auth-brand-bar">
            <a class="auth-brand-link" href="<?= Response::e($homeUrl) ?>">
                <img src="<?= Response::e($logoUrl) ?>" alt="Skillam Logo">
                <span>Skillam EdTech</span>
            </a>
            <h1 class="auth-title"><?= Response::e($title) ?></h1>
            <?php if ($subtitle !== ''): ?>
                <p class="auth-subtitle"><?= Response::e($subtitle) ?></p>
            <?php endif; ?>
        </header>
        <div class="auth-body">
    <?php
}

function render_auth_footer(): void
{
    ?>
        </div>
    </main>
</div>
</body>
</html>
    <?php
}
