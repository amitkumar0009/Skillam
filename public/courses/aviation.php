<?php
/**
 * Skillam EdTech — Aviation Training Programs Page
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pageTitle       = 'Aviation Training | Skillam EdTech';
$pageDescription = 'Skillam Aviation offers Cabin Crew, Ground Staff, and AO/CS Training in New Delhi & Kanpur with grooming, safety drills, and placement assistance.';
$activeNav       = 'aviation';

$allCourses      = skillam_courses();
$aviationSlugs   = ['aviation-training', 'cabin-crew', 'ground-staff', 'aocs'];
$aviationCourses = array_intersect_key($allCourses, array_flip($aviationSlugs));
$batches         = skillam_get_upcoming_batches('aviation', 4);
$faqs            = skillam_faqs('aviation');

require dirname(__DIR__) . '/includes/header.php';
?>
    <main>
        <section class="pub-page-hero">
            <div class="container">
                <span class="pub-eyebrow"><i class="fas fa-plane-departure"></i> Skillam Aviation Academy</span>
                <h1>Your Aviation Dream Starts Here!</h1>
                <p>Prepare for a high-flying career in Cabin Crew, Ground Staff, and Airport Operations &amp; Customer Service (AO/CS).</p>
                <div style="margin-top: var(--space-5); display: flex; flex-wrap: wrap; justify-content: center; gap: var(--space-3);">
                    <a href="<?= Response::e(public_url('apply.php?course=cabin-crew')) ?>" class="btn btn-gold">Apply Online</a>
                    <a href="<?= Response::e(public_url('courses/detail.php#eligibility-checker')) ?>" class="btn btn-outline-light">Eligibility Checker</a>
                    <a href="<?= Response::e(public_url('courses/detail.php#compare')) ?>" class="btn btn-outline-light">Compare Aviation Courses</a>
                </div>
            </div>
        </section>

        <!-- Aviation Overview Cards -->
        <section class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-plane"></i> Programs</span>
                    <h2 class="pub-title">Explore Our <span>Aviation Training Programs</span></h2>
                    <p class="pub-subtitle">Pay After Placement available on eligible aviation programs.</p>
                </div>

                <div class="pub-grid-2">
                    <?php foreach ($aviationCourses as $course): ?>
                        <article id="<?= Response::e($course['slug']) ?>" class="pub-course-card">
                            <div class="pub-course-media">
                                <img src="<?= Response::e(skillam_url($course['image'])) ?>" alt="<?= Response::e($course['title']) ?>" loading="lazy">
                                <span class="pub-course-tag"><?= Response::e($course['tag']) ?></span>
                            </div>
                            <div class="pub-course-body">
                                <h3><?= Response::e($course['title']) ?></h3>
                                <div class="pub-course-meta">
                                    <span><i class="fas fa-clock"></i> <?= Response::e($course['duration']) ?></span>
                                    <span><i class="fas fa-user-graduate"></i> <?= Response::e($course['eligibility']) ?></span>
                                </div>
                                <p class="form-hint" style="font-size: var(--text-sm); margin-bottom: var(--space-3);"><?= Response::e($course['short_desc']) ?></p>
                                <ul class="pub-course-list">
                                    <?php foreach ($course['highlights'] as $hl): ?>
                                        <li><i class="fas fa-check"></i> <?= Response::e($hl) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <div class="pub-course-actions">
                                    <a href="<?= Response::e(public_url('courses/detail.php?course=' . $course['slug'])) ?>" class="btn btn-outline btn-sm" style="flex: 1;">Curriculum &amp; Batches</a>
                                    <a href="<?= Response::e(public_url('contact.php?course=' . urlencode($course['title']))) ?>" class="btn btn-primary btn-sm" style="flex: 1;">Enquire Now</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Interactive Curriculum Accordions -->
        <section id="cabin" class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-list-check"></i> Curriculum</span>
                    <h2 class="pub-title">Aviation <span>Module Breakdown</span></h2>
                </div>

                <div class="pub-accordion-list">
                    <?php foreach ($allCourses['cabin-crew']['modules'] as $i => $mod): ?>
                        <div class="pub-accordion-item <?= $i === 0 ? 'is-open' : '' ?>">
                            <button type="button" class="pub-accordion-btn" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>">
                                <span>Cabin Crew — <?= Response::e($mod['title']) ?> (<?= Response::e($mod['duration']) ?>)</span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="pub-accordion-panel">
                                <p style="margin: 0;"><?= Response::e($mod['topics']) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php foreach ($allCourses['ground-staff']['modules'] as $mod): ?>
                        <div class="pub-accordion-item">
                            <button type="button" class="pub-accordion-btn" aria-expanded="false">
                                <span>Ground Staff — <?= Response::e($mod['title']) ?> (<?= Response::e($mod['duration']) ?>)</span>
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

        <!-- Upcoming Batches & FAQs -->
        <section class="pub-section">
            <div class="container pub-grid-2">
                <div class="card">
                    <div class="card-header"><h3 style="margin: 0;">Upcoming Aviation Batches</h3></div>
                    <div class="card-body stack-sm">
                        <?php foreach ($batches as $b): ?>
                            <div class="card card-cream card-body" style="padding: var(--space-3);">
                                <strong><?= Response::e((string) $b['batch_name']) ?></strong>
                                <div class="form-hint"><?= Response::e((string) ($b['schedule_text'] ?? 'Offline Batch')) ?></div>
                            </div>
                        <?php endforeach; ?>
                        <a href="<?= Response::e(public_url('contact.php?course=Aviation+Training')) ?>" class="btn btn-primary btn-block" style="margin-top: var(--space-3);">Reserve Your Seat</a>
                    </div>
                </div>

                <div class="stack-sm">
                    <h3>Aviation FAQs</h3>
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
