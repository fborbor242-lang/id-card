<?php
require_once __DIR__ . '/config/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('templates.php'));
    exit;
}

require_csrf();
$templateId = filter_var($_POST['template_id'] ?? null, FILTER_VALIDATE_INT);
$template = $templateId ? template_by_id($templateId) : null;
$mode = ($_POST['mode'] ?? 'quick') === 'custom' ? 'custom' : 'quick';
$savedFiles = [];
try {
    if ($template === null) {
        throw new RuntimeException('Please select a valid certificate template.');
    }
    foreach (['recipient_name', 'certificate_title', 'course_name', 'organization_name', 'director_name'] as $field) {
        if (trim((string) ($_POST[$field] ?? '')) === '') {
            throw new RuntimeException('Complete all required certificate details before generating your PDF.');
        }
    }
    $data = [];
    foreach (['recipient_name', 'certificate_title', 'course_name', 'organization_name', 'director_name'] as $field) {
        $value = trim((string) $_POST[$field]);
        if (mb_strlen($value) > 180) {
            throw new RuntimeException('A certificate field is too long. Please shorten the text and try again.');
        }
        $data[$field] = $value;
    }
    $data['description'] = trim((string) ($_POST['description'] ?? ''));
    if (mb_strlen($data['description']) > 1000) {
        throw new RuntimeException('The description must be 1,000 characters or fewer.');
    }
    $issueDate = (string) ($_POST['issue_date'] ?? '');
    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $issueDate);
    $dateErrors = DateTimeImmutable::getLastErrors();
    if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $issueDate
        || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
        throw new RuntimeException('Enter a valid issue date.');
    }
    $data['issue_date'] = $issueDate;

    $custom = [];
    if ($mode === 'custom') {
        foreach (['background', 'border', 'heading', 'name', 'text', 'accent'] as $color) {
            $value = (string) ($_POST['custom_' . $color] ?? '');
            if (!preg_match('/\A#[0-9a-fA-F]{6}\z/', $value)) {
                throw new RuntimeException('Choose valid six-digit hex colors for the design.');
            }
            $custom[$color] = $value;
        }
        $custom['font'] = (string) ($_POST['custom_font'] ?? 'Georgia');
        $custom['font_size'] = (int) ($_POST['custom_font_size'] ?? 15);
        $custom['logo_size'] = (int) ($_POST['custom_logo_size'] ?? 92);
        $custom['logo_position'] = (string) ($_POST['custom_logo_position'] ?? 'center');
        $custom['signature_position'] = (string) ($_POST['custom_signature_position'] ?? 'center');
        if (!in_array($custom['font'], ['Georgia', 'Arial', 'Times New Roman', 'Trebuchet MS', 'Palatino Linotype'], true)
            || $custom['font_size'] < 12 || $custom['font_size'] > 22
            || $custom['logo_size'] < 48 || $custom['logo_size'] > 150
            || !in_array($custom['logo_position'], ['left', 'center', 'right'], true)
            || !in_array($custom['signature_position'], ['left', 'center', 'right'], true)) {
            throw new RuntimeException('One or more design settings are invalid. Please review your customizations.');
        }
    }

    $data['certificate_id'] = strtoupper(trim((string) ($_POST['certificate_id'] ?? '')));
    if ($data['certificate_id'] !== '' && !preg_match('/\A[A-Z0-9-]{4,24}\z/', $data['certificate_id'])) {
        throw new RuntimeException('Certificate IDs must contain 4–24 letters, numbers, or hyphens.');
    }
    if ($data['certificate_id'] === '') {
        $data['certificate_id'] = 'B231-' . strtoupper(bin2hex(random_bytes(5)));
    }
    if (!is_file(APP_ROOT . '/vendor/autoload.php')) {
        throw new RuntimeException('PDF generation is not installed yet. Run "composer install" in the project folder, then try again.');
    }

    $data['logo_path'] = upload_image('logo', 'logos');
    if ($data['logo_path'] !== null) $savedFiles[] = $data['logo_path'];
    $data['signature_path'] = upload_image('signature', 'signatures');
    if ($data['signature_path'] !== null) $savedFiles[] = $data['signature_path'];

    $pdo = db();
    $lookup = $pdo->prepare('SELECT id FROM templates WHERE template_code = :code AND is_active = 1');
    $lookup->execute(['code' => $template['code']]);
    $templateRecord = $lookup->fetch();
    if (!$templateRecord) {
        throw new RuntimeException('This template is currently unavailable. Please choose another design.');
    }
    $statement = $pdo->prepare(
        'INSERT INTO certificates
            (certificate_id, recipient_name, certificate_title, course_name, organization_name, description,
             issue_date, director_name, template_id, logo_path, signature_path, customization_data)
         VALUES
            (:certificate_id, :recipient_name, :certificate_title, :course_name, :organization_name, :description,
             :issue_date, :director_name, :template_id, :logo_path, :signature_path, :customization_data)'
    );
    $statement->execute([
        'certificate_id' => $data['certificate_id'],
        'recipient_name' => $data['recipient_name'],
        'certificate_title' => $data['certificate_title'],
        'course_name' => $data['course_name'],
        'organization_name' => $data['organization_name'],
        'description' => $data['description'],
        'issue_date' => $data['issue_date'],
        'director_name' => $data['director_name'],
        'template_id' => $templateRecord['id'],
        'logo_path' => $data['logo_path'],
        'signature_path' => $data['signature_path'],
        'customization_data' => $custom === [] ? null : json_encode($custom, JSON_THROW_ON_ERROR),
    ]);

    header('Location: ' . url('certificate.php?id=' . rawurlencode($data['certificate_id'])));
    exit;
} catch (PDOException $error) {
    foreach ($savedFiles as $savedFile) {
        $path = APP_ROOT . '/' . $savedFile;
        if (is_file($path)) unlink($path);
    }
    if ((string) $error->getCode() === '23000') {
        flash('error', 'That certificate ID is already in use. Choose another ID or leave it blank to generate one.');
        header('Location: ' . url('create.php?template=' . (int) $templateId . '&mode=' . rawurlencode($mode)));
        exit;
    }
    error_log('Certificate database error: ' . $error->getMessage());
    http_response_code(500);
    exit('The certificate could not be saved because of a database error. Please check the database setup and try again.');
} catch (RuntimeException $error) {
    foreach ($savedFiles as $savedFile) {
        $path = APP_ROOT . '/' . $savedFile;
        if (is_file($path)) unlink($path);
    }
    flash('error', $error->getMessage());
    header('Location: ' . url('create.php?template=' . (int) $templateId . '&mode=' . rawurlencode($mode)));
    exit;
}
