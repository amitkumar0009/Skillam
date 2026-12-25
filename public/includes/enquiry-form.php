<?php
/**
 * Reusable Admission Enquiry Form & Branch Maps Partial
 * Optional: $preselectedCourse (string), $enquirySource (string)
 */

declare(strict_types=1);

$preselectedCourse   = $preselectedCourse ?? '';
$preselectedCategory = $preselectedCategory ?? '';
$enquirySource       = $enquirySource ?? 'website';
$branches            = skillam_branches();
$coursesList         = skillam_courses();

if ($preselectedCategory === '' && $preselectedCourse !== '') {
    foreach ($coursesList as $c) {
        if (strcasecmp($c['title'], $preselectedCourse) === 0 || strcasecmp($c['slug'], $preselectedCourse) === 0) {
            $preselectedCategory = (string) ($c['category'] ?? '');
            $preselectedCourse   = $c['title'];
            break;
        }
    }
}
?>
<div class="pub-grid-2" style="align-items: start;">
    <div class="card">
        <div class="card-header">
            <h3 style="margin: 0;">Admission Enquiry Form</h3>
            <span class="badge badge-wine">Free Counselling</span>
        </div>
        <div class="card-body">
            <form class="js-enquiry-form" method="POST" novalidate>
                <?= Csrf::field() ?>
                <input type="hidden" name="source" value="<?= Response::e($enquirySource) ?>">

                <div class="form-group">
                    <label class="form-label" for="enquiryName">Full Name *</label>
                    <input class="form-control" type="text" id="enquiryName" name="name" required placeholder="Enter your full name">
                </div>

                <div class="pub-grid-2" style="gap: var(--space-3);">
                    <div class="form-group">
                        <label class="form-label" for="enquiryPhone">Phone Number *</label>
                        <input class="form-control" type="tel" id="enquiryPhone" name="phone" required placeholder="10-digit mobile number">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="enquiryEmail">Email Address</label>
                        <input class="form-control" type="email" id="enquiryEmail" name="email" placeholder="you@example.com">
                    </div>
                </div>

                <div class="pub-grid-2" style="gap: var(--space-3);">
                    <div class="form-group">
                        <label class="form-label" for="enquiryCategory">Course Category</label>
                        <select class="form-select" id="enquiryCategory">
                            <option value="">All Categories</option>
                            <option value="computer" <?= $preselectedCategory === 'computer' ? 'selected' : '' ?>>Computer &amp; IT</option>
                            <option value="aviation" <?= $preselectedCategory === 'aviation' ? 'selected' : '' ?>>Aviation</option>
                            <option value="english" <?= $preselectedCategory === 'english' ? 'selected' : '' ?>>Language (English)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="enquiryCourse">Select Course *</label>
                        <select class="form-select" id="enquiryCourse" name="course" required>
                            <option value="">-- Select a Course --</option>
                            <?php foreach ($coursesList as $c): ?>
                                <?php $cCat = (string) ($c['category'] ?? ''); ?>
                                <option value="<?= Response::e($c['title']) ?>"
                                        data-category="<?= Response::e($cCat) ?>"
                                        <?= $preselectedCourse === $c['title'] ? 'selected' : '' ?>>
                                    <?= Response::e($c['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="enquiryBranch">Preferred Branch</label>
                    <select class="form-select" id="enquiryBranch" name="branch">
                        <option value="">Any / Online Counselling</option>
                        <option value="Delhi (Dwarka Mor)">Delhi (Dwarka Mor)</option>
                        <option value="Kanpur (Barra)">Kanpur (Barra)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="enquiryMessage">Your Message</label>
                    <textarea class="form-textarea" id="enquiryMessage" name="message" placeholder="Share your questions, preferred batch timing, or career goals..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Submit Admission Enquiry</button>
                <div class="js-form-status form-hint" role="status" aria-live="polite" style="margin-top: var(--space-3);"></div>
            </form>
        </div>
    </div>

    <div class="stack-md">
        <?php foreach ($branches as $branch): ?>
            <div class="card">
                <iframe class="pub-branch-map" title="<?= Response::e($branch['name']) ?>" src="<?= Response::e($branch['map_url']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                <div class="card-body">
                    <h3 style="margin-bottom: var(--space-2);"><?= Response::e($branch['name']) ?></h3>
                    <p class="form-hint" style="margin-bottom: var(--space-2); font-size: var(--text-sm);">
                        <strong>Address:</strong> <?= Response::e($branch['address']) ?>
                    </p>
                    <p class="form-hint" style="margin-bottom: var(--space-1); font-size: var(--text-sm);">
                        <strong>Phone:</strong>
                        <a href="tel:<?= Response::e($branch['tel1']) ?>"><?= Response::e($branch['phone1']) ?></a>,
                        <a href="tel:<?= Response::e($branch['tel2']) ?>"><?= Response::e($branch['phone2']) ?></a>
                    </p>
                    <p class="form-hint" style="margin: 0; font-size: var(--text-sm);">
                        <strong>Email:</strong> <a href="mailto:<?= Response::e($branch['email']) ?>"><?= Response::e($branch['email']) ?></a>
                    </p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
