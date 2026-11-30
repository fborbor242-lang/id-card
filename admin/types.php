<?php
require_once dirname(__DIR__) . '/config/config.php';
require_admin();

$pdo = db();
$errorMessage = null;
$selectedId = filter_var($_GET['id'] ?? $_POST['type_id'] ?? null, FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'save_type') {
            $typeName = trim((string) ($_POST['type_name'] ?? ''));
            $typeCode = strtolower(trim((string) ($_POST['type_code'] ?? '')));
            $schema = json_decode((string) ($_POST['field_schema'] ?? ''), true, 512, JSON_THROW_ON_ERROR);
            $schema = validate_certificate_field_schema($schema);
            $frontTemplateId = filter_var($_POST['default_front_template_id'] ?? null, FILTER_VALIDATE_INT);
            $backTemplateId = filter_var($_POST['default_back_template_id'] ?? null, FILTER_VALIDATE_INT);
            if ($typeName === '' || mb_strlen($typeName) > 120 || !preg_match('/\A[a-z0-9][a-z0-9-]{1,63}\z/', $typeCode)) {
                throw new InvalidArgumentException('Enter a type name (up to 120 characters) and a unique lowercase code.');
            }
            foreach (['front' => $frontTemplateId, 'back' => $backTemplateId] as $side => $templateId) {
                if ($templateId !== false && $templateId !== null && $templateId > 0
                    && certificate_template_by_id($templateId) === null) {
                    throw new InvalidArgumentException('Choose an active template for the ' . $side . ' side.');
                }
            }
            $frontTemplateId = $frontTemplateId !== false && $frontTemplateId > 0 ? $frontTemplateId : null;
            $backTemplateId = $backTemplateId !== false && $backTemplateId > 0 ? $backTemplateId : null;
            if ($selectedId && $selectedId > 0) {
                $statement = $pdo->prepare(
                    'UPDATE certificate_types SET type_code = :code, type_name = :name, field_schema = :schema,
                     default_front_template_id = :front_template, default_back_template_id = :back_template
                     WHERE id = :id'
                );
                $statement->execute([
                    'code' => $typeCode,
                    'name' => $typeName,
                    'schema' => json_encode($schema, JSON_THROW_ON_ERROR),
                    'front_template' => $frontTemplateId,
                    'back_template' => $backTemplateId,
                    'id' => $selectedId,
                ]);
                flash('success', 'Certificate type updated. Existing certificates retain their saved design.');
            } else {
                $statement = $pdo->prepare(
                    'INSERT INTO certificate_types
                     (type_code, type_name, field_schema, default_front_template_id, default_back_template_id)
                     VALUES (:code, :name, :schema, :front_template, :back_template)'
                );
                $statement->execute([
                    'code' => $typeCode,
                    'name' => $typeName,
                    'schema' => json_encode($schema, JSON_THROW_ON_ERROR),
                    'front_template' => $frontTemplateId,
                    'back_template' => $backTemplateId,
                ]);
                $selectedId = (int) $pdo->lastInsertId();
                flash('success', 'Certificate type created.');
            }
            header('Location: ' . url('admin/types.php?id=' . (int) $selectedId));
            exit;
        }

        $typeId = filter_var($_POST['type_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$typeId || $typeId < 1) {
            throw new InvalidArgumentException('Choose a valid certificate type.');
        }
        if ($action === 'toggle_type') {
            $status = filter_var($_POST['is_active'] ?? null, FILTER_VALIDATE_INT);
            if (!in_array($status, [0, 1], true)) {
                throw new InvalidArgumentException('Choose a valid activation setting.');
            }
            $statement = $pdo->prepare('UPDATE certificate_types SET is_active = :status WHERE id = :id');
            $statement->execute(['status' => $status, 'id' => $typeId]);
            flash('success', 'Certificate type availability updated.');
        } elseif ($action === 'delete_type') {
            $statement = $pdo->prepare('SELECT COUNT(*) FROM certificates WHERE certificate_type_id = :id');
            $statement->execute(['id' => $typeId]);
            if ((int) $statement->fetchColumn() > 0) {
                throw new InvalidArgumentException('This type is used by existing certificates. Deactivate it instead to preserve history.');
            }
            $statement = $pdo->prepare('DELETE FROM certificate_types WHERE id = :id');
            $statement->execute(['id' => $typeId]);
            flash('success', 'Certificate type deleted.');
        } else {
            throw new InvalidArgumentException('That certificate type action is not available.');
        }
        header('Location: ' . url('admin/types.php'));
        exit;
    } catch (PDOException $error) {
        error_log('Certificate type administration database error: ' . $error->getMessage());
        $errorMessage = 'The type could not be saved. Check that the code is unique and the selected templates still exist.';
    } catch (InvalidArgumentException | JsonException $error) {
        $errorMessage = $error->getMessage();
    }
}

$types = certificate_type_options(false);
$templates = certificate_template_options(false);
$selectedType = $selectedId ? certificate_type_by_id($selectedId, false) : null;
$schemaValue = $selectedType
    ? json_encode($selectedType['field_schema'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    : "{\n  \"front\": [],\n  \"back\": []\n}";
render_header('Manage certificate types');
?>
<div class="admin-page">
    <div class="admin-top">
        <div><span class="eyebrow">Certificate configuration</span><h1>Certificate types</h1><p>Manage the available certificate categories, fields, and default front/back templates.</p></div>
        <div class="admin-actions"><a class="button button-outline button-small" href="<?= e(url('admin/index.php')) ?>">Dashboard</a><a class="button button-primary button-small" href="<?= e(url('admin/templates.php')) ?>">Manage templates</a></div>
    </div>
    <?php if ($errorMessage !== null): ?><div class="flash flash-error" role="alert"><?= e($errorMessage) ?></div><?php endif; ?>
    <section class="panel type-editor">
        <div class="panel-heading"><h2><?= $selectedType ? 'Edit certificate type' : 'Create a certificate type' ?></h2><?php if ($selectedType): ?><a href="<?= e(url('admin/types.php')) ?>">Create another type</a><?php endif; ?></div>
        <form method="post" action="<?= e(url('admin/types.php' . ($selectedType ? '?id=' . (int) $selectedType['id'] : ''))) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_type">
            <?php if ($selectedType): ?><input type="hidden" name="type_id" value="<?= (int) $selectedType['id'] ?>"><?php endif; ?>
            <div class="form-grid">
                <div class="field"><label for="type_name">Type name</label><input id="type_name" name="type_name" maxlength="120" required value="<?= e($selectedType['type_name'] ?? '') ?>" placeholder="Certificate of Membership"></div>
                <div class="field"><label for="type_code">Unique type code</label><input id="type_code" name="type_code" maxlength="64" pattern="[a-z0-9][a-z0-9-]{1,63}" required value="<?= e($selectedType['type_code'] ?? '') ?>" placeholder="membership-certificate"></div>
                <div class="field"><label for="default_front_template_id">Default front template</label><select id="default_front_template_id" name="default_front_template_id"><option value="">Select a template</option><?php foreach ($templates as $template): ?><option value="<?= (int) $template['id'] ?>" <?= (int) ($selectedType['default_front_template_id'] ?? 0) === (int) $template['id'] ? 'selected' : '' ?>><?= e($template['name']) ?></option><?php endforeach; ?></select></div>
                <div class="field"><label for="default_back_template_id">Default back template</label><select id="default_back_template_id" name="default_back_template_id"><option value="">Use the selected front design</option><?php foreach ($templates as $template): ?><option value="<?= (int) $template['id'] ?>" <?= (int) ($selectedType['default_back_template_id'] ?? 0) === (int) $template['id'] ? 'selected' : '' ?>><?= e($template['name']) ?></option><?php endforeach; ?></select></div>
                <div class="field field-full"><label for="field_schema">Configurable front/back fields (JSON)</label><textarea id="field_schema" name="field_schema" rows="18" spellcheck="false" required><?= e($schemaValue) ?></textarea><span class="field-help">Each side is an array of fields with key, label, type, required, enabled, and max_length. Supported types: text, textarea, date, email, url, phone, image. Set enabled to false to hide an optional section.</span></div>
            </div>
            <button class="button button-primary" type="submit">Save certificate type</button>
        </form>
    </section>

    <h2 class="admin-section-title">Available types</h2>
    <section class="panel table-wrap">
        <table class="admin-table"><thead><tr><th>Type</th><th>Code</th><th>Front fields</th><th>Back fields</th><th>Status</th><th>Actions</th></tr></thead><tbody>
            <?php foreach ($types as $type): ?>
                <tr>
                    <td><?= e($type['type_name']) ?></td><td><?= e($type['type_code']) ?></td>
                    <td><?= count(array_filter($type['field_schema']['front'] ?? [], static fn (array $field): bool => !empty($field['enabled']))) ?></td>
                    <td><?= count(array_filter($type['field_schema']['back'] ?? [], static fn (array $field): bool => !empty($field['enabled']))) ?></td>
                    <td><?= $type['is_active'] ? 'Active' : 'Inactive' ?></td>
                    <td class="table-actions">
                        <a class="button button-outline button-small" href="<?= e(url('admin/types.php?id=' . (int) $type['id'])) ?>">Edit</a>
                        <a class="button button-outline button-small" href="<?= e(url('create.php?type_id=' . (int) $type['id'])) ?>" target="_blank" rel="noopener">Preview</a>
                        <form method="post" action="<?= e(url('admin/types.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_type"><input type="hidden" name="type_id" value="<?= (int) $type['id'] ?>"><input type="hidden" name="is_active" value="<?= $type['is_active'] ? 0 : 1 ?>"><button class="button button-outline button-small" type="submit"><?= $type['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
                        <form method="post" action="<?= e(url('admin/types.php')) ?>" data-confirm-delete><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_type"><input type="hidden" name="type_id" value="<?= (int) $type['id'] ?>"><button class="button button-danger button-small" type="submit">Delete</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody></table>
    </section>
</div>
<?php render_footer(); ?>
