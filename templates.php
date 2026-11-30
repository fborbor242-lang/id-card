<?php
require_once __DIR__ . '/config/config.php';
render_header('Explore certificate templates', 'gallery');
$templates = [];
$categories = [];
$databaseWarning = null;
try {
    $templates = certificate_template_options();
    $categories = array_values(array_unique(array_column($templates, 'category')));
} catch (PDOException $error) {
    error_log('Template gallery database error: ' . $error->getMessage());
    $databaseWarning = 'The template gallery needs its MySQL database and dynamic certificate migration. Import the project schema, run bin/migrate-dynamic-certificates.php, and reload this page.';
}
$sample = [
    'organization_name' => 'YOUR ORGANIZATION',
    'certificate_title' => 'Certificate of Achievement',
    'recipient_name' => 'Recipient Name',
    'course_name' => 'Course or Achievement',
    'description' => 'In recognition of dedication, achievement, and excellence.',
    'issue_date' => date('Y-m-d'),
    'director_name' => 'Director / Instructor',
    'certificate_id' => 'B231-XXXXXXXXXX',
];
?>
<section class="gallery-top">
    <span class="eyebrow">The template collection</span>
    <h1>Find a design worth celebrating.</h1>
    <p>Browse <?= count($templates) ?> reusable certificate designs, preview the front and back, and start with any active certificate type.</p>
</section>
<?php if ($databaseWarning !== null): ?><div class="flash flash-error" role="alert"><?= e($databaseWarning) ?></div><?php endif; ?>
<div class="gallery-tools">
    <input class="search-box" type="search" placeholder="Search designs..." aria-label="Search templates" data-gallery-search>
    <select class="category-filter" aria-label="Filter by category" data-gallery-category>
        <option value="">All collections</option>
        <?php foreach ($categories as $category): ?><option value="<?= e($category) ?>"><?= e($category) ?></option><?php endforeach; ?>
    </select>
    <span class="gallery-count" data-gallery-count><?= count($templates) ?> designs</span>
</div>
<section class="template-grid" aria-label="Certificate template gallery">
    <?php foreach ($templates as $template): ?>
        <article class="template-card" data-template-card data-name="<?= e(strtolower($template['name'])) ?>" data-category="<?= e($template['category']) ?>">
            <div class="template-preview">
                <?= render_certificate($template, $sample) ?>
            </div>
            <div class="template-info">
                <div class="template-meta"><span><?= e($template['category']) ?></span><span><?= e(ucfirst($template['orientation'])) ?><?= $template['is_custom'] ? ' · Custom' : '' ?></span></div>
                <h2><?= e($template['name']) ?></h2>
                <div class="template-actions">
                    <a class="button button-primary button-small" href="<?= e(url('create.php?template=' . $template['id'] . '&mode=quick&step=1')) ?>">Choose type</a>
                    <a class="button button-outline button-small" href="<?= e(url('create.php?template=' . $template['id'] . '&mode=custom&step=1')) ?>">Customize</a>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
    <p class="empty-gallery" data-gallery-empty <?= $templates === [] ? '' : 'hidden' ?>>No designs match your search. Try another name or collection.</p>
</section>
<?php render_footer(); ?>
