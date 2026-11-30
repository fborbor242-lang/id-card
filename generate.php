<?php
require_once __DIR__ . '/config/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('templates.php'));
    exit;
}

require_csrf();

function nested_upload_file(string $field, string $key): ?array
{
    $files = $_FILES[$field] ?? null;
    if (!is_array($files) || !isset($files['error'][$key])) {
        return null;
    }

    return [
        'name' => $files['name'][$key] ?? '',
        'type' => $files['type'][$key] ?? '',
        'tmp_name' => $files['tmp_name'][$key] ?? '',
        'error' => (int) $files['error'][$key],
        'size' => (int) ($files['size'][$key] ?? 0),
    ];
}

function collect_certificate_side_fields(
    array $schema,
    string $side,
    array $submitted,
    array &$savedFiles,
    bool $enforceRequired = true
): array {
    $values = [];
    foreach ($schema as $field) {
        if (!is_array($field) || empty($field['enabled'])) {
            continue;
        }
        $key = (string) ($field['key'] ?? '');
        $label = (string) ($field['label'] ?? 'Certificate field');
        $required = !empty($field['required']);
        if (($field['type'] ?? '') === 'image') {
            $file = nested_upload_file($side . '_files', $key);
            if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
                if ($required && $enforceRequired) {
                    throw new RuntimeException('Upload the required image for ' . $label . '.');
                }
                continue;
            }
            $directory = str_contains($key, 'stamp') || str_contains($key, 'seal') ? 'stamps' : 'witnesses';
            $path = upload_image_file($file, $directory);
            $values[$key] = $path;
            $savedFiles[] = $path;
            continue;
        }

        $value = trim((string) ($submitted[$key] ?? ''));
        $maxLength = (int) ($field['max_length'] ?? 180);
        if ($required && $enforceRequired && $value === '') {
            throw new RuntimeException('Complete the required field: ' . $label . '.');
        }
        if (mb_strlen($value) > $maxLength) {
            throw new RuntimeException($label . ' must be ' . $maxLength . ' characters or fewer.');
        }
        if ($value !== '' && ($field['type'] ?? '') === 'date') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            $errors = DateTimeImmutable::getLastErrors();
            if ($date === false || $date->format('Y-m-d') !== $value
                || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
                throw new RuntimeException('Enter a valid date for ' . $label . '.');
            }
        } elseif ($value !== '' && ($field['type'] ?? '') === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Enter a valid email address for ' . $label . '.');
        } elseif ($value !== '' && ($field['type'] ?? '') === 'url' && filter_var($value, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException('Enter a valid web address for ' . $label . '.');
        }
        if ($value !== '') {
            $values[$key] = $value;
        }
    }

    return $values;
}

$savedFiles = [];
try {
    $typeId = filter_var($_POST['certificate_type_id'] ?? null, FILTER_VALIDATE_INT);
    $templateId = filter_var($_POST['template_id'] ?? null, FILTER_VALIDATE_INT);
    $backTemplateId = filter_var($_POST['back_template_id'] ?? null, FILTER_VALIDATE_INT);
    $type = $typeId ? certificate_type_by_id($typeId) : null;
    $template = $templateId ? certificate_template_by_id($templateId) : null;
    $backTemplate = $backTemplateId ? certificate_template_by_id($backTemplateId) : null;
    $generationMode = (string) ($_POST['generation_mode'] ?? '');
    if (!in_array($generationMode, ['front_only', 'front_and_back'], true)) {
        throw new RuntimeException('Choose whether to generate the front only or both certificate sides.');
    }
    if ($type === null || $template === null || ($generationMode === 'front_and_back' && $backTemplate === null)) {
        throw new RuntimeException('Choose an active certificate type and valid front and back templates.');
    }
    $schema = validate_certificate_field_schema($type['field_schema']);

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

    $frontData = collect_certificate_side_fields($schema['front'], 'front', is_array($_POST['front_fields'] ?? null) ? $_POST['front_fields'] : [], $savedFiles);
    $backData = collect_certificate_side_fields(
        $schema['back'],
        'back',
        is_array($_POST['back_fields'] ?? null) ? $_POST['back_fields'] : [],
        $savedFiles,
        $generationMode === 'front_and_back'
    );
    $frontDesign = validate_certificate_design_input($_POST['front_design'] ?? [], $template);
    $backDesign = validate_certificate_design_input($_POST['back_design'] ?? [], $backTemplate ?? $template, 'back');

    $data['certificate_id'] = strtoupper(trim((string) ($_POST['certificate_id'] ?? '')));
    if ($data['certificate_id'] !== '' && !preg_match('/\A[A-Z0-9-]{4,24}\z/', $data['certificate_id'])) {
        throw new RuntimeException('Certificate IDs must contain 4–24 letters, numbers, or hyphens.');
    }
    if ($data['certificate_id'] === '') {
        $data['certificate_id'] = 'B231-' . strtoupper(bin2hex(random_bytes(5)));
    }
    if (!is_file(APP_ROOT . '/vendor/autoload.php')) {
        throw new RuntimeException('PDF generation is not installed yet. Upload the vendor folder and try again.');
    }

    $data['logo_path'] = upload_image('logo', 'logos');
    if ($data['logo_path'] !== null) {
        $savedFiles[] = $data['logo_path'];
    }
    $data['signature_path'] = upload_image('signature', 'signatures');
    if ($data['signature_path'] !== null) {
        $savedFiles[] = $data['signature_path'];
    }
    $data['front_data'] = $frontData;
    $data['front_fields_schema'] = $schema['front'];
    $data['back_fields_schema'] = $schema['back'];
    $data['certificate_type_code'] = $type['type_code'];
    $data['certificate_type_name'] = $type['type_name'];

    $template['page_width_mm'] = (float) $template['page_width_mm'];
    $template['page_height_mm'] = (float) $template['page_height_mm'];
    $backTemplate = $backTemplate ?? $template;
    $backTemplate['orientation'] = $template['orientation'];
    $backTemplate['page_width_mm'] = $template['page_width_mm'];
    $backTemplate['page_height_mm'] = $template['page_height_mm'];
    $designSnapshot = [
        'version' => 1,
        'type' => ['id' => $type['id'], 'code' => $type['type_code'], 'name' => $type['type_name']],
        'field_schema' => $schema,
        'front_template' => $template,
        'back_template' => $backTemplate,
        'front_customization' => $frontDesign,
        'back_customization' => $backDesign,
        'front_data' => $frontData,
        'back_data' => $backData,
        'generation_mode' => $generationMode,
    ];

    $statement = db()->prepare(
        'INSERT INTO certificates
            (certificate_id, recipient_name, certificate_title, course_name, organization_name, description,
             issue_date, director_name, template_id, back_template_id, certificate_type_id, logo_path, signature_path,
             customization_data, front_data, back_data, generation_mode, design_snapshot)
         VALUES
            (:certificate_id, :recipient_name, :certificate_title, :course_name, :organization_name, :description,
             :issue_date, :director_name, :template_id, :back_template_id, :certificate_type_id, :logo_path, :signature_path,
             :customization_data, :front_data, :back_data, :generation_mode, :design_snapshot)'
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
        'template_id' => $template['id'],
        'back_template_id' => $backTemplate['id'],
        'certificate_type_id' => $type['id'],
        'logo_path' => $data['logo_path'],
        'signature_path' => $data['signature_path'],
        'customization_data' => json_encode($frontDesign, JSON_THROW_ON_ERROR),
        'front_data' => json_encode($frontData, JSON_THROW_ON_ERROR),
        'back_data' => json_encode($backData, JSON_THROW_ON_ERROR),
        'generation_mode' => $generationMode,
        'design_snapshot' => json_encode($designSnapshot, JSON_THROW_ON_ERROR),
    ]);

    header('Location: ' . url('certificate.php?id=' . rawurlencode($data['certificate_id'])));
    exit;
} catch (PDOException $error) {
    foreach ($savedFiles as $savedFile) {
        $path = APP_ROOT . '/' . $savedFile;
        if (is_file($path) && !unlink($path)) {
            error_log('Could not remove an uploaded image after a failed certificate save.');
        }
    }
    if ((string) $error->getCode() === '23000') {
        flash('error', 'That certificate ID is already in use. Choose another ID or leave it blank to generate one.');
        header('Location: ' . url('create.php?template=' . (int) ($_POST['template_id'] ?? 0) . '&type_id=' . (int) ($_POST['certificate_type_id'] ?? 0) . '&mode=' . rawurlencode((string) ($_POST['mode'] ?? 'custom')) . '&step=2'));
        exit;
    }
    error_log('Certificate database error: ' . $error->getMessage());
    http_response_code(500);
    exit('The certificate could not be saved because of a database error. Please check the database setup and try again.');
} catch (InvalidArgumentException | RuntimeException | JsonException $error) {
    foreach ($savedFiles as $savedFile) {
        $path = APP_ROOT . '/' . $savedFile;
        if (is_file($path) && !unlink($path)) {
            error_log('Could not remove an uploaded image after certificate validation failed.');
        }
    }
    flash('error', $error->getMessage());
    header('Location: ' . url('create.php?template=' . (int) ($_POST['template_id'] ?? 0) . '&type_id=' . (int) ($_POST['certificate_type_id'] ?? 0) . '&mode=' . rawurlencode((string) ($_POST['mode'] ?? 'custom')) . '&step=2'));
    exit;
}
