<?php
/**
 * Skillam EdTech — Basic & Advanced Computer Courses Page
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pageTitle       = 'Computer Courses | Skillam EdTech';
$pageDescription = 'Basic and Advanced Computer Training at Skillam EdTech: MS Office, Excel, Digital Literacy, Programming, Networking, and Practical Lab sessions.';
$activeNav       = 'computer';

$allCourses = skillam_courses();
$basic      = $allCourses['basic-computer'];
$advanced   = $allCourses['advanced-computer'];
$batches    = skillam_get_upcoming_batches('computer', 3);

require dirname(__DIR__) . '/includes/header.php';
?>
    <main>
        <section class="pub-page-hero">
            <div class="container">
                <span class="pub-eyebrow"><i class="fas fa-laptop-code"></i> Computer &amp; IT Training</span>
                <h1>Master Computer Skills &amp; Build Your Future</h1>
                <p>100% practical lab training in Basic Computer, MS Office, Advanced Excel, Programming, and IT skills.</p>
                <div style="margin-top: var(--space-5); display: flex; flex-wrap: wrap; justify-content: center; gap: var(--space-3);">
                    <a href="#basic" class="btn btn-gold">Basic Computer (3 Months)</a>
                    <a href="#advanced" class="btn btn-outline-light">Advanced Computer (3–6 Months)</a>
                    <a href="<?= Response::e(public_url('apply.php?course=basic-computer')) ?>" class="btn btn-outline-light">Apply Online</a>
                    <a href="<?= Response::e(public_url('courses/detail.php?course=basic-computer#eligibility-checker')) ?>" class="btn btn-outline-light">Eligibility &amp; Compare</a>
                </div>
            </div>
        </section>

        <!-- Basic Computer -->
        <section id="basic" class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-desktop"></i> IT Foundation</span>
                    <h2 class="pub-title">Basic Computer <span>Training</span></h2>
                    <p class="pub-subtitle"><strong>Duration:</strong> <?= Response::e($basic['duration']) ?> &bull; <strong>Eligibility:</strong> <?= Response::e($basic['eligibility']) ?></p>
                </div>

                <div class="pub-accordion-list">
                    <?php foreach ($basic['modules'] as $i => $mod): ?>
                        <div class="pub-accordion-item <?= $i === 0 ? 'is-open' : '' ?>">
                            <button type="button" class="pub-accordion-btn" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>">
                                <span><?= Response::e($mod['title']) ?> (<?= Response::e($mod['duration']) ?>)</span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="pub-accordion-panel"><p style="margin: 0;"><?= Response::e($mod['topics']) ?></p></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="text-align: center; margin-top: var(--space-6);">
                    <a href="<?= Response::e(public_url('contact.php?course=Basic+Computer')) ?>" class="btn btn-primary">Enquire for Basic Computer</a>
                </div>
            </div>
        </section>

        <!-- Advanced Computer -->
        <section id="advanced" class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-code"></i> Career IT</span>
                    <h2 class="pub-title">Advanced Computer <span>Training</span></h2>
                    <p class="pub-subtitle"><strong>Duration:</strong> <?= Response::e($advanced['duration']) ?> &bull; <strong>Eligibility:</strong> <?= Response::e($advanced['eligibility']) ?></p>
                </div>

                <div class="pub-accordion-list">
                    <?php foreach ($advanced['modules'] as $i => $mod): ?>
                        <div class="pub-accordion-item <?= $i === 0 ? 'is-open' : '' ?>">
                            <button type="button" class="pub-accordion-btn" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>">
                                <span><?= Response::e($mod['title']) ?> (<?= Response::e($mod['duration']) ?>)</span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="pub-accordion-panel"><p style="margin: 0;"><?= Response::e($mod['topics']) ?></p></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="text-align: center; margin-top: var(--space-6);">
                    <a href="<?= Response::e(public_url('contact.php?course=Advanced+Computer')) ?>" class="btn btn-primary">Enquire for Advanced Computer</a>
                </div>
            </div>
        </section>

        <!-- Upcoming Batches -->
        <section class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <h2 class="pub-title">Upcoming <span>Computer Lab Batches</span></h2>
                </div>
                <div class="pub-grid-3">
                    <?php foreach ($batches as $b): ?>
                        <div class="card card-body">
                            <h3><?= Response::e((string) $b['batch_name']) ?></h3>
                            <p class="form-hint"><?= Response::e((string) ($b['schedule_text'] ?? 'Weekday & Weekend Lab')) ?></p>
                            <a href="<?= Response::e(public_url('contact.php?course=Basic+Computer')) ?>" class="btn btn-outline btn-sm">Reserve Lab Seat</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
