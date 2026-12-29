<?php
/**
 * Shared Student Testimonials Section Partial
 *
 * Expects:
 *  - $testimonials (array<int, array<string, string>>)
 *  - $testimonialsSectionClass (optional string, defaults to 'pub-section pub-section--beige')
 */

declare(strict_types=1);

$sectionClass = $testimonialsSectionClass ?? 'pub-section pub-section--beige';
?>
        <!-- Student Testimonials -->
        <section class="<?= Response::e($sectionClass) ?>">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-quote-left"></i> Student Voices</span>
                    <h2 class="pub-title">Student <span>Testimonials</span></h2>
                </div>
                <?php if (empty($testimonials)): ?>
                    <p style="text-align: center; color: var(--color-warm-gray, #6b5e57); padding: 2rem 0; margin: 0;">No testimonials added yet.</p>
                <?php else: ?>
                    <div class="pub-grid-3">
                        <?php foreach ($testimonials as $t):
                            $tName  = (string) ($t['name'] ?? 'Student');
                            $tRole  = (string) ($t['role'] ?? 'Skillam Student');
                            $tQuote = (string) ($t['quote'] ?? '');
                            $tImage = trim((string) ($t['image'] ?? ''));
                            $initial = strtoupper(substr($tName, 0, 1)) ?: 'S';
                        ?>
                            <div class="card card-body cat-reveal">
                                <div style="display: flex; align-items: center; gap: var(--space-3); margin-bottom: var(--space-3);">
                                    <?php if ($tImage !== ''): ?>
                                        <img src="<?= Response::e(skillam_url($tImage)) ?>" alt="<?= Response::e($tName) ?>" width="48" height="48" loading="lazy" style="border-radius: 50%; object-fit: cover;">
                                    <?php else: ?>
                                        <span aria-hidden="true" style="width: 48px; height: 48px; border-radius: 50%; background: var(--color-deep-wine); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: var(--text-lg); flex-shrink: 0;"><?= Response::e($initial) ?></span>
                                    <?php endif; ?>
                                    <div>
                                        <strong style="display: block; color: var(--color-deep-wine);"><?= Response::e($tName) ?></strong>
                                        <span class="form-hint" style="font-size: var(--text-xs);"><?= Response::e($tRole) ?></span>
                                    </div>
                                </div>
                                <p style="font-size: var(--text-sm); color: var(--color-charcoal); margin: 0;">"<?= Response::e($tQuote) ?>"</p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
