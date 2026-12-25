<?php
/**
 * Reusable Interactive Admission Enquiry Form & Branch Maps Partial
 * Optional: $preselectedCourse (string), $preselectedCategory (string), $enquirySource (string)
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

$categories = [
    ''         => 'All Courses',
    'computer' => 'Computer & IT',
    'aviation' => 'Aviation',
    'english'  => 'English',
];

$quickTopics = [
    'Fee & EMI details',
    'Pay After Placement info',
    'Morning batch',
    'Weekend batch',
    'Book a free demo class',
];
?>
<div class="pub-grid-2 enq-layout" style="align-items: start;">
    <div class="card enq-card">
        <div class="card-header">
            <div>
                <h3 style="margin: 0;">Admission Enquiry Form</h3>
                <p class="form-hint" style="margin: 2px 0 0;">Takes less than 30 seconds &bull; Instant counsellor callback</p>
            </div>
            <span class="badge badge-wine">Free Counselling</span>
        </div>

        <div class="card-body">
            <!-- Live Progress Indicator -->
            <div class="enq-progress-wrap" aria-live="polite">
                <div class="enq-progress-meta">
                    <span class="enq-progress-label js-enq-progress-label">Complete 3 required fields to submit</span>
                    <span class="enq-progress-pct js-enq-progress-pct">0%</span>
                </div>
                <div class="enq-progress-track" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                    <div class="enq-progress-fill js-enq-progress-fill" style="width: 0%;"></div>
                </div>
            </div>

            <form class="js-enquiry-form" method="POST" novalidate>
                <?= Csrf::field() ?>
                <input type="hidden" name="source" value="<?= Response::e($enquirySource) ?>">

                <!-- Full Name -->
                <div class="form-group enq-field" data-field="name">
                    <div class="enq-label-row">
                        <label class="form-label" for="enquiryName">Full Name <span class="enq-req">*</span></label>
                        <span class="enq-field-badge js-field-badge" aria-hidden="true"></span>
                    </div>
                    <input class="form-control" type="text" id="enquiryName" name="name" required autocomplete="name" placeholder="Enter your full name">
                    <div class="enq-field-error js-field-error" role="alert"></div>
                </div>

                <!-- Phone & Email -->
                <div class="pub-grid-2" style="gap: var(--space-3);">
                    <div class="form-group enq-field" data-field="phone">
                        <div class="enq-label-row">
                            <label class="form-label" for="enquiryPhone">Phone Number <span class="enq-req">*</span></label>
                            <span class="enq-field-badge js-field-badge" aria-hidden="true"></span>
                        </div>
                        <input class="form-control" type="tel" id="enquiryPhone" name="phone" required autocomplete="tel" inputmode="numeric" maxlength="15" placeholder="10-digit mobile number">
                        <div class="enq-field-error js-field-error" role="alert"></div>
                    </div>
                    <div class="form-group enq-field" data-field="email">
                        <div class="enq-label-row">
                            <label class="form-label" for="enquiryEmail">Email Address <span class="enq-opt">(Optional)</span></label>
                            <span class="enq-field-badge js-field-badge" aria-hidden="true"></span>
                        </div>
                        <input class="form-control" type="email" id="enquiryEmail" name="email" autocomplete="email" placeholder="you@example.com">
                        <div class="enq-field-error js-field-error" role="alert"></div>
                    </div>
                </div>

                <!-- Interactive Category Filter Pills -->
                <div class="form-group">
                    <label class="form-label" id="enquiryCategoryLabel">Filter by Category</label>
                    <div class="enq-pill-group" role="group" aria-labelledby="enquiryCategoryLabel">
                        <?php foreach ($categories as $catVal => $catLabel): ?>
                            <button type="button"
                                    class="enq-pill js-enq-cat-pill <?= $preselectedCategory === $catVal ? 'is-active' : '' ?>"
                                    data-category="<?= Response::e($catVal) ?>"
                                    aria-pressed="<?= $preselectedCategory === $catVal ? 'true' : 'false' ?>">
                                <?= Response::e($catLabel) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <select class="form-select enq-sr-select" id="enquiryCategory" aria-hidden="true" tabindex="-1">
                        <?php foreach ($categories as $catVal => $catLabel): ?>
                            <option value="<?= Response::e($catVal) ?>" <?= $preselectedCategory === $catVal ? 'selected' : '' ?>>
                                <?= Response::e($catLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Course Select + Live Course Preview -->
                <div class="form-group enq-field" data-field="course">
                    <div class="enq-label-row">
                        <label class="form-label" for="enquiryCourse">Select Course <span class="enq-req">*</span></label>
                        <span class="enq-field-badge js-field-badge" aria-hidden="true"></span>
                    </div>
                    <select class="form-select" id="enquiryCourse" name="course" required>
                        <option value="">-- Select a Course --</option>
                        <?php foreach ($coursesList as $c): ?>
                            <?php $cCat = (string) ($c['category'] ?? ''); ?>
                            <option value="<?= Response::e($c['title']) ?>"
                                    data-category="<?= Response::e($cCat) ?>"
                                    data-duration="<?= Response::e((string) ($c['duration'] ?? '')) ?>"
                                    data-mode="<?= Response::e((string) ($c['mode'] ?? '')) ?>"
                                    data-eligibility="<?= Response::e((string) ($c['eligibility'] ?? '')) ?>"
                                    data-tag="<?= Response::e((string) ($c['tag'] ?? '')) ?>"
                                    data-desc="<?= Response::e((string) ($c['short_desc'] ?? '')) ?>"
                                    <?= $preselectedCourse === $c['title'] ? 'selected' : '' ?>>
                                <?= Response::e($c['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="enq-field-error js-field-error" role="alert"></div>

                    <div class="enq-course-preview js-enq-course-preview" hidden>
                        <div class="enq-course-preview-top">
                            <strong class="js-preview-title"></strong>
                            <span class="badge badge-gold js-preview-tag"></span>
                        </div>
                        <p class="enq-course-preview-desc js-preview-desc"></p>
                        <div class="enq-course-preview-meta">
                            <span><i class="far fa-clock" aria-hidden="true"></i> <span class="js-preview-duration"></span></span>
                            <span><i class="fas fa-chalkboard-teacher" aria-hidden="true"></i> <span class="js-preview-mode"></span></span>
                            <span><i class="fas fa-user-graduate" aria-hidden="true"></i> <span class="js-preview-eligibility"></span></span>
                        </div>
                    </div>
                </div>

                <!-- Interactive Branch Selector Pills -->
                <div class="form-group">
                    <label class="form-label" id="enquiryBranchLabel">Preferred Branch</label>
                    <input type="hidden" id="enquiryBranch" name="branch" value="">
                    <div class="enq-pill-group" role="group" aria-labelledby="enquiryBranchLabel">
                        <button type="button" class="enq-pill js-enq-branch-pill is-active" data-branch="" aria-pressed="true">
                            Any / Online Counselling
                        </button>
                        <button type="button" class="enq-pill js-enq-branch-pill" data-branch="Delhi (Dwarka Mor)" aria-pressed="false">
                            <i class="fas fa-map-marker-alt" aria-hidden="true"></i> Delhi (Dwarka Mor)
                        </button>
                        <button type="button" class="enq-pill js-enq-branch-pill" data-branch="Kanpur (Barra)" aria-pressed="false">
                            <i class="fas fa-map-marker-alt" aria-hidden="true"></i> Kanpur (Barra)
                        </button>
                    </div>
                </div>

                <!-- Quick-Select Topics & Message -->
                <div class="form-group">
                    <div class="enq-label-row">
                        <label class="form-label" for="enquiryMessage">Your Message <span class="enq-opt">(Optional)</span></label>
                        <span class="enq-char-count js-enq-char-count">0 / 400</span>
                    </div>
                    <div class="enq-topic-chips" aria-label="Quick enquiry topics">
                        <?php foreach ($quickTopics as $topic): ?>
                            <button type="button" class="enq-topic-chip js-enq-topic" data-topic="<?= Response::e($topic) ?>" aria-pressed="false">
                                + <?= Response::e($topic) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <textarea class="form-textarea" id="enquiryMessage" name="message" maxlength="400" placeholder="Tap quick topics above or type your questions, preferred batch timing, or career goals..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block enq-submit-btn">
                    <span class="js-submit-text">Submit Admission Enquiry</span>
                    <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </button>
                <div class="js-form-status form-hint" role="status" aria-live="polite" style="margin-top: var(--space-3);"></div>
            </form>

            <!-- Interactive Success State -->
            <div class="enq-success-panel js-enq-success" hidden aria-live="polite">
                <div class="enq-success-icon" aria-hidden="true">
                    <i class="fas fa-check"></i>
                </div>
                <h4>Enquiry Submitted Successfully!</h4>
                <p class="js-enq-success-msg">Thank you! Our academic counsellor will contact you shortly.</p>
                <div class="enq-success-summary js-enq-success-summary"></div>
                <div class="enq-success-actions">
                    <button type="button" class="btn btn-outline js-enq-reset">Submit Another Enquiry</button>
                    <a href="tel:+918130846706" class="btn btn-primary">
                        <i class="fas fa-phone-alt" aria-hidden="true"></i> Call Counsellor
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="card enq-branches-card js-branches-card">
        <div class="card-header enq-branches-head">
            <div>
                <h3 style="margin: 0;">Our Training Centres</h3>
                <p class="form-hint" style="margin: 2px 0 0;">Switch branch to view map &amp; contact info</p>
            </div>
        </div>

        <div class="enq-branch-tabs" role="tablist" aria-label="Skillam Branches">
            <?php foreach ($branches as $idx => $branch): ?>
                <?php
                $branchKey = stripos($branch['name'], 'Delhi') !== false
                    ? 'Delhi (Dwarka Mor)'
                    : (stripos($branch['name'], 'Kanpur') !== false ? 'Kanpur (Barra)' : $branch['name']);
                $shortLabel = stripos($branch['name'], 'Delhi') !== false
                    ? 'Delhi (Dwarka Mor)'
                    : (stripos($branch['name'], 'Kanpur') !== false ? 'Kanpur (Barra)' : $branch['name']);
                $isFirst = ($idx === 0);
                ?>
                <button type="button"
                        role="tab"
                        class="enq-branch-tab js-branch-tab <?= $isFirst ? 'is-active' : '' ?>"
                        data-branch="<?= Response::e($branchKey) ?>"
                        aria-selected="<?= $isFirst ? 'true' : 'false' ?>">
                    <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                    <span><?= Response::e($shortLabel) ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <?php foreach ($branches as $idx => $branch): ?>
            <?php
            $branchKey = stripos($branch['name'], 'Delhi') !== false
                ? 'Delhi (Dwarka Mor)'
                : (stripos($branch['name'], 'Kanpur') !== false ? 'Kanpur (Barra)' : $branch['name']);
            $isFirst = ($idx === 0);
            ?>
            <div class="enq-branch-panel js-branch-panel"
                 role="tabpanel"
                 data-branch="<?= Response::e($branchKey) ?>"
                 <?= $isFirst ? '' : 'hidden' ?>>
                <iframe class="pub-branch-map enq-branch-map" title="<?= Response::e($branch['name']) ?>" src="<?= Response::e($branch['map_url']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                <div class="card-body enq-branch-body">
                    <div class="enq-branch-card-head">
                        <h4 class="enq-branch-title"><?= Response::e($branch['name']) ?></h4>
                        <button type="button" class="enq-select-branch-btn js-select-branch-card" data-branch="<?= Response::e($branchKey) ?>">
                            Select for Enquiry
                        </button>
                    </div>
                    <ul class="enq-branch-info-list">
                        <li>
                            <i class="fas fa-location-dot" aria-hidden="true"></i>
                            <span><?= Response::e($branch['address']) ?></span>
                        </li>
                        <li>
                            <i class="fas fa-phone-alt" aria-hidden="true"></i>
                            <span>
                                <a href="tel:<?= Response::e($branch['tel1']) ?>"><?= Response::e($branch['phone1']) ?></a>,
                                <a href="tel:<?= Response::e($branch['tel2']) ?>"><?= Response::e($branch['phone2']) ?></a>
                            </span>
                        </li>
                        <li>
                            <i class="fas fa-envelope" aria-hidden="true"></i>
                            <span><a href="mailto:<?= Response::e($branch['email']) ?>"><?= Response::e($branch['email']) ?></a></span>
                        </li>
                    </ul>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
