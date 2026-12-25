<?php
/**
 * Skillam — Computer & IT Promotional Landing Page
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pageTitle           = 'Computer & IT Academy | Skillam';
$pageDescription     = 'Build practical computer and IT skills through hands-on training, expert guidance, and career-focused programs at Skillam in Delhi & Kanpur.';
$activeNav           = 'computer';
$computerCourses     = skillam_courses_by_category('computer');
$firstCourseTitle    = !empty($computerCourses) ? (string) reset($computerCourses)['title'] : 'Basic Computer';
$preselectedCategory = 'computer';
$preselectedCourse   = $firstCourseTitle;
$enquirySource       = 'computer_landing';

$courseCardImages = [
    'basic-computer'    => 'images/course-basic-it.jpg',
    'advanced-computer' => 'images/course-advanced-it.jpg',
];

$highlights = [
    ['icon' => 'fa-laptop-code',  'title' => '100% Practical Lab',      'desc' => 'Dedicated computer systems for daily hands-on practice.'],
    ['icon' => 'fa-file-excel',   'title' => 'Office & Excel Mastery',  'desc' => 'Real-world Word, Excel, PowerPoint, and data workflows.'],
    ['icon' => 'fa-code',         'title' => 'Modern IT Skills',        'desc' => 'Structured modules from digital basics to programming.'],
    ['icon' => 'fa-certificate',  'title' => 'Verified Certification',  'desc' => 'Skillam completion certificate for job readiness.'],
];

$careers = [
    'Data Entry Operator',
    'Office Assistant',
    'Computer Operator',
    'IT Support Executive',
    'Office Administrator',
    'Customer Support Executive',
    'Computer Lab Assistant',
    'Freelancer',
];

$photos = [
    ['src' => 'images/computer-hero.jpg',     'label' => 'Guided Workstation Lab'],
    ['src' => 'images/course-basic-it.jpg',   'label' => 'MS Office & Practical Sessions'],
    ['src' => 'images/course-advanced-it.jpg','label' => 'Advanced IT & Analytics Lab'],
    ['src' => 'images/picture22.webp',        'label' => 'Interactive Classroom Training'],
];

$whySkillam = [
    ['icon' => 'fa-chalkboard-user', 'title' => 'Guided Lab Mentors',   'desc' => 'Step-by-step faculty support during every practical session.'],
    ['icon' => 'fa-clock',           'title' => 'Flexible Lab Batches', 'desc' => 'Weekday and weekend batches at Delhi & Kanpur centres.'],
    ['icon' => 'fa-briefcase',       'title' => 'Job-Focused Projects', 'desc' => 'Practice on office documents, reports, and live assignments.'],
];

require dirname(__DIR__) . '/includes/header.php';
?>
    <main>
        <!-- Redesigned Hero Section (Burgundy / Wine + Large Visual Showcase) -->
        <section class="comp-hero" aria-label="Computer & IT Academy Hero">
            <div class="container comp-hero-grid">
                <div class="comp-anim">
                    <span class="comp-hero-eyebrow"><i class="fas fa-laptop-code"></i> Computer &amp; IT Academy</span>
                    <h1 class="comp-hero-title">Learn Today. <span>Lead Tomorrow.</span></h1>
                    <p class="comp-hero-sub">Build practical computer and IT skills through hands-on training, expert guidance, and career-focused programs.</p>
                    <div class="comp-hero-actions">
                        <a href="#courses" class="btn btn-gold"><i class="fas fa-th-large"></i> Explore Courses</a>
                        <a href="#contact" class="btn btn-outline-light js-enquire-course" data-category="computer" data-course="<?= Response::e($firstCourseTitle) ?>">Enquire Now</a>
                        <a href="https://wa.me/918130846706?text=Hello%20Skillam%2C%20I%20would%20like%20to%20enquire%20about%20Computer%20Courses." target="_blank" rel="noopener" class="btn btn-outline-light"><i class="fab fa-whatsapp"></i> WhatsApp</a>
                    </div>
                </div>

                <div class="comp-hero-media comp-anim comp-anim--delay">
                    <div class="comp-hero-frame">
                        <img src="<?= Response::e(skillam_url('images/computer-hero.jpg')) ?>" alt="Students practicing computer and IT skills with an instructor at Skillam lab" loading="eager" decoding="async">
                        <div class="comp-hero-float">
                            <div class="comp-hero-float-icon" aria-hidden="true">
                                <i class="fas fa-desktop"></i>
                            </div>
                            <div>
                                <strong>100% Practical Computer Lab</strong>
                                <span>Hands-on training &amp; guided workstation sessions</span>
                            </div>
                        </div>
                    </div>

                    <div class="comp-info-strip" aria-label="Program highlights">
                        <div class="comp-info-item">
                            <i class="fas fa-laptop-code" aria-hidden="true"></i>
                            <span>Practical Lab Training</span>
                        </div>
                        <div class="comp-info-item">
                            <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                            <span>Delhi &amp; Kanpur Centres</span>
                        </div>
                        <div class="comp-info-item">
                            <i class="fas fa-clock" aria-hidden="true"></i>
                            <span>Weekday &amp; Weekend Batches</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Courses Section (Immediate Transition on Warm Beige) -->
        <section id="courses" class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-desktop"></i> Available Programs</span>
                    <h2 class="pub-title">Explore Our <span>Computer &amp; IT Courses</span></h2>
                    <p class="pub-subtitle">Choose a program to view its full curriculum, duration, and career outcomes.</p>
                </div>

                <div class="comp-courses-grid">
                    <?php foreach ($computerCourses as $course):
                        $slug = (string) ($course['slug'] ?? '');
                        $cardImg = $courseCardImages[$slug] ?? (string) $course['image'];
                    ?>
                        <article class="comp-course-card cat-reveal">
                            <div class="pub-course-media">
                                <img src="<?= Response::e(skillam_url($cardImg)) ?>" alt="<?= Response::e($course['title']) ?>" loading="lazy" decoding="async">
                                <span class="pub-course-tag"><?= Response::e($course['tag']) ?></span>
                            </div>
                            <div class="pub-course-body">
                                <h3><?= Response::e($course['title']) ?></h3>
                                <div class="pub-course-meta">
                                    <span><i class="fas fa-clock"></i> <?= Response::e($course['duration']) ?></span>
                                    <span><i class="fas fa-user-graduate"></i> <?= Response::e($course['eligibility']) ?></span>
                                </div>
                                <p class="cat-course-desc"><?= Response::e($course['short_desc']) ?></p>
                                <div class="pub-course-actions">
                                    <a href="<?= Response::e(public_url('courses/detail.php?course=' . urlencode($slug))) ?>" class="btn btn-outline btn-sm" style="flex: 1;">View Details</a>
                                    <button type="button" class="btn btn-primary btn-sm js-enquire-course" data-category="computer" data-course="<?= Response::e($course['title']) ?>" style="flex: 1;">Enquire Now</button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Practical Training Highlights -->
        <section class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-bolt"></i> Practical Focus</span>
                    <h2 class="pub-title">Hands-On <span>Training Highlights</span></h2>
                </div>
                <div class="pub-grid-4">
                    <?php foreach ($highlights as $hl): ?>
                        <div class="cat-highlight-card cat-reveal">
                            <div class="cat-highlight-icon"><i class="fas <?= Response::e($hl['icon']) ?>"></i></div>
                            <h3><?= Response::e($hl['title']) ?></h3>
                            <p><?= Response::e($hl['desc']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Classroom & Lab Photographs -->
        <section class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-images"></i> Inside Our Labs</span>
                    <h2 class="pub-title">Classroom &amp; <span>Lab Sessions</span></h2>
                </div>
                <div class="cat-photo-grid">
                    <?php foreach ($photos as $photo): ?>
                        <div class="cat-photo-card cat-reveal">
                            <img src="<?= Response::e(skillam_url($photo['src'])) ?>" alt="<?= Response::e($photo['label']) ?>" loading="lazy" decoding="async">
                            <span class="cat-photo-label"><?= Response::e($photo['label']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Career Opportunities -->
        <section class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-briefcase"></i> Career Paths</span>
                    <h2 class="pub-title">Career <span>Opportunities</span></h2>
                </div>
                <div class="cat-career-grid">
                    <?php foreach ($careers as $career): ?>
                        <div class="cat-career-item cat-reveal">
                            <i class="fas fa-check-circle"></i>
                            <span><?= Response::e($career) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Why Learn With Skillam -->
        <section class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-award"></i> The Skillam Advantage</span>
                    <h2 class="pub-title">Why Learn With <span>Skillam?</span></h2>
                </div>
                <div class="pub-grid-3">
                    <?php foreach ($whySkillam as $item): ?>
                        <div class="cat-highlight-card cat-reveal">
                            <div class="cat-highlight-icon"><i class="fas <?= Response::e($item['icon']) ?>"></i></div>
                            <h3><?= Response::e($item['title']) ?></h3>
                            <p><?= Response::e($item['desc']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Instant Course Enquiry -->
        <section id="contact" class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-paper-plane"></i> Quick Admission</span>
                    <h2 class="pub-title">Enquire for <span>Computer Courses</span></h2>
                </div>
                <?php require dirname(__DIR__) . '/includes/enquiry-form.php'; ?>
            </div>
        </section>
    </main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
