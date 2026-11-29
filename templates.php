<?php
require_once __DIR__ . '/config/config.php';
render_header('Explore certificate templates', 'gallery');
$templates = certificate_templates();
$categories = array_values(array_unique(array_column($templates, 'category')));
$databaseWarning = null;
try {
    $activeCodes = db()->query('SELECT template_code FROM templates WHERE is_active = 1')->fetchAll(PDO::FETCH_COLUMN);
    $templates = array_filter($templates, static fn (array $template): bool => in_array($template['code'], $activeCodes, true));
} catch (PDOException $error) {
    error_log('Template gallery database error: ' . $error->getMessage());
    $templates = [];
    $databaseWarning = 'The template gallery needs its MySQL database. Import database/blaze231_certificate_generator.sql in phpMyAdmin and reload this page.';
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
    <p>Browse <?= count($templates) ?> original certificate designs, each with its own composition, decorative treatment, and carefully selected palette.</p>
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
                <div class="template-meta"><span><?= e($template['category']) ?></span><span><?= e(ucfirst($template['orientation'])) ?></span></div>
                <h2><?= e($template['name']) ?></h2>
                <div class="template-actions">
                    <a class="button button-primary button-small" href="<?= e(url('create.php?template=' . $template['id'] . '&mode=quick')) ?>">Quick generate</a>
                    <a class="button button-outline button-small" href="<?= e(url('create.php?template=' . $template['id'] . '&mode=custom')) ?>">Customize</a>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
    <p class="empty-gallery" data-gallery-empty <?= $templates === [] ? '' : 'hidden' ?>>No designs match your search. Try another name or collection.</p>
</section>
<?php render_footer(); ?>
