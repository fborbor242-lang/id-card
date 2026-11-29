<?php
declare(strict_types=1);

function certificate_style(array $template, array $custom): string
{
    $colors = $template['colors'];
    foreach (['background', 'border', 'heading', 'name', 'text', 'accent'] as $key) {
        if (isset($custom[$key]) && preg_match('/\A#[0-9a-fA-F]{6}\z/', (string) $custom[$key])) {
            $colors[$key] = $custom[$key];
        }
    }

    $font = in_array($custom['font'] ?? '', ['Georgia', 'Arial', 'Times New Roman', 'Trebuchet MS', 'Palatino Linotype'], true)
        ? $custom['font']
        : $template['font'];
    $fontSize = filter_var($custom['font_size'] ?? null, FILTER_VALIDATE_INT);
    $fontSize = $fontSize !== false && $fontSize !== null ? max(12, min(22, $fontSize)) : 15;
    $logoSize = filter_var($custom['logo_size'] ?? null, FILTER_VALIDATE_INT);
    $logoSize = $logoSize !== false && $logoSize !== null ? max(48, min(150, $logoSize)) : 92;

    return sprintf(
        '--paper:%s;--border:%s;--heading:%s;--recipient:%s;--ink:%s;--accent:%s;--certificate-font:%s;--body-size:%dpx;--logo-size:%dpx',
        $colors['background'],
        $colors['border'],
        $colors['heading'],
        $colors['name'],
        $colors['text'],
        $colors['accent'],
        "'" . $font . "'",
        $fontSize,
        $logoSize
    );
}

function render_certificate(array $template, array $data, array $custom = [], array $options = []): string
{
    $logo = $options['logo_data'] ?? null;
    $signature = $options['signature_data'] ?? null;
    if ($logo === null && !empty($data['logo_path'])) {
        $logo = safe_upload_data_uri((string) $data['logo_path']);
    }
    if ($signature === null && !empty($data['signature_path'])) {
        $signature = safe_upload_data_uri((string) $data['signature_path']);
    }
    $layout = e($template['layout']);
    $styleFamily = e($template['style_family']);
    $frame = e($template['frame']);
    $ornament = e($template['ornament']);
    $orientation = e($template['orientation']);
    $style = e(certificate_style($template, $custom));
    $fields = [
        'organization_name' => $data['organization_name'] ?? 'Organization Name',
        'certificate_title' => $data['certificate_title'] ?? 'Certificate of Achievement',
        'recipient_name' => $data['recipient_name'] ?? 'Recipient Name',
        'course_name' => $data['course_name'] ?? 'Course or Achievement',
        'description' => $data['description'] ?? 'In recognition of dedication, achievement, and excellence.',
        'issue_date' => $data['issue_date'] ?? date('Y-m-d'),
        'director_name' => $data['director_name'] ?? 'Director or Instructor',
        'certificate_id' => $data['certificate_id'] ?? 'B231-XXXXXXXXXX',
    ];
    $date = $fields['issue_date'];
    $timestamp = strtotime((string) $date);
    $formattedDate = $timestamp !== false ? date('F j, Y', $timestamp) : (string) $date;
    $namePosition = in_array($custom['logo_position'] ?? '', ['left', 'center', 'right'], true) ? $custom['logo_position'] : 'center';
    $signaturePosition = in_array($custom['signature_position'] ?? '', ['left', 'center', 'right'], true) ? $custom['signature_position'] : 'center';
    ob_start();
    ?>
    <article class="certificate orientation-<?= $orientation ?> layout-<?= $layout ?> style-family-<?= $styleFamily ?> frame-<?= $frame ?> ornament-<?= $ornament ?>" style="<?= $style ?>" data-certificate>
        <div class="certificate-frame" aria-hidden="true"></div>
        <div class="certificate-spark" aria-hidden="true">✦</div>
        <div class="certificate-inner">
            <header class="certificate-header">
                <?php if ($logo !== null): ?>
                    <img class="certificate-logo logo-position-<?= e($namePosition) ?>" data-cert-logo alt="Organization logo" src="<?= e($logo) ?>">
                <?php endif; ?>
                <p class="certificate-organization" data-cert-organization><?= e($fields['organization_name']) ?></p>
                <p class="certificate-eyebrow">PROUDLY PRESENTS</p>
            </header>
            <section class="certificate-main">
                <p class="certificate-title" data-cert-title><?= e($fields['certificate_title']) ?></p>
                <p class="certificate-award">THIS CERTIFICATE IS AWARDED TO</p>
                <h1 class="certificate-recipient" data-cert-recipient><?= e($fields['recipient_name']) ?></h1>
                <span class="recipient-rule" aria-hidden="true"></span>
                <p class="certificate-course" data-cert-course><?= e($fields['course_name']) ?></p>
                <p class="certificate-description" data-cert-description><?= nl2br(e($fields['description'])) ?></p>
            </section>
            <footer class="certificate-footer">
                <div class="certificate-date-block">
                    <span class="certificate-detail-label">DATE OF ISSUE</span>
                    <span data-cert-date><?= e($formattedDate) ?></span>
                </div>
                <div class="certificate-signature-block signature-position-<?= e($signaturePosition) ?>">
                    <?php if ($signature !== null): ?>
                        <img class="certificate-signature" data-cert-signature alt="Authorized signature" src="<?= e($signature) ?>">
                    <?php endif; ?>
                    <span class="signature-line"></span>
                    <span class="certificate-director" data-cert-director><?= e($fields['director_name']) ?></span>
                    <span class="certificate-detail-label">DIRECTOR / INSTRUCTOR</span>
                </div>
                <div class="certificate-id-block">
                    <span class="certificate-detail-label">CERTIFICATE ID</span>
                    <span data-cert-id><?= e($fields['certificate_id']) ?></span>
                </div>
            </footer>
        </div>
    </article>
    <?php
    return (string) ob_get_clean();
}

function certificate_pdf_bytes(string $html, string $orientation): string
{
    $autoload = APP_ROOT . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('PDF and QR dependencies are not installed yet. Run "composer install" in the project folder.');
    }
    require_once $autoload;

    $options = new Dompdf\Options();
    $options->set('isRemoteEnabled', false);
    $options->set('isHtml5ParserEnabled', true);
    $options->set('chroot', APP_ROOT);
    $dompdf = new Dompdf\Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', $orientation === 'portrait' ? 'portrait' : 'landscape');
    $dompdf->render();
    return $dompdf->output();
}

function certificate_pdf_document(array $template, array $data, array $custom): string
{
    $markup = render_certificate($template, $data, $custom);
    $css = (string) file_get_contents(APP_ROOT . '/assets/css/certificate.css');
    $colors = $template['colors'];
    foreach (['background', 'border', 'heading', 'name', 'text', 'accent'] as $key) {
        if (isset($custom[$key]) && preg_match('/\A#[0-9a-fA-F]{6}\z/', (string) $custom[$key])) {
            $colors[$key] = $custom[$key];
        }
    }
    $font = in_array($custom['font'] ?? '', ['Georgia', 'Arial', 'Times New Roman', 'Trebuchet MS', 'Palatino Linotype'], true)
        ? $custom['font']
        : $template['font'];
    $fontSize = filter_var($custom['font_size'] ?? null, FILTER_VALIDATE_INT);
    $fontSize = $fontSize !== false && $fontSize !== null ? max(12, min(22, $fontSize)) : 15;
    $logoSize = filter_var($custom['logo_size'] ?? null, FILTER_VALIDATE_INT);
    $logoSize = $logoSize !== false && $logoSize !== null ? max(48, min(150, $logoSize)) : 92;
    $organizationSize = max(8, min(17, 17 - max(0, mb_strlen((string) $data['organization_name']) - 30) * 0.05));
    $directorSize = max(7.5, min(10, 10 - max(0, mb_strlen((string) $data['director_name']) - 24) * 0.035));
    $nameSize = max(20, min(40, 40 - max(0, mb_strlen((string) $data['recipient_name']) - 28) * 0.55));
    $titleSize = max(19, min(31, 31 - max(0, mb_strlen((string) $data['certificate_title']) - 28) * 0.45));
    $courseSize = max(17, min(22, 22 - max(0, mb_strlen((string) $data['course_name']) - 30) * 0.3));
    $pdfColors = sprintf(
        '.pdf-document .certificate{background-color:%s;color:%s;font-family:%s}.pdf-document .certificate::before,.pdf-document .certificate-frame::before{border-color:%s}.pdf-document .certificate::after{border-color:%s}.pdf-document .certificate-organization,.pdf-document .certificate-title,.pdf-document .certificate-recipient,.pdf-document .certificate-course,.pdf-document .certificate-director{color:%s}.pdf-document .certificate-description,.pdf-document .certificate-footer{color:%s}.pdf-document .certificate-eyebrow,.pdf-document .certificate-detail-label{color:%s}.pdf-document .certificate-award{color:%s}.pdf-document .recipient-rule,.pdf-document .signature-line{background:%s;border-color:%s}.pdf-document .certificate-description{font-size:%dpx}.pdf-document .certificate-organization{font-size:%.1fpt}.pdf-document .certificate-title{font-size:%.1fpt}.pdf-document .certificate-recipient{font-size:%.1fpt}.pdf-document .certificate-course{font-size:%.1fpt}.pdf-document .certificate-director{font-size:%.1fpt}.pdf-document .certificate-logo{width:%dpx;height:%dpx}.pdf-document .certificate-recipient,.pdf-document .certificate-title,.pdf-document .certificate-course{overflow-wrap:break-word}',
        $colors['background'], $colors['text'], "'" . $font . "'", $colors['border'], $colors['border'],
        $colors['heading'], $colors['text'], $colors['border'], $colors['text'], $colors['accent'], $colors['border'], $fontSize,
        $organizationSize, $titleSize, $nameSize, $courseSize, $directorSize, $logoSize, $logoSize
    );
    return '<!doctype html><html><head><meta charset="utf-8"><style>'
        . $css . $pdfColors
        . '.pdf-document .certificate-recipient{display:table;margin:0 auto .1em;padding:0 2mm 1mm;border-bottom:1px solid var(--accent);line-height:1.08}'
        . '.pdf-document .recipient-rule{display:none}'
        . '.pdf-document .certificate-footer{min-height:20%;gap:3%;padding:0 2% 2mm;font-size:11pt;line-height:1.25}'
        . '.pdf-document .certificate-date-block,.pdf-document .certificate-signature-block,.pdf-document .certificate-id-block{min-width:0;align-items:center;gap:2mm;text-align:center}'
        . '.pdf-document .certificate-detail-label{max-width:100%;font-size:8.5pt;line-height:1.2;letter-spacing:.08em;text-align:center}'
        . '.pdf-document .certificate-date-block [data-cert-date],.pdf-document .certificate-signature-block [data-cert-director],.pdf-document .certificate-id-block [data-cert-id]{max-width:100%;overflow-wrap:anywhere;text-align:center}'
        . '.pdf-document .certificate-director{font-size:10pt;line-height:1.2}'
        . '.pdf-document .certificate-signature{width:38mm;height:10mm}'
        . '@page{size:A4 ' . ($template['orientation'] === 'portrait' ? 'portrait' : 'landscape') . ';margin:0}'
        . '</style></head><body class="pdf-document">' . $markup . '</body></html>';
}
