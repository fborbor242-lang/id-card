<?php
require_once __DIR__ . '/config/config.php';
$templateId = filter_input(INPUT_GET, 'template', FILTER_VALIDATE_INT);
$template = $templateId ? template_by_id($templateId) : null;
if ($template === null) {
    http_response_code(404);
    render_header('Template not found');
    echo '<div class="verify-wrap"><div class="verify-card"><h1>Template not found</h1><p>Choose one of the available certificate designs to get started.</p><a class="button button-primary" href="' . e(url('templates.php')) . '">Browse templates</a></div></div>';
    render_footer();
    exit;
}

$mode = ($_GET['mode'] ?? 'quick') === 'custom' ? 'custom' : 'quick';
$custom = $template['colors'] + [
    'font' => $template['font'],
    'font_size' => 15,
    'logo_size' => 92,
    'logo_position' => 'center',
    'signature_position' => 'center',
];
$today = date('Y-m-d');
$preview = [
    'organization_name' => 'Your Organization',
    'certificate_title' => 'Certificate of Achievement',
    'recipient_name' => 'Recipient Name',
    'course_name' => 'Course or Achievement',
    'description' => 'In recognition of dedication, achievement, and excellence.',
    'issue_date' => $today,
    'director_name' => 'Director / Instructor',
    'certificate_id' => 'B231-XXXXXXXXXX',
];
render_header($template['name'], 'gallery');
?>
<div class="workspace">
    <div class="workspace-heading">
        <div>
            <span class="eyebrow"><?= e($template['category']) ?> · <?= e(ucfirst($template['orientation'])) ?></span>
            <h1><?= e($template['name']) ?></h1>
            <p>Add the certificate details below. Your preview updates as you work.</p>
        </div>
        <nav class="mode-switch" aria-label="Certificate creation mode">
            <a class="<?= $mode === 'quick' ? 'active' : '' ?>" href="<?= e(url('create.php?template=' . $template['id'] . '&mode=quick')) ?>">Quick generate</a>
            <a class="<?= $mode === 'custom' ? 'active' : '' ?>" href="<?= e(url('create.php?template=' . $template['id'] . '&mode=custom')) ?>">Customize design</a>
        </nav>
    </div>
    <div class="create-grid">
        <section class="form-panel">
            <div class="panel-heading"><h2>Certificate information</h2><small>Required fields are marked *</small></div>
            <form action="<?= e(url('generate.php')) ?>" method="post" enctype="multipart/form-data" data-certificate-form>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="template_id" value="<?= (int) $template['id'] ?>">
                <input type="hidden" name="mode" value="<?= e($mode) ?>">
                <div class="form-grid">
                    <div class="field field-full"><label for="recipient_name">Recipient's full name *</label><input id="recipient_name" name="recipient_name" maxlength="180" required placeholder="e.g. Alex Morgan" data-preview-fallback="Recipient Name"></div>
                    <div class="field"><label for="certificate_title">Certificate title *</label><input id="certificate_title" name="certificate_title" maxlength="180" required value="Certificate of Achievement" data-preview-fallback="Certificate of Achievement"></div>
                    <div class="field"><label for="course_name">Course or achievement *</label><input id="course_name" name="course_name" maxlength="180" required placeholder="e.g. Leadership & Innovation" data-preview-fallback="Course or Achievement"></div>
                    <div class="field field-full"><label for="organization_name">Organization or institution *</label><input id="organization_name" name="organization_name" maxlength="180" required placeholder="Your organization" data-preview-fallback="Your Organization"></div>
                    <div class="field field-full"><label for="description">Certificate description <span class="optional">(optional)</span></label><textarea id="description" name="description" maxlength="1000" placeholder="A short message recognizing this achievement" data-preview-fallback="In recognition of dedication, achievement, and excellence."></textarea></div>
                    <div class="field"><label for="issue_date">Date of issue *</label><input id="issue_date" name="issue_date" type="date" required value="<?= e($today) ?>" data-local-today="true"></div>
                    <div class="field"><label for="director_name">Director's or instructor's name *</label><input id="director_name" name="director_name" maxlength="180" required placeholder="Authorized signatory" data-preview-fallback="Director / Instructor"></div>
                    <div class="field field-full"><label for="certificate_id">Certificate ID <span class="optional">(optional; generated if blank)</span></label><input id="certificate_id" name="certificate_id" maxlength="24" pattern="[A-Za-z0-9\x2d]{4,24}" placeholder="Generated automatically" data-preview-fallback="B231-XXXXXXXXXX"></div>
                    <div class="field"><label for="logo">Organization logo <span class="optional">(optional)</span></label><input id="logo" name="logo" type="file" accept="image/png,image/jpeg"><span class="field-help">PNG or JPEG, up to 2 MB. Transparent PNG supported.</span></div>
                    <div class="field"><label for="signature">Signature image <span class="optional">(optional)</span></label><input id="signature" name="signature" type="file" accept="image/png,image/jpeg"><span class="field-help">PNG or JPEG, up to 2 MB.</span></div>
                </div>

                <?php if ($mode === 'custom'): ?>
                    <section class="customization-panel" aria-label="Design customization">
                        <div class="panel-heading"><h2>Personalize your design</h2><button class="button button-outline button-small" type="button" data-reset-design>Reset design</button></div>
                        <div class="color-grid">
                            <?php foreach ([
                                'background' => 'Background',
                                'border' => 'Border',
                                'heading' => 'Headings',
                                'name' => 'Recipient name',
                                'text' => 'Body text',
                                'accent' => 'Accent',
                            ] as $key => $label): ?>
                                <div class="field field-color"><label for="custom_<?= e($key) ?>"><?= e($label) ?> color</label><input id="custom_<?= e($key) ?>" name="custom_<?= e($key) ?>" type="color" value="<?= e($custom[$key]) ?>" data-design-default="<?= e($custom[$key]) ?>"></div>
                            <?php endforeach; ?>
                            <div class="field"><label for="custom_font">Font family</label><select id="custom_font" name="custom_font" data-design-default="<?= e($template['font']) ?>"><?php foreach (['Georgia','Arial','Times New Roman','Trebuchet MS','Palatino Linotype'] as $font): ?><option value="<?= e($font) ?>" <?= $font === $template['font'] ? 'selected' : '' ?>><?= e($font) ?></option><?php endforeach; ?></select></div>
                            <div class="field"><label for="custom_font_size">Body text size</label><select id="custom_font_size" name="custom_font_size" data-design-default="15"><?php foreach ([12,13,14,15,16,17,18,19,20,21,22] as $size): ?><option value="<?= $size ?>" <?= $size === 15 ? 'selected' : '' ?>><?= $size ?> px</option><?php endforeach; ?></select></div>
                            <div class="field"><label for="custom_logo_size">Logo size</label><select id="custom_logo_size" name="custom_logo_size" data-design-default="92"><?php foreach ([48,64,80,92,110,130,150] as $size): ?><option value="<?= $size ?>" <?= $size === 92 ? 'selected' : '' ?>><?= $size ?> px</option><?php endforeach; ?></select></div>
                            <div class="field"><label for="custom_logo_position">Logo alignment</label><select id="custom_logo_position" name="custom_logo_position" data-design-default="center"><option value="center">Center</option><option value="left">Left</option><option value="right">Right</option></select></div>
                            <div class="field"><label for="custom_signature_position">Signature alignment</label><select id="custom_signature_position" name="custom_signature_position" data-design-default="center"><option value="center">Center</option><option value="left">Left</option><option value="right">Right</option></select></div>
                        </div>
                        <p class="helper-copy">Customization is optional. Your selected template's original colors and style are used unless you change them.</p>
                    </section>
                <?php endif; ?>
                <button class="button button-primary form-submit" type="submit">Generate and download PDF <span aria-hidden="true">→</span></button>
                <p class="helper-copy">By generating a certificate, you agree that the information will be stored for verification.</p>
            </form>
        </section>
        <aside class="preview-panel">
            <div class="preview-head"><h2>Live certificate preview</h2><span>A4 · <?= e(strtoupper($template['orientation'])) ?></span></div>
            <div class="preview-canvas">
                <div class="certificate-stage <?= $template['orientation'] === 'portrait' ? 'portrait-stage' : '' ?>">
                    <?= render_certificate($template, $preview) ?>
                </div>
            </div>
            <div class="preview-note">The final PDF includes a unique certificate ID for verification.</div>
        </aside>
    </div>
</div>
<?php render_footer(); ?>
