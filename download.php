<?php
require_once __DIR__ . '/config/config.php';

function log_certificate_download_error(Throwable $error): void
{
    $logPath = APP_ROOT . '/logs/error.log';
    $entry = sprintf(
        "[%s] Certificate download error (%s): %s\n",
        date(DATE_ATOM),
        get_class($error),
        $error->getMessage()
    );

    if (is_dir(dirname($logPath))
        && is_writable(dirname($logPath))
        && (!is_file($logPath) || is_writable($logPath))
        && error_log($entry, 3, $logPath)) {
        return;
    }

    error_log($entry);
}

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
    $custom = $record['customization_data'] ? json_decode($record['customization_data'], true, 512, JSON_THROW_ON_ERROR) : [];
    $pdf = certificate_pdf_document($template, $record, $custom);
    $bytes = certificate_pdf_bytes($pdf, $record['orientation']);
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="blaze231-certificate-' . $certificateId . '.pdf"');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . strlen($bytes));
    header('Cache-Control: private, no-store, max-age=0');
    echo $bytes;
} catch (PDOException $error) {
    log_certificate_download_error($error);
    http_response_code(500);
    exit('Certificate verification is temporarily unavailable.');
} catch (Throwable $error) {
    log_certificate_download_error($error);
    http_response_code(500);
    exit('The certificate PDF could not be generated. Please try again later.');
}
