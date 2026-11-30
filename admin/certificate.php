<?php
require_once dirname(__DIR__) . '/config/config.php';
require_admin();
$recordId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$recordId || $recordId < 1) {
    http_response_code(400);
    exit('A valid certificate record is required.');
}

try {
    $statement = db()->prepare(
        'SELECT c.*, t.template_name, t.category, t.orientation, bt.template_name AS back_template_name,
                ct.type_name AS current_type_name
         FROM certificates c INNER JOIN templates t ON t.id = c.template_id
         LEFT JOIN templates bt ON bt.id = c.back_template_id
         LEFT JOIN certificate_types ct ON ct.id = c.certificate_type_id
         WHERE c.id = :id LIMIT 1'
    );
    $statement->execute(['id' => $recordId]);
    $certificate = $statement->fetch();
} catch (PDOException $error) {
    error_log('Administrator certificate details database error: ' . $error->getMessage());
    http_response_code(500);
    exit('Certificate details are temporarily unavailable.');
}

if (!$certificate) {
    http_response_code(404);
    exit('Certificate record not found.');
}

render_header('Certificate details');
$logo = safe_upload_data_uri($certificate['logo_path']);
$signature = safe_upload_data_uri($certificate['signature_path']);
$snapshot = decode_design_json($certificate['design_snapshot'] ?? null, 'certificate design snapshot');
$typeName = (string) ($snapshot['type']['name'] ?? $certificate['current_type_name'] ?? 'Legacy certificate');
$frontFields = is_array($snapshot['field_schema']['front'] ?? null) ? $snapshot['field_schema']['front'] : [];
$backFields = is_array($snapshot['field_schema']['back'] ?? null) ? $snapshot['field_schema']['back'] : [];
$frontData = is_array($snapshot['front_data'] ?? null) ? $snapshot['front_data'] : [];
$backData = is_array($snapshot['back_data'] ?? null) ? $snapshot['back_data'] : [];
?>
<div class="admin-page">
    <div class="admin-top">
        <div><span class="eyebrow">Certificate record</span><h1><?= e($certificate['certificate_id']) ?></h1></div>
        <a class="button button-outline button-small" href="<?= e(url('admin/index.php')) ?>">Back to dashboard</a>
    </div>
    <section class="panel detail-panel">
        <div class="detail-heading">
            <div><span class="status-pill <?= $certificate['verification_status'] === 'revoked' ? 'revoked' : '' ?>"><?= e(ucfirst($certificate['verification_status'])) ?></span><h2><?= e($certificate['certificate_title']) ?></h2></div>
            <a class="button button-outline button-small" href="<?= e(url('verify.php?id=' . rawurlencode($certificate['certificate_id']))) ?>" target="_blank" rel="noopener">Public verification page</a>
        </div>
        <dl class="certificate-details">
            <dt>Recipient</dt><dd><?= e($certificate['recipient_name']) ?></dd>
            <dt>Certificate type</dt><dd><?= e($typeName) ?></dd>
            <dt>Course or achievement</dt><dd><?= e($certificate['course_name']) ?></dd>
            <dt>Organization</dt><dd><?= e($certificate['organization_name']) ?></dd>
            <dt>Description</dt><dd><?= !empty($certificate['description']) ? nl2br(e($certificate['description'])) : 'Not provided' ?></dd>
            <dt>Date of issue</dt><dd><?= e(date('F j, Y', strtotime($certificate['issue_date']))) ?></dd>
            <dt>Director / instructor</dt><dd><?= e($certificate['director_name']) ?></dd>
            <dt>Front template</dt><dd><?= e($snapshot['front_template']['name'] ?? $certificate['template_name']) ?> · <?= e($certificate['category']) ?> · <?= e(ucfirst($snapshot['front_template']['orientation'] ?? $certificate['orientation'])) ?></dd>
            <dt>Back template</dt><dd><?= e($snapshot['back_template']['name'] ?? $certificate['back_template_name'] ?? $certificate['template_name']) ?></dd>
            <dt>Generation mode</dt><dd><?= $certificate['generation_mode'] === 'front_and_back' ? 'Front and back (two pages)' : 'Front only' ?></dd>
            <dt>Created</dt><dd><?= e($certificate['created_at']) ?></dd>
            <dt>Certificate ID</dt><dd><?= e($certificate['certificate_id']) ?></dd>
        </dl>
        <?php if ($frontFields !== []): ?>
            <h3>Additional front-side information</h3>
            <dl class="certificate-details"><?php foreach ($frontFields as $field): if (!is_array($field) || empty($field['enabled']) || ($field['type'] ?? '') === 'image' || empty($frontData[$field['key']] ?? '')) continue; ?><dt><?= e($field['label'] ?? '') ?></dt><dd><?= nl2br(e($frontData[$field['key']])) ?></dd><?php endforeach; ?></dl>
        <?php endif; ?>
        <?php if ($backFields !== []): ?>
            <h3>Additional back-side information</h3>
            <dl class="certificate-details"><?php foreach ($backFields as $field): if (!is_array($field) || empty($field['enabled']) || ($field['type'] ?? '') === 'image' || empty($backData[$field['key']] ?? '')) continue; ?><dt><?= e($field['label'] ?? '') ?></dt><dd><?= nl2br(e($backData[$field['key']])) ?></dd><?php endforeach; ?></dl>
        <?php endif; ?>
        <?php if ($logo !== null || $signature !== null): ?>
            <div class="detail-images">
                <?php if ($logo !== null): ?><figure><img src="<?= e($logo) ?>" alt="Uploaded organization logo"><figcaption>Organization logo</figcaption></figure><?php endif; ?>
                <?php if ($signature !== null): ?><figure><img src="<?= e($signature) ?>" alt="Uploaded authorized signature"><figcaption>Authorized signature</figcaption></figure><?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="detail-actions">
            <?php if ($certificate['verification_status'] === 'verified'): ?>
                <a class="button button-primary button-small" href="<?= e(url('download.php?id=' . rawurlencode($certificate['certificate_id']))) ?>">Download PDF</a>
            <?php endif; ?>
            <form method="post" action="<?= e(url('admin/index.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="certificate_status">
                <input type="hidden" name="certificate_row_id" value="<?= (int) $certificate['id'] ?>">
                <input type="hidden" name="status" value="<?= $certificate['verification_status'] === 'verified' ? 'revoked' : 'verified' ?>">
                <button class="button button-outline button-small" type="submit"><?= $certificate['verification_status'] === 'verified' ? 'Revoke certificate' : 'Restore certificate' ?></button>
            </form>
        </div>
    </section>
</div>
<?php render_footer(); ?>
