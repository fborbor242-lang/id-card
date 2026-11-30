<?php
require_once __DIR__ . '/config/config.php';

function render_configurable_certificate_fields(string $side, array $fields): void
{
    foreach ($fields as $field) {
        if (!is_array($field) || empty($field['enabled'])) {
            continue;
        }
        $key = (string) ($field['key'] ?? '');
        $label = (string) ($field['label'] ?? '');
        $type = (string) ($field['type'] ?? 'text');
        if ($key === '' || $label === '') {
            continue;
        }
        $required = $side === 'front' && !empty($field['required']);
        $inputName = $type === 'image' ? $side . '_files[' . $key . ']' : $side . '_fields[' . $key . ']';
        $inputId = $side . '_field_' . $key;
        ?>
        <div class="field <?= $type === 'textarea' ? 'field-full' : '' ?>" data-configurable-field>
            <label for="<?= e($inputId) ?>"><?= e($label) ?><?= $required ? ' *' : (!empty($field['required']) && $side === 'back' ? ' <span class="optional">(required for duplex)</span>' : ' <span class="optional">(optional)</span>') ?></label>
            <?php if ($type === 'textarea'): ?>
                <textarea id="<?= e($inputId) ?>" name="<?= e($inputName) ?>" maxlength="<?= (int) ($field['max_length'] ?? 2000) ?>" <?= $required ? 'required' : '' ?> data-extra-preview="<?= e($key) ?>" data-extra-side="<?= e($side) ?>"></textarea>
            <?php elseif ($type === 'image'): ?>
                <input id="<?= e($inputId) ?>" type="file" name="<?= e($inputName) ?>" accept="image/png,image/jpeg" <?= $required ? 'required' : '' ?> data-image-preview="<?= e($key) ?>" data-image-side="<?= e($side) ?>">
                <span class="field-help">PNG or JPEG, up to 2 MB.</span>
            <?php else: ?>
                <input id="<?= e($inputId) ?>" type="<?= e(in_array($type, ['date', 'email', 'url', 'tel'], true) ? $type : ($type === 'phone' ? 'tel' : 'text')) ?>" name="<?= e($inputName) ?>" maxlength="<?= (int) ($field['max_length'] ?? 180) ?>" <?= $required ? 'required' : '' ?> data-extra-preview="<?= e($key) ?>" data-extra-side="<?= e($side) ?>">
            <?php endif; ?>
        </div>
        <?php
    }
}

try {
    $types = certificate_type_options();
    $templates = certificate_template_options();
    $palettes = certificate_palette_options();
} catch (PDOException $error) {
    error_log('Certificate creation setup error: ' . $error->getMessage());
    http_response_code(503);
    render_header('Certificate setup required');
    echo '<div class="verify-wrap"><section class="verify-card"><h1>Certificate setup required</h1><p>Run <code>php bin/migrate-dynamic-certificates.php</code> from the project folder, then reload this page.</p></section></div>';
    render_footer();
    exit;
}

if ($types === [] || $templates === []) {
    http_response_code(503);
    render_header('Certificate setup required');
    echo '<div class="verify-wrap"><section class="verify-card"><h1>No active certificate types or templates</h1><p>An administrator must enable at least one certificate type and template before certificates can be created.</p></section></div>';
    render_footer();
    exit;
}

$typeId = filter_var($_GET['type_id'] ?? null, FILTER_VALIDATE_INT);
$type = $typeId ? certificate_type_by_id($typeId) : null;
if ($type === null) {
    $type = $types[0];
}
$requestedFrontId = filter_var($_GET['front_template_id'] ?? $_GET['template'] ?? null, FILTER_VALIDATE_INT);
$frontTemplate = $requestedFrontId ? certificate_template_by_id($requestedFrontId) : null;
if ($frontTemplate === null) {
    $frontTemplate = certificate_template_by_id((int) ($type['default_front_template_id'] ?? 0));
}
if ($frontTemplate === null) {
    $frontTemplate = $templates[0];
}
$requestedBackId = filter_var($_GET['back_template_id'] ?? null, FILTER_VALIDATE_INT);
$backTemplate = $requestedBackId ? certificate_template_by_id($requestedBackId) : null;
if ($backTemplate === null) {
    $backTemplate = certificate_template_by_id((int) ($type['default_back_template_id'] ?? 0));
}
if ($backTemplate === null) {
    $backTemplate = $frontTemplate;
}
$backTemplate['orientation'] = $frontTemplate['orientation'];
$backTemplate['page_width_mm'] = $frontTemplate['page_width_mm'];
$backTemplate['page_height_mm'] = $frontTemplate['page_height_mm'];

$mode = ($_GET['mode'] ?? 'custom') === 'quick' ? 'quick' : 'custom';
$today = date('Y-m-d');
$typeSchema = validate_certificate_field_schema($type['field_schema']);
$frontDesign = certificate_design_for_template($frontTemplate);
$backDesign = certificate_design_for_template($backTemplate, 'back');
$sampleData = [
    'organization_name' => 'YOUR ORGANIZATION',
    'certificate_title' => $type['type_name'],
    'recipient_name' => 'Recipient Name',
    'course_name' => 'Course or Achievement',
    'description' => 'In recognition of dedication, achievement, and excellence.',
    'issue_date' => $today,
    'director_name' => 'Director / Instructor',
    'certificate_id' => 'B231-XXXXXXXXXX',
    'certificate_type_code' => $type['type_code'],
    'certificate_type_name' => $type['type_name'],
    'front_fields_schema' => $typeSchema['front'],
    'back_fields_schema' => $typeSchema['back'],
];
$sampleFrontData = [];
foreach ($typeSchema['front'] as $field) {
    if (!empty($field['enabled']) && ($field['type'] ?? '') !== 'image') {
        $sampleFrontData[$field['key']] = $field['label'];
    }
}
$sampleBackData = [];
foreach ($typeSchema['back'] as $field) {
    if (!empty($field['enabled']) && ($field['type'] ?? '') !== 'image') {
        $sampleBackData[$field['key']] = $field['label'];
    }
}
$sampleData['front_data'] = $sampleFrontData;
$initialStep = isset($_GET['step']) ? max(1, min(3, (int) $_GET['step'])) : (isset($_GET['template']) ? 2 : 1);
render_header('Create a certificate', 'gallery');
?>
<div class="workspace certificate-creation">
    <div class="workspace-heading">
        <div>
            <span class="eyebrow">Three-step certificate studio</span>
            <h1>Create a certificate</h1>
            <p>Select a type and design, enter information, then preview and generate your certificate.</p>
        </div>
        <nav class="mode-switch" aria-label="Certificate creation mode">
            <a class="<?= $mode === 'quick' ? 'active' : '' ?>" href="<?= e(url('create.php?template=' . $frontTemplate['id'] . '&type_id=' . $type['id'] . '&mode=quick&step=2')) ?>">Quick generate</a>
            <a class="<?= $mode === 'custom' ? 'active' : '' ?>" href="<?= e(url('create.php?template=' . $frontTemplate['id'] . '&type_id=' . $type['id'] . '&mode=custom&step=2')) ?>">Customize design</a>
        </nav>
    </div>

    <section class="creation-step selection-step" data-create-step="1" <?= $initialStep === 1 ? '' : 'hidden' ?>>
        <div class="panel-heading"><h2>Step 1 · Select certificate type and templates</h2><small>Template previews are shown below.</small></div>
        <form method="get" action="<?= e(url('create.php')) ?>" class="type-selection-form">
            <input type="hidden" name="step" value="2">
            <div class="form-grid">
                <div class="field"><label for="selected_type">Certificate type</label><select id="selected_type" name="type_id" required><?php foreach ($types as $option): ?><option value="<?= (int) $option['id'] ?>" data-front-template-id="<?= (int) ($option['default_front_template_id'] ?? 0) ?>" data-back-template-id="<?= (int) ($option['default_back_template_id'] ?? 0) ?>" <?= (int) $option['id'] === (int) $type['id'] ? 'selected' : '' ?>><?= e($option['type_name']) ?></option><?php endforeach; ?></select></div>
                <div class="field"><label for="selected_front_template">Front template</label><select id="selected_front_template" name="front_template_id" required><?php foreach ($templates as $option): ?><option value="<?= (int) $option['id'] ?>" <?= (int) $option['id'] === (int) $frontTemplate['id'] ? 'selected' : '' ?>><?= e($option['name']) ?> · <?= e(ucfirst($option['orientation'])) ?></option><?php endforeach; ?></select></div>
                <div class="field"><label for="selected_back_template">Back template</label><select id="selected_back_template" name="back_template_id"><?php foreach ($templates as $option): ?><option value="<?= (int) $option['id'] ?>" <?= (int) $option['id'] === (int) $backTemplate['id'] ? 'selected' : '' ?>><?= e($option['name']) ?> · <?= e(ucfirst($option['orientation'])) ?></option><?php endforeach; ?></select></div>
                <div class="field"><label for="creation_mode">Creation mode</label><select id="creation_mode" name="mode"><option value="custom" <?= $mode === 'custom' ? 'selected' : '' ?>>Customize colors and layout</option><option value="quick" <?= $mode === 'quick' ? 'selected' : '' ?>>Use saved template design</option></select></div>
            </div>
            <button class="button button-primary" type="submit">Continue to information <span aria-hidden="true">→</span></button>
        </form>
        <div class="selection-previews">
            <div><h3>Front preview · <?= e($frontTemplate['name']) ?></h3><div class="template-preview"><?= render_certificate($frontTemplate, $sampleData, [], ['logo_data' => null]) ?></div></div>
            <div><h3>Back preview · <?= e($backTemplate['name']) ?></h3><div class="template-preview"><?= render_certificate_back($backTemplate, $sampleData, $sampleBackData) ?></div></div>
        </div>
    </section>

    <form action="<?= e(url('generate.php')) ?>" method="post" enctype="multipart/form-data" data-certificate-form data-active-step="<?= $initialStep ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="certificate_type_id" value="<?= (int) $type['id'] ?>">
        <input type="hidden" name="template_id" value="<?= (int) $frontTemplate['id'] ?>">
        <input type="hidden" name="back_template_id" value="<?= (int) $backTemplate['id'] ?>">
        <input type="hidden" name="mode" value="<?= e($mode) ?>">

        <section class="creation-step" data-create-step="2" <?= $initialStep === 2 ? '' : 'hidden' ?>>
            <div class="panel-heading"><h2>Step 2 · Enter information and customize both sides</h2><small><?= e($type['type_name']) ?></small></div>
            <div class="create-grid">
                <section class="form-panel">
                    <fieldset class="side-information">
                        <legend>Front-side information</legend>
                        <div class="form-grid">
                            <div class="field field-full"><label for="recipient_name">Recipient's full name *</label><input id="recipient_name" name="recipient_name" maxlength="180" required placeholder="e.g. Alex Morgan" value="<?= $type['type_code'] === 'wedding-certificate' ? 'Bride & Groom' : '' ?>" data-preview-fallback="Recipient Name"></div>
                            <div class="field"><label for="certificate_title">Certificate title *</label><input id="certificate_title" name="certificate_title" maxlength="180" required value="<?= e($type['type_name']) ?>" data-preview-fallback="<?= e($type['type_name']) ?>"></div>
                            <div class="field"><label for="course_name">Course or achievement *</label><input id="course_name" name="course_name" maxlength="180" required placeholder="e.g. Leadership & Innovation" value="<?= $type['type_code'] === 'wedding-certificate' ? 'Marriage' : '' ?>" data-preview-fallback="Course or Achievement"></div>
                            <div class="field field-full"><label for="organization_name">Organization or institution *</label><input id="organization_name" name="organization_name" maxlength="180" required placeholder="Your organization" data-preview-fallback="Your Organization"></div>
                            <div class="field field-full"><label for="description">Certificate description <span class="optional">(optional)</span></label><textarea id="description" name="description" maxlength="1000" placeholder="A short message recognizing this achievement" data-preview-fallback="In recognition of dedication, achievement, and excellence."></textarea></div>
                            <div class="field"><label for="issue_date">Date of issue *</label><input id="issue_date" name="issue_date" type="date" required value="<?= e($today) ?>" data-local-today="true"></div>
                            <div class="field"><label for="director_name">Director's or instructor's name *</label><input id="director_name" name="director_name" maxlength="180" required placeholder="Authorized signatory" data-preview-fallback="Director / Instructor"></div>
                            <div class="field field-full"><label for="certificate_id">Certificate ID <span class="optional">(optional; generated if blank)</span></label><input id="certificate_id" name="certificate_id" maxlength="24" pattern="[A-Za-z0-9-]{4,24}" placeholder="Generated automatically" data-preview-fallback="B231-XXXXXXXXXX"></div>
                            <div class="field"><label for="logo">Organization logo <span class="optional">(optional)</span></label><input id="logo" name="logo" type="file" accept="image/png,image/jpeg"><span class="field-help">PNG or JPEG, up to 2 MB.</span></div>
                            <div class="field"><label for="signature">Signature image <span class="optional">(optional)</span></label><input id="signature" name="signature" type="file" accept="image/png,image/jpeg"><span class="field-help">PNG or JPEG, up to 2 MB.</span></div>
                        </div>
                        <?php if ($typeSchema['front'] !== []): ?>
                            <h3 class="side-subheading">Additional front fields</h3>
                            <div class="form-grid"><?php render_configurable_certificate_fields('front', $typeSchema['front']); ?></div>
                        <?php endif; ?>
                    </fieldset>

                    <fieldset class="side-information">
                        <legend>Back-side information</legend>
                        <?php if ($typeSchema['back'] !== []): ?>
                            <div class="form-grid"><?php render_configurable_certificate_fields('back', $typeSchema['back']); ?></div>
                        <?php else: ?>
                            <p class="helper-copy">No additional back-side fields are enabled for this type. Administrators can configure them.</p>
                        <?php endif; ?>
                    </fieldset>

                    <section class="customization-panel" aria-label="Design and color customization">
                        <div class="panel-heading"><h2>Design and color customization</h2><button class="button button-outline button-small" type="button" data-reset-design>Reset design</button></div>
                        <div class="palette-tools">
                            <label for="saved-palette">Reusable color palette</label>
                            <select id="saved-palette" data-palette-picker><option value="">Choose a saved palette</option><?php foreach ($palettes as $palette): ?><option value="<?= (int) $palette['id'] ?>" data-palette="<?= e(json_encode($palette['data'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>"><?= e($palette['name']) ?></option><?php endforeach; ?></select>
                            <button class="button button-outline button-small" type="button" data-apply-palette>Apply palette</button>
                            <button class="button button-outline button-small" type="button" data-save-local-palette>Save in this browser</button>
                            <button class="button button-outline button-small" type="button" data-apply-local-palette>Use browser palette</button>
                        </div>
                        <datalist id="certificate-recent-colors"></datalist>
                        <details open class="design-side-editor"><summary>Front design</summary><?php render_certificate_color_controls('front', $frontDesign); ?></details>
                        <details class="design-side-editor"><summary>Back design</summary><?php render_certificate_color_controls('back', $backDesign); ?></details>
                        <p class="helper-copy">Enter HEX, RGB, or HSL values, adjust opacity, or use a gradient. Front and back designs are saved with this certificate.</p>
                    </section>
                    <div class="step-actions"><a class="button button-outline" href="<?= e(url('create.php?step=1&type_id=' . $type['id'] . '&template=' . $frontTemplate['id'] . '&back_template_id=' . $backTemplate['id'])) ?>">Back to type and templates</a><button class="button button-primary" type="button" data-step-next="3">Preview certificate <span aria-hidden="true">→</span></button></div>
                </section>
                <aside class="preview-panel">
                    <div class="preview-head"><h2>Live front preview</h2><span><?= e(number_format($frontTemplate['page_width_mm'], 0)) ?> × <?= e(number_format($frontTemplate['page_height_mm'], 0)) ?> mm</span></div>
                    <div class="preview-canvas"><div class="certificate-stage<?= $frontTemplate['orientation'] === 'portrait' ? ' portrait-stage' : '' ?>"><?= render_certificate($frontTemplate, $sampleData) ?></div></div>
                    <div class="preview-note">The preview updates as information and design settings change.</div>
                </aside>
            </div>
        </section>

        <section class="creation-step" data-create-step="3" <?= $initialStep === 3 ? '' : 'hidden' ?>>
            <div class="panel-heading"><h2>Step 3 · Preview and generate</h2><small><?= e($type['type_name']) ?></small></div>
            <div class="final-preview-grid">
                <article class="final-preview-card"><h3>Front side · <?= e($frontTemplate['name']) ?></h3><div class="certificate-stage<?= $frontTemplate['orientation'] === 'portrait' ? ' portrait-stage' : '' ?>"><?= render_certificate($frontTemplate, $sampleData) ?></div></article>
                <article class="final-preview-card"><h3>Back side · <?= e($backTemplate['name']) ?></h3><div class="certificate-stage<?= $frontTemplate['orientation'] === 'portrait' ? ' portrait-stage' : '' ?>"><?= render_certificate_back($backTemplate, $sampleData, $sampleBackData) ?></div></article>
            </div>
            <div class="step-actions">
                <button class="button button-outline" type="button" data-step-next="2">Back to information and design</button>
                <button class="button button-primary" type="submit" name="generation_mode" value="front_only">Generate Front Only</button>
                <button class="button button-primary" type="submit" name="generation_mode" value="front_and_back">Generate Front and Back</button>
            </div>
            <p class="helper-copy">For duplex printing, choose long-edge or short-edge binding to match the selected orientation. Manual double-sided printing is also supported.</p>
        </section>
    </form>
</div>
<?php render_footer(); ?>
