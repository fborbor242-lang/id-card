<?php
require_once __DIR__ . '/config/config.php';

$certificateId = strtoupper(trim((string) ($_GET['id'] ?? '')));
if (!preg_match('/\A[A-Z0-9-]{4,24}\z/', $certificateId)) {
    http_response_code(400);
    exit('Enter a valid certificate ID.');
}

try {
    $statement = db()->prepare(
        'SELECT c.*, t.template_code, bt.id AS joined_back_template_id,
                ct.type_code AS current_type_code, ct.type_name AS current_type_name, ct.field_schema AS current_field_schema
         FROM certificates c INNER JOIN templates t ON t.id = c.template_id
         LEFT JOIN templates bt ON bt.id = c.back_template_id
         LEFT JOIN certificate_types ct ON ct.id = c.certificate_type_id
         WHERE c.certificate_id = :certificate_id AND c.verification_status = "verified" LIMIT 1'
    );
    $statement->execute(['certificate_id' => $certificateId]);
    $record = $statement->fetch();
    if (!$record) {
        http_response_code(404);
        exit('A verified certificate with this ID could not be found.');
    }

    $snapshot = decode_design_json($record['design_snapshot'] ?? null, 'certificate design snapshot');
    if ($snapshot !== []) {
        $template = $snapshot['front_template'] ?? null;
        $backTemplate = $snapshot['back_template'] ?? null;
        if (!is_array($template) || !is_array($backTemplate)) {
            throw new RuntimeException('The saved certificate design snapshot is incomplete.');
        }
        $custom = is_array($snapshot['front_customization'] ?? null) ? $snapshot['front_customization'] : [];
        $backCustom = is_array($snapshot['back_customization'] ?? null) ? $snapshot['back_customization'] : [];
        $frontData = is_array($snapshot['front_data'] ?? null) ? $snapshot['front_data'] : [];
        $backData = is_array($snapshot['back_data'] ?? null) ? $snapshot['back_data'] : [];
        $fieldSchema = is_array($snapshot['field_schema'] ?? null) ? $snapshot['field_schema'] : ['front' => [], 'back' => []];
        $typeSnapshot = is_array($snapshot['type'] ?? null) ? $snapshot['type'] : [];
        $generationMode = (string) ($snapshot['generation_mode'] ?? $record['generation_mode']);
    } else {
        $template = certificate_template_by_id((int) $record['template_id'], false);
        $backTemplate = certificate_template_by_id((int) ($record['joined_back_template_id'] ?? $record['template_id']), false);
        if ($template === null || $backTemplate === null) {
            throw new RuntimeException('The certificate template is unavailable.');
        }
        $custom = $record['customization_data']
            ? decode_design_json((string) $record['customization_data'], 'certificate design')
            : [];
        $backCustom = [];
        $frontData = $record['front_data'] ? decode_design_json((string) $record['front_data'], 'front-side information') : [];
        $backData = $record['back_data'] ? decode_design_json((string) $record['back_data'], 'back-side information') : [];
        $fieldSchema = $record['current_field_schema']
            ? decode_design_json((string) $record['current_field_schema'], 'certificate type fields')
            : ['front' => [], 'back' => []];
        $typeSnapshot = [
            'code' => (string) ($record['current_type_code'] ?? 'legacy'),
            'name' => (string) ($record['current_type_name'] ?? 'Certificate'),
        ];
        $generationMode = (string) $record['generation_mode'];
    }
    if (!is_array($custom) || !is_array($frontData) || !is_array($backData)
        || !in_array($generationMode, ['front_only', 'front_and_back'], true)) {
        throw new RuntimeException('The saved certificate information is invalid.');
    }

    $orientation = (string) ($template['orientation'] ?? '');
    if (!in_array($orientation, ['portrait', 'landscape'], true)) {
        throw new RuntimeException('The saved certificate orientation is invalid.');
    }
    $width = (float) ($template['page_width_mm'] ?? ($orientation === 'portrait' ? 210 : 297));
    $height = (float) ($template['page_height_mm'] ?? ($orientation === 'portrait' ? 297 : 210));
    $backTemplate['orientation'] = $orientation;
    $backTemplate['page_width_mm'] = $width;
    $backTemplate['page_height_mm'] = $height;
    $record['front_data'] = $frontData;
    $record['front_fields_schema'] = is_array($fieldSchema['front'] ?? null) ? $fieldSchema['front'] : [];
    $record['back_fields_schema'] = is_array($fieldSchema['back'] ?? null) ? $fieldSchema['back'] : [];
    $record['certificate_type_code'] = (string) ($typeSnapshot['code'] ?? 'legacy');
    $record['certificate_type_name'] = (string) ($typeSnapshot['name'] ?? 'Certificate');

    $verifyUrl = absolute_url('verify.php?id=' . rawurlencode($certificateId));
    $qr = certificate_qr($verifyUrl);
    render_header($template['name'], 'gallery');
    ?>
    <?php if ($qr === null): ?>
        <div class="flash flash-error" role="alert">The certificate is ready, but its QR code could not be generated. You can still verify it using the certificate ID below.</div>
    <?php endif; ?>
    <style>
        @media print {
            @page { size: <?= e(number_format($width, 2, '.', '')) ?>mm <?= e(number_format($height, 2, '.', '')) ?>mm; margin: 0; }
            html, body, main { width: <?= e(number_format($width, 2, '.', '')) ?>mm; margin: 0; padding: 0; }
            .issued-certificate { width: <?= e(number_format($width, 2, '.', '')) ?>mm; margin: 0; padding: 0; }
            .issued-certificate-heading, .issued-certificate-back, .site-header, .site-footer, .flash { display: none !important; }
            .certificate-side-previews { display: block; margin: 0; padding: 0; }
            .certificate-side-preview { width: <?= e(number_format($width, 2, '.', '')) ?>mm; height: <?= e(number_format($height, 2, '.', '')) ?>mm; margin: 0; padding: 0; break-after: page; page-break-after: always; }
            .certificate-side-preview:last-child { break-after: auto; page-break-after: auto; }
            .certificate-side-preview h2 { display: none; }
            .certificate-side-preview .certificate-stage { position: absolute; top: 0; left: 0; width: <?= e(number_format($width, 2, '.', '')) ?>mm; height: <?= e(number_format($height, 2, '.', '')) ?>mm; max-width: none; margin: 0; }
            .certificate-side-preview .certificate { position: absolute; top: 0; left: 0; width: <?= e(number_format($width, 2, '.', '')) ?>mm; height: <?= e(number_format($height, 2, '.', '')) ?>mm; margin: 0; aspect-ratio: auto; }
        }
    </style>
    <section class="issued-certificate">
        <div class="issued-certificate-heading">
            <div>
                <span class="eyebrow"><?= e($record['certificate_type_name']) ?> · <?= e(ucfirst($orientation)) ?></span>
                <h1>Your certificate is ready</h1>
                <p><?= $generationMode === 'front_and_back' ? 'Both sides are included. Choose duplex printing or print the pages manually, front first and back second.' : 'The front side is ready to print or download.' ?></p>
            </div>
            <div class="issued-certificate-actions">
                <button class="button button-outline" type="button" data-print-certificate>Print certificate</button>
                <a class="button button-primary" href="<?= e(url('download.php?id=' . rawurlencode($certificateId))) ?>">Download PDF</a>
            </div>
        </div>
        <div class="certificate-side-previews">
            <section class="certificate-side-preview">
                <h2>Front side</h2>
                <div class="certificate-stage<?= $orientation === 'portrait' ? ' portrait-stage' : '' ?>">
                    <?= render_certificate($template, $record, $custom, ['qr_data' => $qr]) ?>
                </div>
            </section>
            <?php if ($generationMode === 'front_and_back'): ?>
                <section class="certificate-side-preview">
                    <h2>Back side</h2>
                    <div class="certificate-stage<?= $orientation === 'portrait' ? ' portrait-stage' : '' ?>">
                        <?= render_certificate_back($backTemplate, $record, $backData, $backCustom) ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>
        <p class="issued-certificate-back"><a href="<?= e(url('templates.php')) ?>">Create another certificate</a></p>
    </section>
    <?php
    render_footer();
} catch (PDOException $error) {
    error_log('Generated certificate lookup error: ' . $error->getMessage());
    http_response_code(500);
    exit('The certificate could not be loaded. Please try again later.');
} catch (RuntimeException | JsonException | chillerlan\QRCode\QRCodeException $error) {
    error_log('Generated certificate rendering error: ' . $error->getMessage());
    http_response_code(500);
    exit('The certificate could not be displayed. Please try again later.');
}
