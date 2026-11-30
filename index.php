 <?php
require_once __DIR__ . '/config/config.php';
render_header('Create professional certificates');
$templates = certificate_templates();
$featured = [$templates[1], $templates[15], $templates[21]];
$templateCount = count($templates);
?>
<section class="home-hero">
    <div class="hero-copy">
        <span class="eyebrow">Blaze231 Certificate Generator</span>
        <h1>Create professional certificates <span>in minutes.</span></h1>
        <p>Celebrate every achievement with a beautifully crafted, print-ready certificate. Choose a design, add your details, and make the recognition official.</p>
        <div class="hero-actions">
            <a class="button button-primary" href="<?= e(url('templates.php')) ?>">Start creating <span aria-hidden="true">→</span></a>
            <a class="button button-outline" href="<?= e(url('verify.php')) ?>">Verify a certificate</a>
        </div>
        <div class="hero-proof"><span><?= $templateCount ?> original designs</span><span>Print-ready A4 PDFs</span><span>No account needed</span></div>
    </div>
    <div class="hero-preview">
        <div class="certificate-stage">
            <?= render_certificate($featured[0], [
                'organization_name' => 'NORTHSTAR LEARNING INSTITUTE',
                'certificate_title' => 'Certificate of Excellence',
                'recipient_name' => 'Alexandra Morgan',
                'course_name' => 'Leadership & Innovation',
                'description' => 'In recognition of exceptional dedication, creativity, and outstanding achievement.',
                'issue_date' => date('Y-m-d'),
                'director_name' => 'Dr. Morgan Ellis',
                'certificate_id' => 'B231-7F2A91C4B0',
            ]) ?>
        </div>
        <div class="preview-caption"><strong>Thoughtfully designed to be treasured.</strong><span>01 / <?= $templateCount ?></span></div>
    </div>
</section>

<section class="section-wrap">
    <div class="section-heading">
        <span class="eyebrow">Simple by design</span>
        <h2>Recognition, made beautifully simple.</h2>
        <p>Everything you need to create, personalize, and share a polished certificate—without needing design experience.</p>
    </div>
    <div class="steps-grid">
        <article class="step-card"><span class="step-number">01</span><h3>Choose your design</h3><p>Explore <?= $templateCount ?> handcrafted layouts, from timeless academic styles to contemporary wedding designs.</p></article>
        <article class="step-card"><span class="step-number">02</span><h3>Make it yours</h3><p>Enter the recipient and achievement. Add your logo, signature, and optional personal styling.</p></article>
        <article class="step-card"><span class="step-number">03</span><h3>Print with confidence</h3><p>Preview your certificate, download a high-quality A4 PDF, and verify it anytime by ID.</p></article>
    </div>
</section>

<section class="section-wrap features-section">
    <div class="section-heading">
        <span class="eyebrow">Made for meaningful moments</span>
        <h2>Professional from first preview to final print.</h2>
    </div>
    <div class="features-grid">
        <article class="feature-card"><span class="feature-icon"><?= $templateCount ?></span><h3>Distinctive designs</h3><p>Six thoughtful collections with different layouts, frames, decorative details, and palettes.</p></article>
        <article class="feature-card"><span class="feature-icon">A4</span><h3>Ready to print</h3><p>Portrait and landscape certificates are composed for clean, high-quality A4 PDF output.</p></article>
        <article class="feature-card"><span class="feature-icon">✓</span><h3>Easy to verify</h3><p>Unique certificate IDs and QR codes make it simple to confirm an issued certificate.</p></article>
    </div>
</section>
<?php render_footer(); ?>
