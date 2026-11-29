<?php
require_once __DIR__ . '/config/config.php';

$certificateId = strtoupper(trim((string) ($_GET['id'] ?? '')));
if (!preg_match('/\A[A-Z0-9-]{4,24}\z/', $certificateId)) {
    http_response_code(400);
    exit('Enter a valid certificate ID.');
}

try {
    $statement = db()->prepare(
        'SELECT c.*, t.template_code, t.orientation
         FROM certificates c INNER JOIN templates t ON t.id = c.template_id
         WHERE c.certificate_id = :certificate_id AND c.verification_status = "verified" LIMIT 1'
    );
    $statement->execute(['certificate_id' => $certificateId]);
    $record = $statement->fetch();
    if (!$record) {
        http_response_code(404);
        exit('A verified certificate with this ID could not be found.');
    }

    $template = template_by_id((int) substr($record['template_code'], strlen('template-')));
    if ($template === null) {
        throw new RuntimeException('The certificate template is unavailable.');
    }
    $custom = $record['customization_data']
        ? json_decode($record['customization_data'], true, 512, JSON_THROW_ON_ERROR)
        : [];
    if (!is_array($custom)) {
        throw new RuntimeException('The saved certificate design is invalid.');
    }

    $orientation = $record['orientation'] === 'portrait' ? 'portrait' : 'landscape';
    $pageWidth = $orientation === 'portrait' ? '210mm' : '297mm';
    $pageHeight = $orientation === 'portrait' ? '297mm' : '210mm';
    render_header($template['name'], 'gallery');
    ?>
    <style>
        @media print {
            @page { size: A4 <?= e($orientation) ?>; margin: 0; }
            html,body { width: <?= e($pageWidth) ?>; height: <?= e($pageHeight) ?>; min-height: 0; overflow: hidden; margin: 0 !important; }
            body > *:not(main) { display: none !important; }
            main { width: <?= e($pageWidth) ?>; height: <?= e($pageHeight) ?>; min-height: 0; margin: 0; padding: 0; overflow: hidden; }
            .issued-certificate,.issued-certificate-canvas,.certificate-stage,.issued-certificate .certificate { position: absolute; top: 0; left: 0; }
            .issued-certificate-canvas { width: <?= e($pageWidth) ?>; height: <?= e($pageHeight) ?>; }
            .issued-certificate .certificate { width: <?= e($pageWidth) ?>; height: <?= e($pageHeight) ?>; aspect-ratio: auto; margin: 0; }
            .issued-certificate-heading,.issued-certificate-back,.site-header,.site-footer { display: none !important; }
        }
    </style>
    <section class="issued-certificate">
        <div class="issued-certificate-heading">
            <div>
                <span class="eyebrow">Certificate generated</span>
                <h1>Your certificate is ready</h1>
                <p>Choose Print to open your device's print options, or Download PDF to save a copy.</p>
            </div>
            <div class="issued-certificate-actions">
                <button class="button button-outline" type="button" data-print-certificate>Print certificate</button>
                <a class="button button-primary" href="<?= e(url('download.php?id=' . rawurlencode($certificateId))) ?>" download="blaze231-certificate-<?= e($certificateId) ?>.pdf">Download PDF</a>
            </div>
        </div>
        <div class="issued-certificate-canvas">
            <div class="certificate-stage<?= $orientation === 'portrait' ? ' portrait-stage' : '' ?>">
                <?= render_certificate($template, $record, $custom) ?>
            </div>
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
