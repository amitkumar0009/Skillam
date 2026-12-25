<?php
/**
 * Public Website Header & Navigation Partial
 *
 * Expected optional variables before include:
 *   $pageTitle       (string)
 *   $pageDescription (string)
 *   $activeNav       (string: 'home'|'about'|'aviation'|'english'|'computer'|'gallery'|'stories'|'faqs'|'contact')
 */

declare(strict_types=1);

$pageTitle       = $pageTitle ?? 'Skillam | Aviation, Cabin Crew, Spoken English & Computer Training';
$pageDescription = $pageDescription ?? 'Skillam is a career-focused institute in Delhi and Kanpur offering Aviation Training, Cabin Crew, Ground Staff, AO/CS, Spoken English, Personality Development, and Computer Courses.';
$activeNav       = $activeNav ?? 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Response::e($pageTitle) ?></title>
    <meta name="description" content="<?= Response::e($pageDescription) ?>">
    <link rel="icon" type="image/png" href="<?= Response::e(skillam_url('images/skillam-logo.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/components.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/public.css') ?>">
</head>
<body>
    <!-- Top Info Strip (Desktop) -->
    <div class="pub-topbar">
        <div class="container pub-topbar-inner">
            <div class="pub-topbar-left">
                <span><i class="fas fa-map-marker-alt"></i> New Delhi (Dwarka Mor) &amp; Kanpur (Barra)</span>
                <a href="mailto:Info@skillamedtech.in"><i class="fas fa-envelope"></i> Info@skillamedtech.in</a>
            </div>
            <div class="pub-topbar-right">
                <a href="<?= Response::e(skillam_url('portal/auth/login.php')) ?>" class="pub-portal-link">
                    <i class="fas fa-right-to-bracket"></i> Portal Login
                </a>
            </div>
        </div>
    </div>

    <!-- Sticky Main Header -->
    <header class="pub-header" id="pubHeader">
        <div class="container pub-nav-inner">
            <a class="pub-brand" href="<?= Response::e(public_url('index.php')) ?>">
                <img src="<?= Response::e(skillam_url('images/skillam-logo.png')) ?>" alt="Skillam Logo" width="40" height="40">
                <span class="pub-brand-text">Skillam</span>
            </a>

            <nav class="pub-nav" aria-label="Primary Navigation">
                <ul class="pub-nav-list">
                    <li><a class="pub-nav-link <?= $activeNav === 'home' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('index.php')) ?>">Home</a></li>
                    <li><a class="pub-nav-link <?= $activeNav === 'about' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('about.php')) ?>">About Us</a></li>
                    <li class="pub-nav-dropdown">
                        <a class="pub-nav-link <?= $activeNav === 'aviation' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('courses/aviation.php')) ?>" aria-expanded="false" aria-haspopup="true">
                            Aviation <i class="fas fa-chevron-down pub-caret"></i>
                        </a>
                        <ul class="pub-dropdown-menu">
                            <li class="pub-dropdown-label">Aviation Programs</li>
                            <li><a href="<?= Response::e(public_url('courses/aviation.php')) ?>">All Aviation Courses</a></li>
                            <li><a href="<?= Response::e(public_url('courses/detail.php?course=cabin-crew')) ?>">Cabin Crew Training</a></li>
                            <li><a href="<?= Response::e(public_url('courses/detail.php?course=ground-staff')) ?>">Ground Staff Training</a></li>
                            <li><a href="<?= Response::e(public_url('courses/detail.php?course=aocs')) ?>">AO/CS Training</a></li>
                            <li class="pub-dropdown-label">Tools &amp; Apply</li>
                            <li><a href="<?= Response::e(public_url('courses/detail.php?course=cabin-crew#eligibility-checker')) ?>">Eligibility Checker</a></li>
                            <li><a href="<?= Response::e(public_url('courses/detail.php?course=cabin-crew#compare')) ?>">Compare Aviation Courses</a></li>
                            <li><a href="<?= Response::e(public_url('apply.php?course=cabin-crew')) ?>">Apply for Aviation</a></li>
                        </ul>
                    </li>
                    <li class="pub-nav-dropdown">
                        <a class="pub-nav-link <?= $activeNav === 'english' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('courses/english.php')) ?>" aria-expanded="false" aria-haspopup="true">
                            Language <i class="fas fa-chevron-down pub-caret"></i>
                        </a>
                        <ul class="pub-dropdown-menu">
                            <li class="pub-dropdown-label">English Programs</li>
                            <li><a href="<?= Response::e(public_url('courses/english.php')) ?>">Spoken English &amp; Fluency</a></li>
                            <li><a href="<?= Response::e(public_url('courses/detail.php?course=english-language')) ?>">Course Details &amp; Syllabus</a></li>
                            <li><a href="<?= Response::e(public_url('apply.php?course=english-language')) ?>">Apply for English</a></li>
                        </ul>
                    </li>
                    <li class="pub-nav-dropdown">
                        <a class="pub-nav-link <?= $activeNav === 'computer' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('courses/computer.php')) ?>" aria-expanded="false" aria-haspopup="true">
                            Computer <i class="fas fa-chevron-down pub-caret"></i>
                        </a>
                        <ul class="pub-dropdown-menu">
                            <li class="pub-dropdown-label">Computer &amp; IT</li>
                            <li><a href="<?= Response::e(public_url('courses/computer.php')) ?>">All Computer Courses</a></li>
                            <li><a href="<?= Response::e(public_url('courses/detail.php?course=basic-computer')) ?>">Basic Computer Training</a></li>
                            <li><a href="<?= Response::e(public_url('courses/detail.php?course=advanced-computer')) ?>">Advanced Computer Training</a></li>
                            <li><a href="<?= Response::e(public_url('apply.php?course=basic-computer')) ?>">Apply for Computer</a></li>
                        </ul>
                    </li>
                    <li><a class="pub-nav-link <?= $activeNav === 'gallery' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('gallery.php')) ?>">Gallery</a></li>
                </ul>
            </nav>

            <div class="pub-nav-actions">
                <a href="tel:+918130846706" class="pub-phone-link">
                    <i class="fas fa-phone-alt"></i> +91 81308 46706
                </a>
                <a href="<?= Response::e(skillam_url('portal/auth/login.php')) ?>" class="btn btn-outline btn-sm">
                    <i class="fas fa-right-to-bracket"></i> Portal Login
                </a>
                <a href="<?= Response::e(public_url('contact.php')) ?>" class="btn btn-primary btn-sm">Enquire Now</a>
                <button type="button" class="pub-hamburger" data-drawer-open="#mobileNavDrawer" aria-label="Open menu">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Mobile Navigation Drawer -->
    <div class="drawer-backdrop"></div>
    <aside class="drawer" id="mobileNavDrawer" aria-hidden="true" aria-label="Mobile Navigation">
        <div class="pub-drawer-head">
            <a class="pub-brand" href="<?= Response::e(public_url('index.php')) ?>">
                <img src="<?= Response::e(skillam_url('images/skillam-logo.png')) ?>" alt="Skillam Logo" width="34" height="34">
                <span class="pub-brand-text">Skillam</span>
            </a>
            <button type="button" class="btn btn-secondary btn-sm" data-drawer-close aria-label="Close menu">&times;</button>
        </div>
        <div class="pub-drawer-body">
            <a class="pub-drawer-link <?= $activeNav === 'home' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('index.php')) ?>">Home</a>
            <a class="pub-drawer-link <?= $activeNav === 'about' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('about.php')) ?>">About Us</a>

            <div class="pub-drawer-group">
                <div class="pub-drawer-group-title">Aviation</div>
                <a class="pub-drawer-sublink" href="<?= Response::e(public_url('courses/aviation.php')) ?>">All Aviation Courses</a>
                <a class="pub-drawer-sublink" href="<?= Response::e(public_url('courses/detail.php?course=cabin-crew')) ?>">Cabin Crew Training</a>
                <a class="pub-drawer-sublink" href="<?= Response::e(public_url('courses/detail.php?course=ground-staff')) ?>">Ground Staff Training</a>
                <a class="pub-drawer-sublink" href="<?= Response::e(public_url('courses/detail.php?course=aocs')) ?>">AO/CS Training</a>
            </div>

            <div class="pub-drawer-group">
                <div class="pub-drawer-group-title">Language</div>
                <a class="pub-drawer-sublink" href="<?= Response::e(public_url('courses/english.php')) ?>">Spoken English &amp; Fluency</a>
                <a class="pub-drawer-sublink" href="<?= Response::e(public_url('courses/detail.php?course=english-language')) ?>">Course Details &amp; Syllabus</a>
                <a class="pub-drawer-sublink" href="<?= Response::e(public_url('apply.php?course=english-language')) ?>">Apply for English</a>
            </div>

            <div class="pub-drawer-group">
                <div class="pub-drawer-group-title">Computer</div>
                <a class="pub-drawer-sublink" href="<?= Response::e(public_url('courses/computer.php')) ?>">All Computer Courses</a>
                <a class="pub-drawer-sublink" href="<?= Response::e(public_url('courses/detail.php?course=basic-computer')) ?>">Basic Computer</a>
                <a class="pub-drawer-sublink" href="<?= Response::e(public_url('courses/detail.php?course=advanced-computer')) ?>">Advanced Computer</a>
            </div>

            <a class="pub-drawer-link <?= $activeNav === 'gallery' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('gallery.php')) ?>">Gallery</a>

            <div class="pub-drawer-group" style="margin-top: var(--space-4);">
                <div class="pub-drawer-group-title">Portal</div>
                <a class="pub-drawer-sublink" href="<?= Response::e(skillam_url('portal/auth/login.php')) ?>"><i class="fas fa-right-to-bracket"></i> Portal Login</a>
            </div>

            <div style="margin-top: var(--space-5); display: grid; gap: var(--space-2);">
                <a href="<?= Response::e(public_url('apply.php')) ?>" class="btn btn-primary btn-block">Apply for Admission</a>
                <a href="<?= Response::e(public_url('track-application.php')) ?>" class="btn btn-secondary btn-block">Track Application</a>
                <a href="tel:+918130846706" class="btn btn-outline btn-block"><i class="fas fa-phone-alt"></i> +91 81308 46706</a>
            </div>
        </div>
    </aside>
