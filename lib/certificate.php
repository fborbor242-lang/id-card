<?php
declare(strict_types=1);

function certificate_style(array $template, array $custom, string $side = 'front'): string
{
    $design = certificate_design_for_template($template, $side);
    $colors = $design['colors'];
    $legacyColors = [
        'background' => 'background',
        'border' => 'border',
        'heading' => 'title',
        'name' => 'name',
        'text' => 'body',
        'accent' => 'divider',
    ];
    foreach ($legacyColors as $legacyKey => $designKey) {
        if (isset($custom[$legacyKey]) && is_string($custom[$legacyKey]) && certificate_valid_css_color($custom[$legacyKey])) {
            $colors[$designKey] = $custom[$legacyKey];
        }
    }
    if (isset($custom['colors']) && is_array($custom['colors'])) {
        foreach ($custom['colors'] as $key => $value) {
            if (array_key_exists((string) $key, $colors) && is_string($value) && certificate_valid_css_color($value)) {
                $colors[$key] = $value;
            }
        }
    }

    $allowedFonts = ['Georgia', 'Arial', 'Times New Roman', 'Trebuchet MS', 'Palatino Linotype', 'Courier New', 'Verdana', 'Garamond', 'Cambria', 'Helvetica'];
    $font = in_array($custom['font'] ?? '', $allowedFonts, true)
        ? $custom['font']
        : $design['font'];
    $fontSize = filter_var($custom['font_size'] ?? $design['font_size'], FILTER_VALIDATE_INT);
    $fontSize = $fontSize !== false && $fontSize !== null ? max(6, min(48, $fontSize)) : 15;
    $titleSize = filter_var($custom['title_size'] ?? $design['title_size'], FILTER_VALIDATE_INT);
    $titleSize = $titleSize !== false && $titleSize !== null ? max(12, min(80, $titleSize)) : 31;
    $nameSize = filter_var($custom['name_size'] ?? $design['name_size'], FILTER_VALIDATE_INT);
    $nameSize = $nameSize !== false && $nameSize !== null ? max(12, min(100, $nameSize)) : 40;
    $logoSize = filter_var($custom['logo_size'] ?? $design['logo_size'], FILTER_VALIDATE_INT);
    $logoSize = $logoSize !== false && $logoSize !== null ? max(16, min(400, $logoSize)) : 92;
    $stampSize = filter_var($custom['stamp_size'] ?? $design['stamp_size'], FILTER_VALIDATE_INT);
    $stampSize = $stampSize !== false && $stampSize !== null ? max(16, min(400, $stampSize)) : 72;
    $backgroundGradient = $design['background_gradient'];
    $borderGradient = $design['border_gradient'];
    if (isset($custom['background_gradient']) && certificate_valid_gradient((string) $custom['background_gradient'])) {
        $backgroundGradient = (string) $custom['background_gradient'];
    }
    if (isset($custom['border_gradient']) && certificate_valid_gradient((string) $custom['border_gradient'])) {
        $borderGradient = (string) $custom['border_gradient'];
    }
    $pageWidth = (float) ($template['page_width_mm'] ?? 297);
    $pageHeight = (float) ($template['page_height_mm'] ?? 210);
    $pageRatio = $pageHeight > 0 ? $pageWidth / $pageHeight : 1.414;

    return sprintf(
        '--page-bg:%s;--paper:%s;--border:%s;--heading:%s;--recipient:%s;--ink:%s;--accent:%s;--header:%s;--footer:%s;--title:%s;--section:%s;--divider:%s;--pattern:%s;--signature-label:%s;--organization:%s;--certificate-font:%s;--body-size:%dpx;--title-size:%dpx;--name-size:%dpx;--logo-size:%dpx;--stamp-size:%dpx;--certificate-align:%s;--border-gradient:%s;--page-ratio:%.5f',
        $colors['page_background'],
        $colors['background'],
        $colors['border'],
        $colors['title'],
        $colors['name'],
        $colors['body'],
        $colors['divider'],
        $colors['header'],
        $colors['footer'],
        $colors['title'],
        $colors['section_heading'],
        $colors['divider'],
        $colors['pattern'],
        $colors['signature_label'],
        $colors['organization'],
        "'" . $font . "'",
        $fontSize,
        $titleSize,
        $nameSize,
        $logoSize,
        $stampSize,
        $design['text_align'],
        $borderGradient !== '' ? $borderGradient : 'none',
        $pageRatio
    ) . ($backgroundGradient !== '' ? ';--background-gradient:' . $backgroundGradient : '');
}

function certificate_field_values_markup(array $schema, array $values, bool $includeImages = false): string
{
    $markup = '';
    foreach ($schema as $field) {
        if (!is_array($field) || empty($field['enabled'])) {
            continue;
        }
        $key = (string) ($field['key'] ?? '');
        $value = $values[$key] ?? '';
        if ($key === '' || $value === '' || $value === null) {
            continue;
        }
        if (($field['type'] ?? '') === 'image') {
            if (!$includeImages) {
                continue;
            }
            $image = safe_upload_data_uri((string) $value);
            if ($image !== null) {
                $markup .= '<figure class="certificate-extra-image" data-field-key="' . e($key) . '"><img src="' . e($image) . '" alt="' . e($field['label'] ?? 'Certificate image') . '"><figcaption>' . e($field['label'] ?? '') . '</figcaption></figure>';
            }
            continue;
        }
        $markup .= '<div class="certificate-extra-field" data-field-key="' . e($key) . '"><span class="certificate-detail-label">' . e($field['label'] ?? '') . '</span><span>' . nl2br(e($value)) . '</span></div>';
    }

    return $markup;
}

function render_certificate(array $template, array $data, array $custom = [], array $options = []): string
{
    $logo = $options['logo_data'] ?? null;
    $signature = $options['signature_data'] ?? null;
    $qr = $options['qr_data'] ?? null;
    if ($logo === null && !empty($data['logo_path'])) {
        $logo = safe_upload_data_uri((string) $data['logo_path']);
    }
    if ($signature === null && !empty($data['signature_path'])) {
        $signature = safe_upload_data_uri((string) $data['signature_path']);
    }
    $design = certificate_design_for_template($template);
    foreach (['layout', 'style_family', 'frame', 'ornament'] as $designKey) {
        if (isset($custom[$designKey])) {
            $design[$designKey] = (string) $custom[$designKey];
        }
    }
    $layout = e($design['layout']);
    $styleFamily = e($design['style_family']);
    $frame = e($design['frame']);
    $ornament = e($design['ornament']);
    $orientation = e($template['orientation']);
    $style = e(certificate_style($template, $custom));
    $frontData = is_array($data['front_data'] ?? null) ? $data['front_data'] : [];
    $fieldSchema = is_array($data['front_fields_schema'] ?? null) ? $data['front_fields_schema'] : [];
    $imageFields = array_values(array_filter(
        $fieldSchema,
        static fn (mixed $field): bool => is_array($field) && ($field['type'] ?? '') === 'image'
    ));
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
                <?php if ($fieldSchema !== []): ?>
                    <div class="certificate-extra-fields"><?= certificate_field_values_markup($fieldSchema, $frontData) ?></div>
                    <div class="certificate-extra-images"><?= certificate_field_values_markup($imageFields, $frontData, true) ?></div>
                <?php endif; ?>
                <?php if (($data['certificate_type_code'] ?? '') === 'wedding-certificate'): ?>
                    <p class="certificate-legal-notice">Registration and authorization must be confirmed with the relevant authorities. Generation alone does not establish legal status.</p>
                <?php endif; ?>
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
                    <?php if ($qr !== null): ?><img class="certificate-qr" alt="Verify certificate QR code" src="<?= e($qr) ?>"><?php endif; ?>
                    <span class="certificate-detail-label">CERTIFICATE ID</span>
                    <span data-cert-id><?= e($fields['certificate_id']) ?></span>
                </div>
            </footer>
        </div>
    </article>
    <?php
    return (string) ob_get_clean();
}

function render_certificate_back(array $template, array $data, array $backData, array $custom = [], array $options = []): string
{
    $design = certificate_design_for_template($template, 'back');
    foreach (['layout', 'style_family', 'frame', 'ornament'] as $designKey) {
        if (isset($custom[$designKey])) {
            $design[$designKey] = (string) $custom[$designKey];
        }
    }
    $layout = e($design['layout']);
    $styleFamily = e($design['style_family']);
    $frame = e($design['frame']);
    $ornament = e($design['ornament']);
    $orientation = e($template['orientation']);
    $style = e(certificate_style($template, $custom, 'back'));
    $schema = is_array($data['back_fields_schema'] ?? null) ? $data['back_fields_schema'] : [];
    $organization = (string) ($data['organization_name'] ?? 'Organization Name');
    $typeName = (string) ($data['certificate_type_name'] ?? 'Certificate details');
    $logo = $options['logo_data'] ?? safe_upload_data_uri((string) ($data['logo_path'] ?? ''));
    $imageFields = array_values(array_filter(
        $schema,
        static fn (mixed $field): bool => is_array($field) && ($field['type'] ?? '') === 'image'
    ));
    $stampMarkup = certificate_field_values_markup($imageFields, $backData, true);
    ob_start();
    ?>
    <article class="certificate certificate-back orientation-<?= $orientation ?> layout-<?= $layout ?> style-family-<?= $styleFamily ?> frame-<?= $frame ?> ornament-<?= $ornament ?>" style="<?= $style ?>" data-certificate-back>
        <div class="certificate-frame" aria-hidden="true"></div>
        <div class="certificate-inner">
            <header class="certificate-header">
                <?php if ($logo !== null): ?><img class="certificate-logo" alt="Organization logo" src="<?= e($logo) ?>"><?php endif; ?>
                <p class="certificate-organization" data-cert-organization><?= e($organization) ?></p>
                <p class="certificate-eyebrow">OFFICIAL CERTIFICATE DETAILS</p>
            </header>
            <section class="certificate-back-main">
                <p class="certificate-title"><?= e($typeName) ?> — Additional Information</p>
                <div class="certificate-back-fields"><?= certificate_field_values_markup($schema, $backData) ?></div>
                <div class="certificate-back-images"><?= $stampMarkup ?></div>
            </section>
            <footer class="certificate-footer certificate-back-footer">
                <span data-cert-organization><?= e($organization) ?></span>
                <span>CERTIFICATE ID · <span data-cert-id><?= e($data['certificate_id'] ?? '') ?></span></span>
            </footer>
        </div>
    </article>
    <?php
    return (string) ob_get_clean();
}

function certificate_pdf_storage_directory(string $name): string
{
    if (!in_array($name, ['certificates', 'tmp'], true)) {
        throw new InvalidArgumentException('The PDF storage directory is invalid.');
    }

    $directory = APP_ROOT . '/storage/' . $name;
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('The private PDF storage folder could not be created.');
    }
    if (!is_writable($directory)) {
        throw new RuntimeException('The private PDF storage folder is not writable by PHP.');
    }

    return $directory;
}

function certificate_pdf_is_valid_bytes(string $bytes): bool
{
    if (strlen($bytes) < 100 || !str_starts_with($bytes, '%PDF-')) {
        return false;
    }

    $eofPosition = strrpos($bytes, '%%EOF');
    if ($eofPosition === false || trim(substr($bytes, $eofPosition + strlen('%%EOF'))) !== '') {
        return false;
    }
    $startXrefPosition = strrpos(substr($bytes, 0, $eofPosition), 'startxref');
    if ($startXrefPosition === false) {
        return false;
    }
    $offsetText = trim(substr($bytes, $startXrefPosition + strlen('startxref'), $eofPosition - $startXrefPosition - strlen('startxref')));
    if ($offsetText === '' || !ctype_digit($offsetText)) {
        return false;
    }

    $xrefOffset = (int) $offsetText;
    if ($xrefOffset >= strlen($bytes)) {
        return false;
    }
    $xref = substr($bytes, $xrefOffset, 256);
    return str_starts_with($xref, 'xref')
        || (preg_match('/\A[0-9]+\s+[0-9]+\s+obj\b/', $xref) === 1 && str_contains($xref, '/Type /XRef'));
}

function certificate_pdf_file_is_valid(string $path): bool
{
    $handle = fopen($path, 'rb');
    if ($handle === false) {
        return false;
    }

    try {
        $size = fstat($handle)['size'] ?? 0;
        if ($size < 100 || fread($handle, 5) !== '%PDF-' || fseek($handle, -min($size, 4096), SEEK_END) !== 0) {
            return false;
        }

        $tail = (string) stream_get_contents($handle);
        $eofPosition = strrpos($tail, '%%EOF');
        if ($eofPosition === false || trim(substr($tail, $eofPosition + strlen('%%EOF'))) !== '') {
            return false;
        }
        $startXrefPosition = strrpos(substr($tail, 0, $eofPosition), 'startxref');
        if ($startXrefPosition === false) {
            return false;
        }
        $offsetText = trim(substr($tail, $startXrefPosition + strlen('startxref'), $eofPosition - $startXrefPosition - strlen('startxref')));
        if ($offsetText === '' || !ctype_digit($offsetText)) {
            return false;
        }

        $xrefOffset = (int) $offsetText;
        if ($xrefOffset >= $size || fseek($handle, $xrefOffset) !== 0) {
            return false;
        }
        $xref = (string) fread($handle, 256);
        return str_starts_with($xref, 'xref')
            || (preg_match('/\A[0-9]+\s+[0-9]+\s+obj\b/', $xref) === 1 && str_contains($xref, '/Type /XRef'));
    } finally {
        fclose($handle);
    }
}

function certificate_pdf_byte_range(string $rangeHeader, string $ifRange, string $etag, int $fileSize): ?array
{
    if ($fileSize < 1) {
        throw new InvalidArgumentException('The PDF file is empty.');
    }
    if ($rangeHeader === '' || ($ifRange !== '' && !hash_equals($etag, $ifRange))) {
        return null;
    }
    if (strlen($rangeHeader) > 128
        || str_contains($rangeHeader, ',')
        || preg_match('/\Abytes=(\d*)-(\d*)\z/i', trim($rangeHeader), $match) !== 1
        || ($match[1] === '' && $match[2] === '')) {
        throw new InvalidArgumentException('The requested PDF byte range is invalid.');
    }

    if ($match[1] === '') {
        $suffixLength = (int) $match[2];
        if ($suffixLength < 1) {
            throw new InvalidArgumentException('The requested PDF byte range is invalid.');
        }
        $start = max(0, $fileSize - $suffixLength);
        return ['start' => $start, 'length' => $fileSize - $start];
    }

    $start = (int) $match[1];
    $end = $match[2] === '' ? $fileSize - 1 : min((int) $match[2], $fileSize - 1);
    if ($start >= $fileSize || $end < $start) {
        throw new InvalidArgumentException('The requested PDF byte range is invalid.');
    }

    return ['start' => $start, 'length' => $end - $start + 1];
}

function certificate_pdf_cache_path(string $certificateId, array $record, array $template, array $custom): string
{
    if (!preg_match('/\A[A-Z0-9-]{4,24}\z/', $certificateId)) {
        throw new InvalidArgumentException('The certificate ID is invalid.');
    }

    $cssPath = APP_ROOT . '/assets/css/certificate.css';
    $lockPath = APP_ROOT . '/composer.lock';
    $designPath = APP_ROOT . '/lib/designs.php';
    $cssHash = hash_file('sha256', $cssPath);
    $rendererHash = hash_file('sha256', __FILE__);
    $dependencyHash = is_file($lockPath) ? hash_file('sha256', $lockPath) : '';
    $designHash = hash_file('sha256', $designPath);
    if ($cssHash === false || $rendererHash === false || $dependencyHash === false || $designHash === false) {
        throw new RuntimeException('The certificate PDF renderer files could not be checked.');
    }

    $uploadHashes = [];
    $uploadPaths = [
        (string) ($record['logo_path'] ?? ''),
        (string) ($record['signature_path'] ?? ''),
    ];
    foreach (['front_data', 'back_data'] as $field) {
        $extraData = $record[$field] ?? [];
        if (is_string($extraData)) {
            $extraData = json_decode($extraData, true);
        }
        if (is_array($extraData)) {
            foreach ($extraData as $value) {
                if (is_string($value)) {
                    $uploadPaths[] = $value;
                }
            }
        }
    }
    foreach ($uploadPaths as $index => $relativePath) {
        if ($relativePath !== '' && preg_match('#\Auploads/(?:logos|signatures|stamps|witnesses)/[a-f0-9]{40}\.(?:png|jpg)\z#', $relativePath)) {
            $uploadPath = APP_ROOT . '/' . $relativePath;
            $uploadHashes[$index] = is_file($uploadPath) ? (hash_file('sha256', $uploadPath) ?: 'unreadable') : 'missing';
        }
    }

    $recordForKey = $record;
    unset($recordForKey['generated_pdf_path']);
    $cacheKey = hash('sha256', serialize([$recordForKey, $template, $custom, $cssHash, $rendererHash, $dependencyHash, $designHash, $uploadHashes]));
    return certificate_pdf_storage_directory('certificates') . '/' . $certificateId . '-' . $cacheKey . '.pdf';
}

function certificate_pdf_store(string $path, string $bytes): void
{
    if (!certificate_pdf_is_valid_bytes($bytes)) {
        throw new RuntimeException('The PDF renderer returned an incomplete or invalid PDF.');
    }

    $temporaryPath = $path . '.' . bin2hex(random_bytes(12)) . '.tmp';
    $written = file_put_contents($temporaryPath, $bytes, LOCK_EX);
    if ($written !== strlen($bytes)) {
        if (is_file($temporaryPath) && !unlink($temporaryPath)) {
            error_log('Could not remove an incomplete temporary certificate PDF.');
        }
        throw new RuntimeException('The complete certificate PDF could not be saved.');
    }
    if (!certificate_pdf_file_is_valid($temporaryPath)) {
        if (!unlink($temporaryPath)) {
            error_log('Could not remove a structurally invalid temporary certificate PDF.');
        }
        throw new RuntimeException('The saved certificate PDF failed validation.');
    }
    if (!rename($temporaryPath, $path)) {
        if (is_file($path) && certificate_pdf_file_is_valid($path)) {
            if (!unlink($temporaryPath)) {
                error_log('Could not remove a duplicate temporary certificate PDF.');
            }
            return;
        }
        if (is_file($temporaryPath) && !unlink($temporaryPath)) {
            error_log('Could not remove a temporary certificate PDF after a failed save.');
        }
        throw new RuntimeException('The complete certificate PDF could not be finalized in storage.');
    }
}

function certificate_pdf_bytes(string $html, string $orientation, ?float $pageWidthMm = null, ?float $pageHeightMm = null): string
{
    if (!in_array($orientation, ['portrait', 'landscape'], true)) {
        throw new InvalidArgumentException('The certificate orientation is invalid.');
    }
    if (($pageWidthMm === null) !== ($pageHeightMm === null)
        || ($pageWidthMm !== null && ($pageWidthMm < 50 || $pageWidthMm > 1000 || $pageHeightMm < 50 || $pageHeightMm > 1000))) {
        throw new InvalidArgumentException('The certificate page dimensions are invalid.');
    }

    $autoload = APP_ROOT . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('PDF dependencies are not installed. Upload the vendor folder and try again.');
    }

    $tempDirectory = certificate_pdf_storage_directory('tmp');
    $bufferLevel = ob_get_level();
    ob_start();
    try {
        require_once $autoload;
        $options = new Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('chroot', APP_ROOT);
        $options->setTempDir($tempDirectory);
        $options->setFontCache($tempDirectory);
        $dompdf = new Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        if ($pageWidthMm !== null && $pageHeightMm !== null) {
            $dompdf->setPaper([0, 0, $pageWidthMm * 72 / 25.4, $pageHeightMm * 72 / 25.4]);
        } else {
            $dompdf->setPaper('A4', $orientation);
        }
        $dompdf->render();
        $bytes = $dompdf->output();

        $unexpectedOutput = '';
        while (ob_get_level() > $bufferLevel) {
            $unexpectedOutput = (string) ob_get_clean() . $unexpectedOutput;
        }
        if ($unexpectedOutput !== '') {
            error_log('Discarded ' . strlen($unexpectedOutput) . ' bytes of non-PDF output during certificate rendering.');
        }
        if (!certificate_pdf_is_valid_bytes($bytes)) {
            throw new RuntimeException('The PDF renderer returned an incomplete or invalid PDF.');
        }

        return $bytes;
    } catch (Throwable $error) {
        while (ob_get_level() > $bufferLevel) {
            ob_end_clean();
        }
        throw $error;
    }
}

function certificate_qr(string $verifyUrl): ?string
{
    $autoload = APP_ROOT . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        return null;
    }

    try {
        require_once $autoload;
        if (!class_exists(chillerlan\QRCode\QROptions::class)
            || !class_exists(chillerlan\QRCode\QRCode::class)) {
            throw new RuntimeException('The QR code Composer package is not installed.');
        }

        $options = new chillerlan\QRCode\QROptions([
            'outputType' => chillerlan\QRCode\QRCode::OUTPUT_MARKUP_SVG,
            'scale' => 3,
            'svgAddXmlHeader' => false,
            'imageBase64' => true,
        ]);
        $svg = (new chillerlan\QRCode\QRCode($options))->render($verifyUrl);
        return str_starts_with($svg, 'data:image/') ? $svg : 'data:image/svg+xml;base64,' . base64_encode($svg);
    } catch (Throwable $error) {
        error_log('Certificate QR generation failed: ' . $error->getMessage());
        return null;
    }
}

function certificate_pdf_document(
    array $template,
    array $data,
    array $custom,
    string $verifyUrl,
    ?string $orientation = null,
    array $options = []
): string {
    $orientation = $orientation ?? (string) ($template['orientation'] ?? '');
    if (!in_array($orientation, ['portrait', 'landscape'], true)) {
        throw new InvalidArgumentException('The certificate orientation is invalid.');
    }
    $template['orientation'] = $orientation;
    $width = (float) ($template['page_width_mm'] ?? ($orientation === 'portrait' ? 210 : 297));
    $height = (float) ($template['page_height_mm'] ?? ($orientation === 'portrait' ? 297 : 210));
    if ($width < 50 || $width > 1000 || $height < 50 || $height > 1000
        || ($orientation === 'landscape' && $width < $height)
        || ($orientation === 'portrait' && $height < $width)) {
        throw new InvalidArgumentException('The certificate page dimensions do not match its orientation.');
    }

    $markup = '<section class="pdf-side-page front-page">'
        . render_certificate($template, $data, $custom, ['qr_data' => certificate_qr($verifyUrl)])
        . '</section>';
    if (($options['generation_mode'] ?? 'front_only') === 'front_and_back') {
        $backTemplate = is_array($options['back_template'] ?? null) ? $options['back_template'] : $template;
        $backTemplate['orientation'] = $orientation;
        $backTemplate['page_width_mm'] = $width;
        $backTemplate['page_height_mm'] = $height;
        $backData = is_array($options['back_data'] ?? null) ? $options['back_data'] : [];
        $backCustomization = is_array($options['back_customization'] ?? null) ? $options['back_customization'] : [];
        $markup .= '<section class="pdf-side-page back-page">'
            . render_certificate_back($backTemplate, $data, $backData, $backCustomization)
            . '</section>';
    }

    $css = file_get_contents(APP_ROOT . '/assets/css/certificate.css');
    if ($css === false) {
        throw new RuntimeException('The certificate stylesheet could not be loaded for PDF generation.');
    }
    $backStyles = '.pdf-document .certificate-back-main{position:absolute;top:21%;right:7%;bottom:18%;left:7%;overflow:hidden;text-align:var(--certificate-align)}'
        . '.pdf-document .certificate-back-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4mm 7mm;align-content:start}'
        . '.pdf-document .certificate-extra-field{min-width:0;overflow-wrap:anywhere}'
        . '.pdf-document .certificate-extra-image{display:inline-block;margin:2mm;text-align:center}'
        . '.pdf-document .certificate-extra-image img{max-width:var(--stamp-size);max-height:var(--stamp-size);object-fit:contain}'
        . '.pdf-document .certificate-extra-image figcaption{font-size:8pt}'
        . '.pdf-document .certificate-extra-images{display:flex;flex-wrap:wrap;justify-content:center;align-items:center;gap:2mm;width:100%;margin-top:2mm}'
        . '.pdf-document .certificate-back-footer{position:absolute;top:auto;bottom:0;left:0;right:0;display:flex;justify-content:space-between;height:10%;padding:0 2%;font-size:9pt}'
        . '.pdf-document .certificate-extra-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:2mm 5mm;width:100%;font-size:9pt}'
        . '.pdf-document .certificate-back-images{margin-top:4mm;text-align:center}';

    return '<!doctype html><html><head><meta charset="utf-8"><style>'
        . $css
        . sprintf(
            '.pdf-document{margin:0;padding:0}.pdf-document .pdf-side-page{position:relative;box-sizing:border-box;width:%.2fmm;height:%.2fmm;margin:0;padding:0;page-break-after:always;break-after:page;overflow:hidden}.pdf-document .pdf-side-page:last-child{page-break-after:auto;break-after:auto}.pdf-document .certificate{position:absolute;top:0;left:0;width:%.2fmm;height:%.2fmm;margin:0;aspect-ratio:auto;padding:12mm;overflow:hidden;page-break-inside:avoid;break-inside:avoid}.pdf-document .certificate.orientation-portrait{padding:17mm}.pdf-document .certificate-recipient{display:table;margin:0 auto .1em;padding:0 2mm 1mm;border-bottom:1px solid var(--accent);line-height:1.08}.pdf-document .recipient-rule{display:none}.pdf-document .certificate-inner{position:relative;display:block;height:100%%}.pdf-document .certificate-header{position:absolute;top:0;right:0;left:0;height:18%%;min-height:0}.pdf-document .certificate-main{position:absolute;top:20%%;right:0;bottom:22%%;left:0;margin:0}.pdf-document .certificate-footer{position:absolute;top:84%%;right:0;left:0;display:block;height:16%%;min-height:0;padding:0 2%% 2mm;font-size:10pt;line-height:1.25}.pdf-document .certificate-date-block,.pdf-document .certificate-signature-block,.pdf-document .certificate-id-block{position:absolute;top:0;display:block;width:30%%;min-width:0}.pdf-document .certificate-date-block{left:0;text-align:left}.pdf-document .certificate-signature-block{left:35%%;text-align:center}.pdf-document .certificate-id-block{left:64%%;width:30%%;text-align:right}.pdf-document .certificate-detail-label{display:block;max-width:100%%;font-size:8.5pt;line-height:1.2;letter-spacing:.08em;text-align:inherit}.pdf-document .certificate-date-block [data-cert-date],.pdf-document .certificate-signature-block [data-cert-director],.pdf-document .certificate-id-block [data-cert-id]{display:block;max-width:100%%;overflow-wrap:anywhere;text-align:inherit}.pdf-document .certificate-director{font-size:10pt;line-height:1.2}.pdf-document .certificate-signature{display:block;width:38mm;height:10mm;margin:0 auto 2mm}.pdf-document .certificate-qr{width:12mm;height:12mm;margin-bottom:0}.pdf-document .certificate-signature-block.signature-position-left{text-align:left}.pdf-document .certificate-signature-block.signature-position-left .certificate-signature,.pdf-document .certificate-signature-block.signature-position-left .signature-line{margin-right:auto;margin-left:0}.pdf-document .certificate-signature-block.signature-position-right{text-align:right}.pdf-document .certificate-signature-block.signature-position-right .certificate-signature,.pdf-document .certificate-signature-block.signature-position-right .signature-line{margin-right:0;margin-left:auto}.pdf-document .layout-split .certificate-header{right:auto;width:31%%;height:100%%;border-right:1px solid var(--border);padding-right:8%%}.pdf-document .layout-split .certificate-main{right:0;bottom:22%%;left:34%%}.pdf-document .layout-split .certificate-footer{right:0;left:34%%;width:auto}.pdf-document .certificate-title{font-size:var(--title-size)}.pdf-document .certificate-recipient{font-size:var(--name-size);overflow-wrap:break-word}.pdf-document .certificate-description{font-size:var(--body-size)}.pdf-document .certificate-logo{width:var(--logo-size);height:var(--logo-size)}.pdf-document .certificate-extra-image img{max-width:var(--stamp-size);max-height:var(--stamp-size)}.pdf-document .certificate-organization{font-size:15pt}.pdf-document .certificate-course{font-size:19pt}.pdf-document .certificate-back .certificate-header{height:16%%}.pdf-document .certificate-back .certificate-footer{top:auto}',
            $width,
            $height,
            $width,
            $height
        )
        . $backStyles
        . '@page{size:' . number_format($width, 2, '.', '') . 'mm ' . number_format($height, 2, '.', '') . 'mm;margin:0}'
        . '</style></head><body class="pdf-document">' . $markup . '</body></html>';
}
