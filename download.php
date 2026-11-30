<?php
ob_start();
ini_set('display_errors', '0');
ini_set('log_errors', '1');
require_once __DIR__ . '/config/config.php';
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

function log_certificate_download_error(string $certificateId, Throwable $error): void
{
    error_log(sprintf(
        'Certificate download error for %s (%s): %s',
        $certificateId,
        get_class($error),
        $error->getMessage()
    ));
}

function clear_certificate_download_output(): string
{
    $output = '';
    while (ob_get_level() > 0) {
        $output = (string) ob_get_clean() . $output;
    }

    return $output;
}

function show_certificate_download_error(string $certificateId, string $message): never
{
    clear_certificate_download_output();
    foreach (['Content-Type', 'Content-Length', 'Content-Disposition', 'Content-Range', 'Accept-Ranges', 'ETag'] as $headerName) {
        header_remove($headerName);
    }
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    $retryUrl = e(url('download.php?id=' . rawurlencode($certificateId)));
    $certificateUrl = e(url('certificate.php?id=' . rawurlencode($certificateId)));
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Download unavailable</title><link rel="stylesheet" href="' . e(url('assets/css/app.css')) . '"></head><body><main class="verify-wrap"><section class="verify-card"><h1>Download unavailable</h1><p>' . e($message) . '</p><p>Please try again. Your certificate record has not been changed.</p><div class="issued-certificate-actions"><a class="button button-primary" href="' . $retryUrl . '">Retry download</a><a class="button button-outline" href="' . $certificateUrl . '">Return to certificate</a></div></section></main></body></html>';
    exit;
}

function show_invalid_pdf_range(mixed $handle, int $fileSize): never
{
    if (is_resource($handle)) {
        fclose($handle);
    }
    clear_certificate_download_output();
    http_response_code(416);
    header('Content-Range: bytes */' . $fileSize);
    header('Content-Length: 0');
    header('Content-Type: text/plain; charset=UTF-8');
    exit;
}

$certificateId = strtoupper(trim((string) ($_GET['id'] ?? '')));
register_shutdown_function(static function () use ($certificateId): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        error_log(sprintf(
            'Fatal error in certificate download for %s: %s in %s:%d',
            $certificateId,
            $error['message'],
            $error['file'],
            $error['line']
        ));
        if (!headers_sent()) {
            show_certificate_download_error($certificateId, 'A server error interrupted PDF preparation.');
        }
        clear_certificate_download_output();
    }
});

if (function_exists('set_time_limit') && !set_time_limit(120)) {
    error_log('The PHP host did not allow extending the certificate generation time limit.');
}

if (!preg_match('/\A[A-Z0-9-]{4,24}\z/', $certificateId)) {
    clear_certificate_download_output();
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Enter a valid certificate ID.');
}

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'HEAD'], true)) {
    clear_certificate_download_output();
    http_response_code(405);
    header('Allow: GET, HEAD');
    header('Content-Type: text/plain; charset=UTF-8');
    exit('This download endpoint accepts GET and HEAD requests.');
}

$downloadHandle = false;
$fileSize = 0;
$rangeStart = 0;
$responseSize = 0;
$isPartial = false;
$etag = '';
$compressionEnabled = false;
try {
    $statement = db()->prepare(
        'SELECT c.*, t.template_code, t.orientation, bt.id AS joined_back_template_id,
                ct.type_code AS current_type_code, ct.type_name AS current_type_name, ct.field_schema AS current_field_schema
         FROM certificates c INNER JOIN templates t ON t.id = c.template_id
         LEFT JOIN templates bt ON bt.id = c.back_template_id
         LEFT JOIN certificate_types ct ON ct.id = c.certificate_type_id
         WHERE c.certificate_id = :certificate_id AND c.verification_status = "verified" LIMIT 1'
    );
    $statement->execute(['certificate_id' => $certificateId]);
    $record = $statement->fetch();
    if (!$record) {
        clear_certificate_download_output();
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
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
            ? json_decode((string) $record['customization_data'], true, 512, JSON_THROW_ON_ERROR)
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
    $template['page_width_mm'] = (float) ($template['page_width_mm'] ?? ($orientation === 'portrait' ? 210 : 297));
    $template['page_height_mm'] = (float) ($template['page_height_mm'] ?? ($orientation === 'portrait' ? 297 : 210));
    $backTemplate['orientation'] = $orientation;
    $backTemplate['page_width_mm'] = $template['page_width_mm'];
    $backTemplate['page_height_mm'] = $template['page_height_mm'];
    $record['front_data'] = $frontData;
    $record['back_data'] = $backData;
    $record['certificate_type_code'] = (string) ($typeSnapshot['code'] ?? 'legacy');
    $record['certificate_type_name'] = (string) ($typeSnapshot['name'] ?? 'Certificate');
    $record['front_fields_schema'] = is_array($fieldSchema['front'] ?? null) ? $fieldSchema['front'] : [];
    $record['back_fields_schema'] = is_array($fieldSchema['back'] ?? null) ? $fieldSchema['back'] : [];

    $cachePath = certificate_pdf_cache_path($certificateId, $record, $template, $custom);
    if (is_file($cachePath) && !certificate_pdf_file_is_valid($cachePath) && !unlink($cachePath)) {
        throw new RuntimeException('A damaged cached PDF could not be replaced.');
    }
    if (!is_file($cachePath)) {
        $verifyUrl = absolute_url('verify.php?id=' . rawurlencode($certificateId));
        $html = certificate_pdf_document($template, $record, $custom, $verifyUrl, $orientation, [
            'generation_mode' => $generationMode,
            'back_template' => $backTemplate,
            'back_data' => $backData,
            'back_customization' => $backCustom,
        ]);
        certificate_pdf_store(
            $cachePath,
            certificate_pdf_bytes($html, $orientation, $template['page_width_mm'], $template['page_height_mm'])
        );
    }
    if (!certificate_pdf_file_is_valid($cachePath)) {
        throw new RuntimeException('The saved certificate PDF failed validation.');
    }

    $downloadHandle = fopen($cachePath, 'rb');
    if ($downloadHandle === false) {
        throw new RuntimeException('The saved certificate PDF could not be opened for download.');
    }
    $fileStats = fstat($downloadHandle);
    if (!is_array($fileStats) || !isset($fileStats['size']) || !is_int($fileStats['size'])) {
        throw new RuntimeException('The saved certificate PDF size could not be determined.');
    }
    $fileSize = $fileStats['size'];
    if ($fileSize < 100) {
        throw new RuntimeException('The saved certificate PDF is empty or incomplete.');
    }
    $savedPath = 'storage/certificates/' . basename($cachePath);
    $savePath = db()->prepare('UPDATE certificates SET generated_pdf_path = :path WHERE id = :id');
    $savePath->execute(['path' => $savedPath, 'id' => $record['id']]);

    $etag = '"' . basename($cachePath, '.pdf') . '"';
    if (filter_var(ini_get('zlib.output_compression'), FILTER_VALIDATE_BOOLEAN)) {
        ini_set('zlib.output_compression', '0');
    }
    $compressionEnabled = filter_var(ini_get('zlib.output_compression'), FILTER_VALIDATE_BOOLEAN);
    $rangeHeader = trim((string) ($_SERVER['HTTP_RANGE'] ?? ''));
    if (!$compressionEnabled && $rangeHeader !== '') {
        $ifRange = trim((string) ($_SERVER['HTTP_IF_RANGE'] ?? ''));
        try {
            $range = certificate_pdf_byte_range($rangeHeader, $ifRange, $etag, $fileSize);
        } catch (InvalidArgumentException) {
            show_invalid_pdf_range($downloadHandle, $fileSize);
        }
        if ($range !== null) {
            $rangeStart = $range['start'];
            $responseSize = $range['length'];
            $isPartial = true;
        }
    }
    if (fseek($downloadHandle, $rangeStart) !== 0) {
        throw new RuntimeException('The saved certificate PDF could not be positioned for download.');
    }
    if (!$isPartial) {
        $responseSize = $fileSize;
    }
} catch (PDOException $error) {
    if (is_resource($downloadHandle)) {
        fclose($downloadHandle);
    }
    log_certificate_download_error($certificateId, $error);
    show_certificate_download_error($certificateId, 'The certificate could not be loaded from the database.');
} catch (Throwable $error) {
    if (is_resource($downloadHandle)) {
        fclose($downloadHandle);
    }
    log_certificate_download_error($certificateId, $error);
    show_certificate_download_error($certificateId, 'The print-ready PDF could not be prepared.');
}

$discardedOutput = clear_certificate_download_output();
if ($discardedOutput !== '') {
    error_log('Discarded ' . strlen($discardedOutput) . ' bytes of non-PDF output before certificate download.');
}

http_response_code($isPartial ? 206 : 200);
header('Content-Type: application/pdf');
$recipientName = trim((string) ($record['recipient_name'] ?? ''));
$recipientName = trim(preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', ' ', $recipientName) ?? '');
$utf8Recipient = trim(preg_replace('/[^\p{L}\p{N}]+/u', '_', $recipientName) ?? '', '_');
$fallbackRecipient = trim(preg_replace('/[^A-Za-z0-9]+/', '_', $recipientName) ?? '', '_');
$downloadFilename = ($utf8Recipient !== '' ? $utf8Recipient : 'certificate') . '_certificate.pdf';
$fallbackFilename = ($fallbackRecipient !== '' ? $fallbackRecipient : 'certificate') . '_certificate.pdf';
header(
    'Content-Disposition: attachment; filename="' . $fallbackFilename . '"; filename*=UTF-8\'\''
    . rawurlencode($downloadFilename)
);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0, no-transform');
header('ETag: ' . $etag);
header('X-Accel-Buffering: no');
if (!$compressionEnabled) {
    header('Accept-Ranges: bytes');
    header('Content-Length: ' . $responseSize);
    if ($isPartial) {
        header('Content-Range: bytes ' . $rangeStart . '-' . ($rangeStart + $responseSize - 1) . '/' . $fileSize);
    }
}

if ($method === 'HEAD') {
    fclose($downloadHandle);
    exit;
}

if (function_exists('set_time_limit') && !set_time_limit(0)) {
    error_log('The PHP host did not allow extending the certificate download time limit.');
}
ignore_user_abort(true);
$remaining = $responseSize;
while ($remaining > 0 && !connection_aborted()) {
    $chunk = fread($downloadHandle, min(65536, $remaining));
    if ($chunk === false || $chunk === '') {
        break;
    }
    echo $chunk;
    $remaining -= strlen($chunk);
    flush();
}
fclose($downloadHandle);
if ($remaining !== 0 || connection_aborted()) {
    error_log(sprintf(
        'Certificate PDF stream incomplete for %s: expected %d bytes, sent %d.',
        $certificateId,
        $responseSize,
        $responseSize - $remaining
    ));
}
exit;
