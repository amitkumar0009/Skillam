<?php
/**
 * Skillam EdTech — English Language & Personality Development Page
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pageTitle       = 'English Communication | Skillam EdTech';
$pageDescription = 'Speak English confidently with Skillam EdTech: Spoken English, Business English, IELTS Prep, and Personality Development.';
$activeNav       = 'english';

$course  = skillam_courses()['english-language'];
$batches = skillam_get_upcoming_batches('english', 3);
$faqs    = skillam_faqs('english');

require dirname(__DIR__) . '/includes/header.php';
?>
    <main>
        <section class="pub-page-hero">
            <div class="container">
                <span class="pub-eyebrow"><i class="fas fa-comments"></i> Spoken English &amp; Personality</span>
                <h1>Speak English Confidently with Skillam</h1>
                <p>Master fluent speaking, grammar, pronunciation, public speaking, and interview communication in 3 months.</p>
                <div style="margin-top: var(--space-5); display: flex; flex-wrap: wrap; justify-content: center; gap: var(--space-3);">
                    <a href="<?= Response::e(public_url('apply.php?course=english-language')) ?>" class="btn btn-gold">Apply Online</a>
                    <a href="<?= Response::e(public_url('courses/detail.php?course=english-language#eligibility-checker')) ?>" class="btn btn-outline-light">Check Eligibility</a>
                    <a href="<?= Response::e(public_url('courses/detail.php?course=english-language#compare')) ?>" class="btn btn-outline-light">Compare Courses</a>
                </div>
            </div>
        </section>

        <section class="pub-section">
            <div class="container pub-grid-2" style="align-items: center;">
                <div>
                    <span class="pub-eyebrow"><i class="fas fa-book-open"></i> Course Overview</span>
                    <h2 class="pub-title">What You Will Learn in <span>English Fluency</span></h2>
                    <p class="form-hint" style="font-size: var(--text-base);">
                        <strong>Duration:</strong> <?= Response::e($course['duration']) ?> &bull;
                        <strong>Mode:</strong> <?= Response::e($course['mode']) ?> &bull;
                        <strong>Eligibility:</strong> <?= Response::e($course['eligibility']) ?>
                    </p>
                    <ul class="pub-course-list" style="margin: var(--space-4) 0;">
                        <?php foreach ($course['highlights'] as $hl): ?>
                            <li><i class="fas fa-check-circle"></i> <?= Response::e($hl) ?></li>
                        <?php endforeach; ?>
                        <li><i class="fas fa-check-circle"></i> IELTS &amp; TOEFL Preparation Support</li>
                        <li><i class="fas fa-check-circle"></i> Role-plays, Debates &amp; Stage Confidence</li>
                    </ul>
                    <a href="<?= Response::e(public_url('contact.php?course=English+Language')) ?>" class="btn btn-primary">Book a Free Demo Session</a>
                </div>

                <div class="card">
                    <img src="<?= Response::e(skillam_url($course['image'])) ?>" alt="English Language Course at Skillam" loading="lazy" decoding="async" style="width: 100%; height: 320px; object-fit: cover; display: block;">
                </div>
            </div>
        </section>

        <section class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-list-ol"></i> Syllabus</span>
                    <h2 class="pub-title">Complete <span>Course Modules</span></h2>
                </div>

                <div class="pub-accordion-list">
                    <?php foreach ($course['modules'] as $i => $mod): ?>
                        <div class="pub-accordion-item <?= $i === 0 ? 'is-open' : '' ?>">
                            <button type="button" class="pub-accordion-btn" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>">
                                <span><?= Response::e($mod['title']) ?> (<?= Response::e($mod['duration']) ?>)</span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="pub-accordion-panel">
                                <p style="margin: 0;"><?= Response::e($mod['topics']) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="pub-section">
            <div class="container pub-grid-2">
                <div class="card">
                    <div class="card-header"><h3 style="margin: 0;">Upcoming English Batches</h3></div>
                    <div class="card-body stack-sm">
                        <?php foreach ($batches as $b): ?>
                            <div class="card card-cream card-body" style="padding: var(--space-3);">
                                <strong><?= Response::e((string) $b['batch_name']) ?></strong>
                                <div class="form-hint"><?= Response::e((string) ($b['schedule_text'] ?? 'Offline Batch')) ?></div>
                            </div>
                        <?php endforeach; ?>
                        <a href="<?= Response::e(public_url('contact.php?course=English+Language')) ?>" class="btn btn-primary btn-block" style="margin-top: var(--space-3);">Enquire for Batch Timing</a>
                    </div>
                </div>

                <div class="stack-sm">
                    <h3>English Course FAQs</h3>
                    <?php foreach ($faqs as $faq): ?>
                        <div class="pub-accordion-item">
                            <button type="button" class="pub-accordion-btn" aria-expanded="false">
                                <span><?= Response::e($faq['q']) ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="pub-accordion-panel"><p style="margin: 0;"><?= Response::e($faq['a']) ?></p></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
