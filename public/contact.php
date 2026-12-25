<?php
/**
 * Skillam — Contact & Admission Enquiry Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle       = 'Contact & Admission Enquiry | Skillam';
$pageDescription = 'Apply for admission or request free career counselling at Skillam in New Delhi (Dwarka Mor) and Kanpur (Barra).';
$activeNav       = 'contact';

$preselectedCourse = trim((string) ($_GET['course'] ?? ''));
$enquirySource     = 'contact_page';

require __DIR__ . '/includes/header.php';
?>
    <main>
        <section class="pub-page-hero">
            <div class="container">
                <span class="pub-eyebrow"><i class="fas fa-paper-plane"></i> Admissions &amp; Counselling</span>
                <h1>Contact Skillam</h1>
                <p>Visit our New Delhi or Kanpur branch, call +91 81308 46706, or submit the admission enquiry form below.</p>
            </div>
        </section>

        <section id="contact" class="pub-section">
            <div class="container">
                <?php require __DIR__ . '/includes/enquiry-form.php'; ?>
            </div>
        </section>
    </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
