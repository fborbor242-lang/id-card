<?php declare(strict_types=1);

define('APP_ROOT', __DIR__);
require_once APP_ROOT . '/lib/templates.php';
require_once APP_ROOT . '/lib/app.php';
require_once APP_ROOT . '/lib/certificate.php';

$template = template_by_id(1);
if ($template === null) { fwrite(STDERR, "FAIL: template_by_id(1) returned null\n"); exit(1); }

$record = [
    'recipient_name'    => 'John Doe',
    'certificate_title' => 'Certificate of Achievement',
    'course_name'       => 'Advanced Web Development',
    'organization_name' => 'Blaze231 Technologies',
    'director_name'     => 'Jane Smith',
    'description'       => 'In recognition of dedication and excellence.',
    'issue_date'        => date('Y-m-d'),
    'certificate_id'    => 'B231-TEST01',
    'logo_path'         => null,
    'signature_path'    => null,
];

$custom = [
    'background' => '#fffdf7', 'border' => '#b48a3c', 'heading' => '#162744',
    'name'       => '#263750', 'text'   => '#c19a55', 'accent'  => '#c19a55',
    'font'       => 'Georgia', 'font_size' => 15, 'logo_size' => 92,
    'logo_position' => 'center', 'signature_position' => 'center',
];

echo "1. Building PDF document HTML... ";
$html = certificate_pdf_document($template, $record, $custom);
echo "OK (" . strlen($html) . " bytes)\n";

echo "2. Rendering PDF via Dompdf... ";
try {
    $bytes = certificate_pdf_bytes($html, 'landscape');
    echo "OK (" . strlen($bytes) . " bytes)\n";
} catch (Throwable $e) {
    echo "FAIL: " . get_class($e) . ": " . $e->getMessage() . "\n";
    exit(1);
}

echo "3. Validating PDF magic bytes... ";
if (substr($bytes, 0, 5) !== '%PDF-') { echo "FAIL: starts with: " . bin2hex(substr($bytes, 0, 5)) . "\n"; exit(1); }
echo "OK\n";

echo "4. Checking for EOF trailer... ";
if (strpos($bytes, '%%EOF') === false) { echo "FAIL\n"; exit(1); }
echo "OK\n";

echo "5. No HTML leakage inside PDF... ";
if (stripos($bytes, '<html') !== false) { echo "FAIL: HTML found inside output\n"; exit(1); }
echo "OK\n";

file_put_contents(__DIR__ . '/test-output.pdf', $bytes);
echo "6. Written to test-output.pdf (" . strlen($bytes) . " bytes)\n";

echo "\n=== ALL CHECKS PASSED ===\n";
exit(0);
