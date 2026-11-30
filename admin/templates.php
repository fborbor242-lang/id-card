<?php
require_once dirname(__DIR__) . '/config/config.php';
require_admin();

$pdo = db();
$errorMessage = null;
$selectedId = filter_var($_GET['id'] ?? $_POST['template_id'] ?? null, FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'save_palette') {
            $paletteName = trim((string) ($_POST['palette_name'] ?? ''));
            $palette = json_decode((string) ($_POST['palette_json'] ?? ''), true, 512, JSON_THROW_ON_ERROR);
            if ($paletteName === '' || mb_strlen($paletteName) > 100 || !is_array($palette)) {
                throw new InvalidArgumentException('Enter a palette name and valid front/back colors.');
            }
            foreach (['front', 'back'] as $side) {
                if (!is_array($palette[$side]['colors'] ?? null)) {
                    throw new InvalidArgumentException('A saved palette must include front and back color sets.');
                }
                foreach ($palette[$side]['colors'] as $color) {
                    if (!is_string($color) || !certificate_valid_css_color($color)) {
                        throw new InvalidArgumentException('The palette contains an invalid color.');
                    }
                }
            }
            $statement = $pdo->prepare(
                'INSERT INTO certificate_palettes (palette_name, palette_data, created_by)
                 VALUES (:name, :data, :user_id)
                 ON DUPLICATE KEY UPDATE palette_data = VALUES(palette_data), created_by = VALUES(created_by)'
            );
            $statement->execute([
                'name' => $paletteName,
                'data' => json_encode($palette, JSON_THROW_ON_ERROR),
                'user_id' => (int) $_SESSION['admin_id'],
            ]);
            flash('success', 'Color palette saved and can be reused across certificate designs.');
            header('Location: ' . url('admin/templates.php' . ($selectedId ? '?id=' . (int) $selectedId : '')));
            exit;
        }

        $templateId = filter_var($_POST['template_id'] ?? null, FILTER_VALIDATE_INT);
        $template = $templateId ? certificate_template_by_id($templateId, false) : null;
        if ($template === null) {
            throw new InvalidArgumentException('Choose a valid certificate template.');
        }
        if ($action === 'save_template') {
            $name = trim((string) ($_POST['template_name'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? ''));
            $orientation = (string) ($_POST['orientation'] ?? '');
            $width = filter_var($_POST['page_width_mm'] ?? null, FILTER_VALIDATE_FLOAT);
            $height = filter_var($_POST['page_height_mm'] ?? null, FILTER_VALIDATE_FLOAT);
            $isActive = filter_var($_POST['is_active'] ?? null, FILTER_VALIDATE_INT);
            if ($name === '' || mb_strlen($name) > 120 || $category === '' || mb_strlen($category) > 80
                || !in_array($orientation, ['portrait', 'landscape'], true)
                || $width === false || $height === false || $width < 50 || $width > 1000 || $height < 50 || $height > 1000
                || ($orientation === 'landscape' && $width < $height)
                || ($orientation === 'portrait' && $height < $width)
                || !in_array($isActive, [0, 1], true)) {
                throw new InvalidArgumentException('Enter valid template metadata and page dimensions matching the selected orientation.');
            }
            $frontDesign = validate_certificate_design_input($_POST['front_design'] ?? [], $template);
            $backDesign = validate_certificate_design_input($_POST['back_design'] ?? [], $template, 'back');
            snapshot_certificates_before_template_change($templateId);
            $statement = $pdo->prepare(
                'UPDATE templates SET template_name = :name, category = :category, orientation = :orientation,
                 page_width_mm = :width, page_height_mm = :height, is_active = :active,
                 front_design = :front_design, back_design = :back_design
                 WHERE id = :id'
            );
            $statement->execute([
                'name' => $name,
                'category' => $category,
                'orientation' => $orientation,
                'width' => $width,
                'height' => $height,
                'active' => $isActive,
                'front_design' => json_encode($frontDesign, JSON_THROW_ON_ERROR),
                'back_design' => json_encode($backDesign, JSON_THROW_ON_ERROR),
                'id' => $templateId,
            ]);
            flash('success', 'Template and independent front/back designs saved.');
            header('Location: ' . url('admin/templates.php?id=' . $templateId));
            exit;
        }

        if ($action === 'duplicate_template') {
            $newCode = 'custom-' . bin2hex(random_bytes(8));
            $newName = trim((string) ($_POST['duplicate_name'] ?? ''));
            if ($newName === '') {
                $newName = $template['name'] . ' Copy';
            }
            if (mb_strlen($newName) > 120) {
                throw new InvalidArgumentException('The duplicate template name must be 120 characters or fewer.');
            }
            $statement = $pdo->prepare(
                'INSERT INTO templates
                    (template_code, template_name, category, orientation, template_file, thumbnail, is_active,
                     front_design, back_design, is_custom, duplicate_of, page_width_mm, page_height_mm)
                 VALUES (:code, :name, :category, :orientation, :file, :thumbnail, 1,
                         :front_design, :back_design, 1, :duplicate_of, :width, :height)'
            );
            $statement->execute([
                'code' => $newCode,
                'name' => $newName,
                'category' => $template['category'],
                'orientation' => $template['orientation'],
                'file' => $newCode,
                'thumbnail' => '',
                'front_design' => json_encode(certificate_design_for_template($template), JSON_THROW_ON_ERROR),
                'back_design' => json_encode(certificate_design_for_template($template, 'back'), JSON_THROW_ON_ERROR),
                'duplicate_of' => $templateId,
                'width' => $template['page_width_mm'],
                'height' => $template['page_height_mm'],
            ]);
            $newId = (int) $pdo->lastInsertId();
            flash('success', 'Template duplicated. The new copy can be edited without changing its source.');
            header('Location: ' . url('admin/templates.php?id=' . $newId));
            exit;
        }

        if ($action === 'delete_template') {
            $statement = $pdo->prepare(
                'SELECT (SELECT COUNT(*) FROM certificates WHERE template_id = :front_id OR back_template_id = :back_id)
                      + (SELECT COUNT(*) FROM certificate_types WHERE default_front_template_id = :type_front_id OR default_back_template_id = :type_back_id)'
            );
            $statement->execute([
                'front_id' => $templateId,
                'back_id' => $templateId,
                'type_front_id' => $templateId,
                'type_back_id' => $templateId,
            ]);
            if ((int) $statement->fetchColumn() > 0) {
                throw new InvalidArgumentException('This template is used by a certificate or certificate type. Deactivate it instead to preserve history.');
            }
            $statement = $pdo->prepare('DELETE FROM templates WHERE id = :id AND is_custom = 1');
            $statement->execute(['id' => $templateId]);
            if ($statement->rowCount() !== 1) {
                throw new InvalidArgumentException('Built-in templates cannot be deleted. They can be deactivated instead.');
            }
            flash('success', 'Custom template deleted.');
            header('Location: ' . url('admin/templates.php'));
            exit;
        }

        if ($action === 'toggle_template') {
            $active = filter_var($_POST['is_active'] ?? null, FILTER_VALIDATE_INT);
            if (!in_array($active, [0, 1], true)) {
                throw new InvalidArgumentException('Choose a valid template availability setting.');
            }
            $statement = $pdo->prepare('UPDATE templates SET is_active = :active WHERE id = :id');
            $statement->execute(['active' => $active, 'id' => $templateId]);
            flash('success', 'Template availability updated.');
            header('Location: ' . url('admin/templates.php?id=' . $templateId));
            exit;
        }
        throw new InvalidArgumentException('That template action is not available.');
    } catch (PDOException $error) {
        error_log('Certificate template administration database error: ' . $error->getMessage());
        $errorMessage = 'The template could not be saved. Confirm its name is valid and the database migration has been run.';
    } catch (InvalidArgumentException | RuntimeException | JsonException $error) {
        $errorMessage = $error->getMessage();
    }
}

$templates = certificate_template_options(false);
$template = $selectedId ? certificate_template_by_id($selectedId, false) : ($templates[0] ?? null);
$frontDesign = $template ? certificate_design_for_template($template) : [];
$backDesign = $template ? certificate_design_for_template($template, 'back') : [];
$palettes = certificate_palette_options();
$previewData = [
    'organization_name' => 'YOUR ORGANIZATION',
    'certificate_title' => 'Certificate of Achievement',
    'recipient_name' => 'Recipient Name',
    'course_name' => 'Course or Achievement',
    'description' => 'A sample certificate preview.',
    'issue_date' => date('Y-m-d'),
    'director_name' => 'Director / Instructor',
    'certificate_id' => 'B231-XXXXXXXXXX',
];
render_header('Manage certificate templates');
?>
<div class="admin-page">
    <div class="admin-top">
        <div><span class="eyebrow">Certificate configuration</span><h1>Templates and designs</h1><p>Edit reusable designs, create independent front/back styles, and save palettes.</p></div>
        <div class="admin-actions"><a class="button button-outline button-small" href="<?= e(url('admin/index.php')) ?>">Dashboard</a><a class="button button-outline button-small" href="<?= e(url('admin/types.php')) ?>">Manage types</a></div>
    </div>
    <?php if ($errorMessage !== null): ?><div class="flash flash-error" role="alert"><?= e($errorMessage) ?></div><?php endif; ?>
    <?php if ($template === null): ?>
        <section class="panel"><p>No templates are available. Import the original template catalog first.</p></section>
    <?php else: ?>
        <div class="template-admin-grid">
            <section class="panel template-admin-editor">
                <div class="panel-heading"><h2>Edit <?= e($template['name']) ?></h2><span><?= e(ucfirst($template['orientation'])) ?></span></div>
                <form method="post" action="<?= e(url('admin/templates.php?id=' . (int) $template['id'])) ?>" data-certificate-form data-active-step="2">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="save_template" data-template-action>
                    <input type="hidden" name="template_id" value="<?= (int) $template['id'] ?>">
                    <input type="hidden" name="palette_json" value="" data-palette-json>
                    <div class="form-grid">
                        <div class="field"><label for="template_name">Template name</label><input id="template_name" name="template_name" maxlength="120" required value="<?= e($template['name']) ?>"></div>
                        <div class="field"><label for="template_category">Collection</label><input id="template_category" name="category" maxlength="80" required value="<?= e($template['category']) ?>"></div>
                        <div class="field"><label for="template_orientation">Orientation</label><select id="template_orientation" name="orientation"><option value="landscape" <?= $template['orientation'] === 'landscape' ? 'selected' : '' ?>>Landscape</option><option value="portrait" <?= $template['orientation'] === 'portrait' ? 'selected' : '' ?>>Portrait</option></select></div>
                        <div class="field"><label for="template_active">Availability</label><select id="template_active" name="is_active"><option value="1" <?= $template['is_active'] ? 'selected' : '' ?>>Active</option><option value="0" <?= !$template['is_active'] ? 'selected' : '' ?>>Inactive</option></select></div>
                        <div class="field"><label for="page_width_mm">Page width (mm)</label><input id="page_width_mm" type="number" name="page_width_mm" min="50" max="1000" step="0.1" value="<?= e((string) $template['page_width_mm']) ?>" required></div>
                        <div class="field"><label for="page_height_mm">Page height (mm)</label><input id="page_height_mm" type="number" name="page_height_mm" min="50" max="1000" step="0.1" value="<?= e((string) $template['page_height_mm']) ?>" required></div>
                    </div>
                    <div class="palette-tools admin-palette-tools">
                        <label for="admin_saved_palette">Saved palette</label>
                        <select id="admin_saved_palette" data-palette-picker><option value="">Choose palette</option><?php foreach ($palettes as $palette): ?><option value="<?= (int) $palette['id'] ?>" data-palette="<?= e(json_encode($palette['data'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>"><?= e($palette['name']) ?></option><?php endforeach; ?></select>
                        <button class="button button-outline button-small" type="button" data-apply-palette>Apply palette</button>
                        <input type="text" name="palette_name" maxlength="100" placeholder="New palette name" data-palette-name>
                        <button class="button button-outline button-small" type="button" data-save-palette-server>Save palette</button>
                    </div>
                    <datalist id="certificate-recent-colors"></datalist>
                    <details open class="design-side-editor"><summary>Front-side design</summary><?php render_certificate_color_controls('front', $frontDesign); ?></details>
                    <details class="design-side-editor"><summary>Back-side design</summary><?php render_certificate_color_controls('back', $backDesign); ?></details>
                    <div class="step-actions"><button class="button button-outline" type="button" data-reset-design>Reset design</button><button class="button button-primary" type="submit">Save template design</button></div>
                </form>
                <div class="template-admin-actions">
                    <form method="post" action="<?= e(url('admin/templates.php?id=' . (int) $template['id'])) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="duplicate_template"><input type="hidden" name="template_id" value="<?= (int) $template['id'] ?>"><input type="text" name="duplicate_name" maxlength="120" placeholder="Optional copy name"><button class="button button-outline button-small" type="submit">Duplicate template</button></form>
                    <form method="post" action="<?= e(url('admin/templates.php?id=' . (int) $template['id'])) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_template"><input type="hidden" name="template_id" value="<?= (int) $template['id'] ?>"><input type="hidden" name="is_active" value="<?= $template['is_active'] ? 0 : 1 ?>"><button class="button button-outline button-small" type="submit"><?= $template['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
                    <?php if ($template['is_custom']): ?><form method="post" action="<?= e(url('admin/templates.php?id=' . (int) $template['id'])) ?>" data-confirm-delete><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_template"><input type="hidden" name="template_id" value="<?= (int) $template['id'] ?>"><button class="button button-danger button-small" type="submit">Delete template</button></form><?php endif; ?>
                </div>
            </section>
            <aside class="template-live-preview">
                <article class="panel"><h2>Front preview</h2><div class="certificate-stage<?= $template['orientation'] === 'portrait' ? ' portrait-stage' : '' ?>"><?= render_certificate($template, $previewData) ?></div></article>
                <article class="panel"><h2>Back preview</h2><div class="certificate-stage<?= $template['orientation'] === 'portrait' ? ' portrait-stage' : '' ?>"><?= render_certificate_back($template, $previewData, []) ?></div></article>
            </aside>
        </div>
    <?php endif; ?>
    <h2 class="admin-section-title">Saved templates</h2>
    <section class="panel table-wrap"><table class="admin-table"><thead><tr><th>Template</th><th>Collection</th><th>Orientation</th><th>Dimensions</th><th>Status</th><th></th></tr></thead><tbody>
        <?php foreach ($templates as $option): ?><tr><td><?= e($option['name']) ?><?= $option['is_custom'] ? ' <span class="status-pill">Custom</span>' : '' ?></td><td><?= e($option['category']) ?></td><td><?= e(ucfirst($option['orientation'])) ?></td><td><?= e(number_format($option['page_width_mm'], 1)) ?> × <?= e(number_format($option['page_height_mm'], 1)) ?> mm</td><td><?= $option['is_active'] ? 'Active' : 'Inactive' ?></td><td><a class="button button-outline button-small" href="<?= e(url('admin/templates.php?id=' . (int) $option['id'])) ?>">Edit / Preview</a></td></tr><?php endforeach; ?>
    </tbody></table></section>
</div>
<?php render_footer(); ?>
