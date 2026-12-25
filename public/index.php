<?php
/**
 * Skillam — Public Homepage
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle       = 'Skillam | Aviation, Cabin Crew, Ground Staff & Hospitality Training';
$pageDescription = 'Skillam Aviation Academy in Delhi and Kanpur offers Cabin Crew, Ground Staff, and Hospitality Training with grooming, safety drills, and placement assistance.';
$activeNav       = 'home';

$heroCms         = skillam_cms_section('home', 'hero');
$stats           = skillam_stats();
$courses         = skillam_courses();
$aviationCourses = array_filter($courses, static fn (array $c): bool => ($c['category'] ?? '') === 'aviation');
$faculty         = skillam_faculty();
$airlines        = skillam_airlines();
$testimonials    = skillam_testimonials();
$galleryPreview  = array_slice(skillam_gallery_items(), 0, 8);
$batches         = skillam_get_upcoming_batches('aviation', 3);
$faqs            = array_slice(skillam_faqs('aviation'), 0, 6);

$nextBatchDate = null;
foreach ($batches as $b) {
    if (!empty($b['start_date'])) {
        $nextBatchDate = $b['start_date'];
        break;
    }
}

require __DIR__ . '/includes/header.php';
?>
    <main>
        <!-- Hero Section -->
        <section class="pub-hero">
            <div class="container pub-hero-grid">
                <div>
                    <div class="pub-motto-pill">
                        <i class="fas fa-sparkles" aria-hidden="true"></i>
                        <span>Transforming a person into a personality</span>
                    </div>
                    <div class="pub-hero-badge">
                        <i class="fas fa-plane-departure"></i>
                        <span><?= Response::e($heroCms['subtitle'] ?? 'Skillam Aviation Academy — Cabin Crew, Ground Staff & Hospitality') ?></span>
                    </div>
                    <h1 class="pub-hero-title">
                        <?= Response::e($heroCms['title'] ?? 'Give Wings to Your Career in') ?> <br>
                        <span class="pub-hero-rotator" id="heroRotator">Cabin Crew &amp; Air Hostess</span>
                    </h1>
                    <p class="pub-hero-desc">
                        <?= Response::e($heroCms['body'] ?? 'Skillam Aviation prepares ambitious learners in Delhi & Kanpur with practical cabin crew and ground staff training, grooming, interview preparation, and dedicated airline placement assistance.') ?>
                    </p>
                    <div class="pub-hero-ctas">
                        <a href="#courses" class="btn btn-gold"><i class="fas fa-compass"></i> Explore Aviation Courses</a>
                        <a href="#contact" class="btn btn-outline-light"><i class="fas fa-graduation-cap"></i> Apply for Admission</a>
                        <a href="<?= Response::e(skillam_url('portal/student/')) ?>" class="btn btn-outline-light"><i class="fas fa-user-graduate"></i> Student Portal</a>
                    </div>

                    <div class="pub-hero-tracks" role="group" aria-label="Interactive Aviation Tracks">
                        <button type="button" class="pub-track-btn is-active" data-track="cabin"><i class="fas fa-plane"></i> Cabin Crew</button>
                        <button type="button" class="pub-track-btn" data-track="ground"><i class="fas fa-building"></i> Ground Staff</button>
                        <button type="button" class="pub-track-btn" data-track="aocs"><i class="fas fa-concierge-bell"></i> Hospitality Training</button>
                        <button type="button" class="pub-track-btn" data-track="aviation"><i class="fas fa-award"></i> Aviation Program</button>
                    </div>
                </div>

                <div class="pub-hero-card">
                    <img
                        id="heroPreviewImg"
                        src="<?= Response::e(skillam_url($heroCms['media_path'] ?? 'images/Smiling Airline Crew at the Airport.png')) ?>"
                        data-img-cabin="<?= Response::e(skillam_url('images/Smiling Airline Crew at the Airport.png')) ?>"
                        data-img-ground="<?= Response::e(skillam_url('images/aviation2.webp')) ?>"
                        data-img-aocs="<?= Response::e(skillam_url('images/aviation6.webp')) ?>"
                        data-img-aviation="<?= Response::e(skillam_url('images/aviation.webp')) ?>"
                        alt="Skillam Aviation and Career Training"
                    >
                    <div class="pub-hero-float">
                        <div>
                            <strong id="heroFloatTitle">Pay After Placement Available</strong>
                            <span id="heroFloatDesc">Cabin Crew, Ground Staff &amp; Hospitality Programs</span>
                        </div>
                        <a
                            id="heroFloatLink"
                            href="<?= Response::e(public_url('courses/aviation.php')) ?>"
                            data-url-aviation="<?= Response::e(public_url('courses/aviation.php')) ?>"
                            data-url-cabin="<?= Response::e(public_url('courses/detail.php?course=cabin-crew')) ?>"
                            data-url-ground="<?= Response::e(public_url('courses/detail.php?course=ground-staff')) ?>"
                            data-url-aocs="<?= Response::e(public_url('courses/detail.php?course=aocs')) ?>"
                            class="btn btn-primary btn-sm"
                        >Details</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Announcement Ticker -->
        <div class="pub-ticker" aria-label="Institute Highlights">
            <div class="pub-ticker-track">
                <span class="pub-ticker-item"><i class="fas fa-plane"></i> <strong>Skillam Aviation:</strong> Cabin Crew, Ground Staff &amp; Hospitality Admissions Open</span>
                <span class="pub-ticker-item"><i class="fas fa-award"></i> <strong>Pay After Placement:</strong> Available on Eligible Aviation Programs</span>
                <span class="pub-ticker-item"><i class="fas fa-user-tie"></i> <strong>Airline Grooming &amp; Mock Interviews:</strong> Offline Batches in Delhi &amp; Kanpur</span>
                <span class="pub-ticker-item"><i class="fas fa-shield-alt"></i> <strong>In-Flight Safety &amp; Airport Operations:</strong> 100% Practical Training</span>
                <span class="pub-ticker-item"><i class="fas fa-plane"></i> <strong>Skillam Aviation:</strong> Cabin Crew, Ground Staff &amp; Hospitality Admissions Open</span>
                <span class="pub-ticker-item"><i class="fas fa-award"></i> <strong>Pay After Placement:</strong> Available on Eligible Aviation Programs</span>
            </div>
        </div>

        <!-- Stats Section -->
        <section id="stats" class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-grid-4">
                    <?php foreach ($stats as $stat): ?>
                        <div class="pub-stat-card">
                            <div class="pub-stat-icon">
                                <img src="<?= Response::e(skillam_url((string) $stat['icon'])) ?>" alt="<?= Response::e((string) $stat['label']) ?>" loading="lazy">
                            </div>
                            <div class="pub-stat-value"><?= Response::e((string) $stat['display']) ?></div>
                            <div class="pub-stat-label"><?= Response::e((string) $stat['label']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Aviation Career Programs -->
        <section id="courses" class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-plane"></i> Aviation Academy</span>
                    <h2 class="pub-title">Our Specialized <span>Aviation Programs</span></h2>
                    <p class="pub-subtitle">Industry-aligned offline aviation programs in Cabin Crew, Ground Staff, and Airport Operations (AO/CS).</p>
                </div>

                <div class="pub-grid-2" id="homeCoursesGrid">
                    <?php foreach ($aviationCourses as $course): ?>
                        <article class="pub-course-card" data-course-cat="<?= Response::e($course['category']) ?>">
                            <div class="pub-course-media">
                                <img src="<?= Response::e(skillam_url($course['image'])) ?>" alt="<?= Response::e($course['title']) ?>" loading="lazy">
                                <span class="pub-course-tag"><?= Response::e($course['tag']) ?></span>
                            </div>
                            <div class="pub-course-body">
                                <h3><?= Response::e($course['title']) ?></h3>
                                <div class="pub-course-meta">
                                    <span><i class="fas fa-clock"></i> <?= Response::e($course['duration']) ?></span>
                                    <span><i class="fas fa-chalkboard-teacher"></i> <?= Response::e($course['mode']) ?></span>
                                </div>
                                <p class="form-hint" style="font-size: var(--text-sm); margin-bottom: var(--space-3);"><?= Response::e($course['short_desc']) ?></p>
                                <ul class="pub-course-list">
                                    <?php foreach ($course['highlights'] as $hl): ?>
                                        <li><i class="fas fa-check"></i> <?= Response::e($hl) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <div class="pub-course-actions">
                                    <a href="<?= Response::e(public_url('courses/detail.php?course=' . $course['slug'])) ?>" class="btn btn-outline btn-sm" style="flex: 1;">Details</a>
                                    <button type="button" class="btn btn-primary btn-sm js-enquire-course" data-course="<?= Response::e($course['title']) ?>" style="flex: 1;">Enquire Now</button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Why Choose Skillam + Video -->
        <section class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-grid-2" style="align-items: center;">
                    <div>
                        <span class="pub-eyebrow"><i class="fas fa-star"></i> Why Choose Skillam</span>
                        <h2 class="pub-title">Building Confident Professionals for <span>Aviation &amp; Corporate Careers</span></h2>
                        <p class="form-hint" style="font-size: var(--text-base);">
                            At Skillam (Dwarka Mor, New Delhi &amp; Barra, Kanpur), confidence, practical skills, and personal mentorship turn career aspirations into reality.
                        </p>
                        <div class="pub-grid-2" style="gap: var(--space-3); margin: var(--space-5) 0;">
                            <div class="card card-body" style="padding: var(--space-4);">
                                <strong style="color: var(--color-deep-wine);"><i class="fas fa-chalkboard-teacher"></i> Experienced Trainers</strong>
                                <p class="form-hint" style="margin: var(--space-1) 0 0;">Aviation, language &amp; IT mentors.</p>
                            </div>
                            <div class="card card-body" style="padding: var(--space-4);">
                                <strong style="color: var(--color-deep-wine);"><i class="fas fa-plane"></i> Practical Training</strong>
                                <p class="form-hint" style="margin: var(--space-1) 0 0;">Simulations, role-plays &amp; labs.</p>
                            </div>
                            <div class="card card-body" style="padding: var(--space-4);">
                                <strong style="color: var(--color-deep-wine);"><i class="fas fa-user-tie"></i> Grooming &amp; Etiquette</strong>
                                <p class="form-hint" style="margin: var(--space-1) 0 0;">Airline presentation &amp; body language.</p>
                            </div>
                            <div class="card card-body" style="padding: var(--space-4);">
                                <strong style="color: var(--color-deep-wine);"><i class="fas fa-briefcase"></i> Placement Support</strong>
                                <p class="form-hint" style="margin: var(--space-1) 0 0;">Mock interviews &amp; recruiter connects.</p>
                            </div>
                        </div>
                        <a href="<?= Response::e(public_url('about.php')) ?>" class="btn btn-primary">Know More About Skillam</a>
                    </div>

                    <div class="card" style="background-color: var(--color-deep-wine);">
                        <video controls preload="metadata" style="width: 100%; display: block; max-height: 400px; object-fit: cover;">
                            <source src="<?= Response::e(skillam_url('images/Aviation Video.mp4')) ?>" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    </div>
                </div>
            </div>
        </section>

        <!-- Faculty Section -->
        <section class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-users"></i> Training Team</span>
                    <h2 class="pub-title">Meet Our <span>Trainers &amp; Mentors</span></h2>
                    <p class="pub-subtitle">Dedicated instructors guiding learners in aviation, English communication, personality development, and IT.</p>
                </div>

                <div class="pub-grid-4">
                    <?php foreach (array_slice($faculty, 0, 4) as $member): ?>
                        <div class="card pub-faculty-card">
                            <img class="pub-faculty-avatar" src="<?= Response::e(skillam_url($member['image'])) ?>" alt="<?= Response::e($member['name']) ?>" loading="lazy">
                            <h3 style="font-size: var(--text-lg); margin-bottom: var(--space-1);"><?= Response::e($member['name']) ?></h3>
                            <span class="badge badge-wine" style="margin-bottom: var(--space-2);"><?= Response::e($member['role']) ?></span>
                            <p class="form-hint" style="margin: 0; font-size: var(--text-xs);"><?= Response::e($member['bio']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div style="text-align: center; margin-top: var(--space-6);">
                    <a href="<?= Response::e(public_url('about.php#faculty')) ?>" class="btn btn-outline btn-sm">View Full Training Team</a>
                </div>
            </div>
        </section>

        <!-- Placements & Leading Airlines -->
        <section class="pub-section pub-section--wine">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-award"></i> Placements &amp; Recruiters</span>
                    <h2 class="pub-title">Skillam <span>Works With Leading Companies</span></h2>
                    <p class="pub-subtitle">We prepare students for leading domestic and international airlines and corporate employers.</p>
                </div>

                <div class="pub-grid-4">
                    <div class="pub-cd-box"><strong>200+</strong><span>Students Placed</span></div>
                    <div class="pub-cd-box"><strong>10+</strong><span>Partnered Airlines</span></div>
                    <div class="pub-cd-box"><strong>₹5 - ₹12 LPA</strong><span>Average Salary</span></div>
                    <div class="pub-cd-box"><strong>98%</strong><span>Placement Rate</span></div>
                </div>

                <div class="pub-airlines">
                    <?php foreach ($airlines as $airline): ?>
                        <a class="pub-airline-item" href="<?= Response::e($airline['url']) ?>" target="_blank" rel="noopener" title="<?= Response::e($airline['name']) ?>">
                            <img src="<?= Response::e(skillam_url($airline['logo'])) ?>" alt="<?= Response::e($airline['name']) ?>" loading="lazy">
                        </a>
                    <?php endforeach; ?>
                </div>

                <div style="text-align: center; margin-top: var(--space-6);">
                    <a href="<?= Response::e(public_url('success-stories.php')) ?>" class="btn btn-gold">Explore Success Stories</a>
                </div>
            </div>
        </section>

        <!-- Upcoming Batches & Countdown -->
        <section class="pub-section">
            <div class="container">
                <div class="pub-batch-banner">
                    <div>
                        <span class="pub-eyebrow" style="background: rgba(255,255,255,0.16); color: var(--color-gold-soft);">
                            <i class="fas fa-calendar-check"></i> Upcoming Batches
                        </span>
                        <h2 style="color: var(--color-white); font-family: var(--font-serif);">Reserve Your Seat for the Next Batch</h2>
                        <p style="color: var(--color-beige);">
                            Admissions open for Cabin Crew, Ground Staff, and AO/CS Training at our Delhi &amp; Kanpur centres.
                        </p>
                        <div class="stack-sm" style="margin-bottom: var(--space-5);">
                            <?php foreach ($batches as $batch): ?>
                                <div style="font-size: var(--text-sm); color: var(--color-light-beige);">
                                    <i class="fas fa-check-circle" style="color: var(--color-gold-soft);"></i>
                                    <strong><?= Response::e((string) $batch['batch_name']) ?></strong>
                                    <?php if (!empty($batch['schedule_text'])): ?>
                                        — <?= Response::e((string) $batch['schedule_text']) ?>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div style="display: flex; flex-wrap: wrap; gap: var(--space-3);">
                            <a href="#contact" class="btn btn-gold">Reserve Your Seat</a>
                            <a href="tel:01145066413" class="btn btn-outline-light"><i class="fas fa-phone-alt" aria-hidden="true"></i> Call 011-45066413</a>
                        </div>
                    </div>
                    <div>
                        <div class="pub-countdown" aria-label="Countdown to next batch">
                            <div class="pub-cd-box"><strong id="cdDays" data-target-date="<?= Response::e((string) ($nextBatchDate ?? '')) ?>">00</strong><span>Days</span></div>
                            <div class="pub-cd-box"><strong id="cdHours">00</strong><span>Hours</span></div>
                            <div class="pub-cd-box"><strong id="cdMinutes">00</strong><span>Mins</span></div>
                            <div class="pub-cd-box"><strong id="cdSeconds">00</strong><span>Secs</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Testimonials -->
        <section class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-quote-left"></i> Student Voices</span>
                    <h2 class="pub-title">What Our <span>Students Say</span></h2>
                    <p class="pub-subtitle">Genuine feedback from learners trained at Skillam.</p>
                </div>

                <div class="card pub-testi-card" id="testimonialCard">
                    <?php $firstTesti = $testimonials[0]; ?>
                    <img id="testiAvatar" class="pub-testi-avatar" src="<?= Response::e(skillam_url($firstTesti['image'])) ?>" alt="<?= Response::e($firstTesti['name']) ?>" loading="lazy">
                    <h3 id="testiName" style="margin-bottom: var(--space-1);"><?= Response::e($firstTesti['name']) ?></h3>
                    <span id="testiRole" class="badge badge-wine"><?= Response::e($firstTesti['role']) ?></span>
                    <p id="testiQuote" class="pub-testi-quote">"<?= Response::e($firstTesti['quote']) ?>"</p>
                    <div style="color: var(--color-gold); margin-bottom: var(--space-4);">★★★★★</div>

                    <div style="display: flex; align-items: center; justify-content: center; gap: var(--space-4);">
                        <button type="button" class="btn btn-secondary btn-sm" id="testiPrev" aria-label="Previous testimonial"><i class="fas fa-arrow-left"></i></button>
                        <span id="testiIndicator" class="form-hint" style="font-weight: 600;">1 / <?= count($testimonials) ?></span>
                        <button type="button" class="btn btn-secondary btn-sm" id="testiNext" aria-label="Next testimonial"><i class="fas fa-arrow-right"></i></button>
                    </div>
                </div>
                <script>
                    window.SKILLAM_TESTIMONIALS = <?= json_encode(array_map(static function ($t) {
                        $t['image'] = skillam_url($t['image']);
                        return $t;
                    }, $testimonials), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
                </script>
            </div>
        </section>

        <!-- Gallery Preview -->
        <section class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-images"></i> Campus Life</span>
                    <h2 class="pub-title">Life at <span>Skillam</span></h2>
                    <p class="pub-subtitle">Moments from our aviation training, classrooms, practical labs, and student events.</p>
                </div>

                <div class="pub-gallery-grid">
                    <?php foreach ($galleryPreview as $item): ?>
                        <div class="pub-gallery-item" data-category="<?= Response::e($item['category']) ?>">
                            <img src="<?= Response::e(skillam_url($item['src'])) ?>" alt="<?= Response::e($item['alt']) ?>" loading="lazy">
                            <div class="pub-gallery-overlay"><?= Response::e($item['label']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="text-align: center; margin-top: var(--space-6);">
                    <a href="<?= Response::e(public_url('gallery.php')) ?>" class="btn btn-outline">View Full Photo Gallery</a>
                </div>
            </div>
        </section>

        <!-- Lightbox -->
        <div class="pub-lightbox" id="pubLightbox" role="dialog" aria-modal="true" aria-hidden="true" aria-label="Image Preview">
            <button type="button" class="pub-lightbox-btn pub-lightbox-close" id="pubLightboxClose" aria-label="Close">&times;</button>
            <button type="button" class="pub-lightbox-btn pub-lightbox-prev" id="pubLightboxPrev" aria-label="Previous image">&#10094;</button>
            <img src="" alt="" id="pubLightboxImg">
            <button type="button" class="pub-lightbox-btn pub-lightbox-next" id="pubLightboxNext" aria-label="Next image">&#10095;</button>
        </div>

        <!-- FAQs Preview -->
        <section id="faqs" class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-question-circle"></i> FAQs</span>
                    <h2 class="pub-title">Frequently Asked <span>Questions</span></h2>
                    <p class="pub-subtitle">Answers to common questions about Skillam courses, eligibility, and admissions.</p>
                </div>

                <div class="pub-accordion-list">
                    <?php foreach ($faqs as $faq): ?>
                        <div class="pub-accordion-item">
                            <button type="button" class="pub-accordion-btn" aria-expanded="false">
                                <span><?= Response::e($faq['q']) ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="pub-accordion-panel">
                                <p style="margin: 0;"><?= Response::e($faq['a']) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="text-align: center; margin-top: var(--space-6);">
                    <a href="<?= Response::e(public_url('faqs.php')) ?>" class="btn btn-outline btn-sm">View All FAQs</a>
                </div>
            </div>
        </section>

        <!-- Admission Enquiry CTA -->
        <section id="contact" class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-paper-plane"></i> Admissions Open</span>
                    <h2 class="pub-title">Apply for Admission or <span>Request Counselling</span></h2>
                    <p class="pub-subtitle">Fill out the form below and our academic counsellor will get in touch with batch details.</p>
                </div>

                <?php
                $enquirySource = 'homepage';
                require __DIR__ . '/includes/enquiry-form.php';
                ?>
            </div>
        </section>
    </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
