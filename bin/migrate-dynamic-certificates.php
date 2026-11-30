<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

function migration_column_exists(PDO $pdo, string $table, string $column): bool
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column'
    );
    $statement->execute(['table' => $table, 'column' => $column]);
    return (int) $statement->fetchColumn() > 0;
}

function migration_ensure_column(PDO $pdo, string $table, string $column, string $definition): bool
{
    if (migration_column_exists($pdo, $table, $column)) {
        return false;
    }

    $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    return true;
}

function migration_ensure_foreign_key(PDO $pdo, string $table, string $name, string $definition): void
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
         WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = :table
           AND CONSTRAINT_NAME = :name AND CONSTRAINT_TYPE = "FOREIGN KEY"'
    );
    $statement->execute(['table' => $table, 'name' => $name]);
    if ((int) $statement->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE `$table` ADD CONSTRAINT `$name` $definition");
    }
}

function migration_field(string $key, string $label, string $type = 'text', bool $required = false, bool $enabled = true): array
{
    return [
        'key' => $key,
        'label' => $label,
        'type' => $type,
        'required' => $required,
        'enabled' => $enabled,
        'max_length' => $type === 'textarea' ? 2000 : 180,
    ];
}

function migration_default_field_schema(string $typeCode): array
{
    $front = [];
    $back = [
        migration_field('organization_address', 'Organization address', 'textarea', false, false),
        migration_field('organization_email', 'Organization email', 'email', false, false),
        migration_field('organization_website', 'Organization website', 'url', false, false),
        migration_field('organization_phone', 'Organization phone', 'phone', false, false),
        migration_field('detailed_description', 'Detailed description', 'textarea', false, false),
        migration_field('skills_acquired', 'Skills acquired', 'textarea', false, false),
        migration_field('learning_outcomes', 'Learning outcomes', 'textarea', false, false),
        migration_field('course_duration', 'Course duration', 'text', false, false),
        migration_field('training_period', 'Training period', 'text', false, false),
        migration_field('total_training_hours', 'Total training hours', 'text', false, false),
        migration_field('additional_signatory', 'Additional signatory name', 'text', false, false),
        migration_field('additional_signatory_position', 'Additional signatory position', 'text', false, false),
        migration_field('accreditation_number', 'Accreditation number', 'text', false, false),
        migration_field('official_stamp', 'Official stamp or seal', 'image', false, false),
        migration_field('terms_conditions', 'Terms and conditions', 'textarea', false, false),
        migration_field('additional_remarks', 'Additional remarks', 'textarea', false, false),
        migration_field('official_statement', 'Official statement', 'textarea', false, false),
        migration_field('copyright_notice', 'Copyright notice', 'text', false, false),
    ];

    if ($typeCode === 'wedding-certificate') {
        $front = [
            migration_field('bride_full_name', "Bride's full name", 'text', true),
            migration_field('groom_full_name', "Groom's full name", 'text', true),
            migration_field('marriage_date', 'Date of marriage', 'date', true),
            migration_field('marriage_place', 'Place of marriage', 'text', true),
            migration_field('registration_number', 'Marriage registration number', 'text', false),
            migration_field('officiating_officer', 'Officiating minister or authorized officer', 'text', true),
            migration_field('officiating_signature', 'Officiating officer signature image', 'image', false),
            migration_field('official_stamp', 'Official stamp or seal', 'image', false),
        ];
        $back = [
            migration_field('marriage_declaration', 'Marriage declaration or official statement', 'textarea'),
            migration_field('additional_marriage_details', 'Additional marriage details', 'textarea'),
            migration_field('witness_1_name', 'Witness 1 full name', 'text'),
            migration_field('witness_1_signature', 'Witness 1 signature image', 'image'),
            migration_field('witness_2_name', 'Witness 2 full name', 'text'),
            migration_field('witness_2_signature', 'Witness 2 signature image', 'image'),
            migration_field('officiating_officer_name', "Officiating officer's name", 'text'),
            migration_field('officiating_officer_position', "Officiating officer's position", 'text'),
            migration_field('registration_authorization_details', 'Registration or authorization details', 'textarea'),
            migration_field('additional_remarks', 'Additional remarks', 'textarea'),
            migration_field('official_organization_information', 'Official organization information', 'textarea'),
            migration_field('official_stamp', 'Official stamp or seal', 'image'),
        ];
    }

    return ['front' => $front, 'back' => $back];
}

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME),
        DB_USER,
        DB_PASSWORD,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );

    $widthAdded = migration_ensure_column($pdo, 'templates', 'page_width_mm', 'DECIMAL(6,2) NOT NULL DEFAULT 297.00');
    $heightAdded = migration_ensure_column($pdo, 'templates', 'page_height_mm', 'DECIMAL(6,2) NOT NULL DEFAULT 210.00');
    migration_ensure_column($pdo, 'templates', 'front_design', 'JSON NULL');
    migration_ensure_column($pdo, 'templates', 'back_design', 'JSON NULL');
    migration_ensure_column($pdo, 'templates', 'is_custom', 'TINYINT(1) NOT NULL DEFAULT 0');
    migration_ensure_column($pdo, 'templates', 'duplicate_of', 'INT UNSIGNED NULL');
    if ($widthAdded || $heightAdded) {
        $pdo->exec(
            "UPDATE templates SET page_width_mm = 210.00, page_height_mm = 297.00
             WHERE orientation = 'portrait'"
        );
    }
    migration_ensure_foreign_key(
        $pdo,
        'templates',
        'fk_templates_duplicate',
        'FOREIGN KEY (duplicate_of) REFERENCES templates (id) ON DELETE SET NULL'
    );
    seed_templates($pdo);

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS certificate_types (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            type_code VARCHAR(64) NOT NULL,
            type_name VARCHAR(120) NOT NULL,
            field_schema JSON NOT NULL,
            default_front_template_id INT UNSIGNED NULL,
            default_back_template_id INT UNSIGNED NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_certificate_types_code (type_code),
            KEY idx_certificate_types_active (is_active),
            CONSTRAINT fk_certificate_types_front_template FOREIGN KEY (default_front_template_id)
                REFERENCES templates (id) ON DELETE SET NULL,
            CONSTRAINT fk_certificate_types_back_template FOREIGN KEY (default_back_template_id)
                REFERENCES templates (id) ON DELETE SET NULL
        ) ENGINE=InnoDB"
    );

    migration_ensure_column($pdo, 'certificates', 'back_template_id', 'INT UNSIGNED NULL');
    migration_ensure_column($pdo, 'certificates', 'certificate_type_id', 'INT UNSIGNED NULL');
    migration_ensure_column($pdo, 'certificates', 'front_data', 'JSON NULL');
    migration_ensure_column($pdo, 'certificates', 'back_data', 'JSON NULL');
    migration_ensure_column($pdo, 'certificates', 'generation_mode', "ENUM('front_only','front_and_back') NOT NULL DEFAULT 'front_only'");
    migration_ensure_column($pdo, 'certificates', 'design_snapshot', 'JSON NULL');
    migration_ensure_column($pdo, 'certificates', 'generated_pdf_path', 'VARCHAR(255) NULL');
    migration_ensure_foreign_key(
        $pdo,
        'certificates',
        'fk_certificates_back_template',
        'FOREIGN KEY (back_template_id) REFERENCES templates (id) ON DELETE SET NULL'
    );
    migration_ensure_foreign_key(
        $pdo,
        'certificates',
        'fk_certificates_type',
        'FOREIGN KEY (certificate_type_id) REFERENCES certificate_types (id) ON DELETE SET NULL'
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS certificate_palettes (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            palette_name VARCHAR(100) NOT NULL,
            palette_data JSON NOT NULL,
            created_by INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_certificate_palettes_name (palette_name),
            CONSTRAINT fk_certificate_palettes_user FOREIGN KEY (created_by)
                REFERENCES users (id) ON DELETE SET NULL
        ) ENGINE=InnoDB"
    );

    $typeNames = [
        'achievement' => 'Certificate of Achievement',
        'participation' => 'Certificate of Participation',
        'completion' => 'Certificate of Completion',
        'appreciation' => 'Certificate of Appreciation',
        'training' => 'Certificate of Training',
        'excellence' => 'Certificate of Excellence',
        'membership' => 'Certificate of Membership',
        'recognition' => 'Certificate of Recognition',
        'wedding-certificate' => 'Wedding Certificate',
        'award' => 'Certificate of Award',
        'graduation' => 'Certificate of Graduation',
        'custom-certificate' => 'Custom Certificate',
    ];
    $insertType = $pdo->prepare(
        'INSERT IGNORE INTO certificate_types (type_code, type_name, field_schema)
         VALUES (:code, :name, :schema)'
    );
    foreach ($typeNames as $typeCode => $typeName) {
        $insertType->execute([
            'code' => $typeCode,
            'name' => $typeName,
            'schema' => json_encode(migration_default_field_schema($typeCode), JSON_THROW_ON_ERROR),
        ]);
    }

    $defaultTemplates = [
        'achievement' => 'template-01',
        'participation' => 'template-44',
        'completion' => 'template-32',
        'appreciation' => 'template-41',
        'training' => 'template-33',
        'excellence' => 'template-38',
        'membership' => 'template-49',
        'recognition' => 'template-45',
        'wedding-certificate' => 'template-51',
        'award' => 'template-43',
        'graduation' => 'template-31',
        'custom-certificate' => 'template-01',
    ];
    $findTemplate = $pdo->prepare('SELECT id FROM templates WHERE template_code = :code LIMIT 1');
    $setDefaults = $pdo->prepare(
        'UPDATE certificate_types SET default_front_template_id = COALESCE(default_front_template_id, :front_id),
                                      default_back_template_id = COALESCE(default_back_template_id, :back_id)
         WHERE type_code = :type_code'
    );
    foreach ($defaultTemplates as $typeCode => $templateCode) {
        $findTemplate->execute(['code' => $templateCode]);
        $templateId = $findTemplate->fetchColumn();
        if ($templateId !== false) {
            $setDefaults->execute([
                'front_id' => $templateId,
                'back_id' => $templateId,
                'type_code' => $typeCode,
            ]);
        }
    }

    $pdo->beginTransaction();
    $legacy = $pdo->query(
        'SELECT c.id, c.customization_data, t.template_code, t.orientation, t.page_width_mm, t.page_height_mm
         FROM certificates c INNER JOIN templates t ON t.id = c.template_id
         WHERE c.design_snapshot IS NULL'
    )->fetchAll();
    $updateSnapshot = $pdo->prepare(
        'UPDATE certificates SET design_snapshot = :snapshot WHERE id = :id AND design_snapshot IS NULL'
    );
    $backfilled = 0;
    foreach ($legacy as $record) {
        if (!preg_match('/\Atemplate-(\d+)\z/', (string) $record['template_code'], $match)) {
            continue;
        }
        $template = template_by_id((int) $match[1]);
        if ($template === null) {
            continue;
        }
        $template['orientation'] = (string) $record['orientation'];
        $template['page_width_mm'] = (float) $record['page_width_mm'];
        $template['page_height_mm'] = (float) $record['page_height_mm'];
        $frontCustomization = $record['customization_data']
            ? json_decode((string) $record['customization_data'], true)
            : [];
        if (!is_array($frontCustomization)) {
            $frontCustomization = [];
        }
        $snapshot = [
            'version' => 1,
            'type' => ['id' => null, 'code' => 'legacy', 'name' => 'Certificate'],
            'front_template' => $template,
            'back_template' => $template,
            'front_customization' => $frontCustomization,
            'back_customization' => [],
            'front_data' => [],
            'back_data' => [],
            'generation_mode' => 'front_only',
        ];
        $updateSnapshot->execute([
            'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
            'id' => $record['id'],
        ]);
        $backfilled += $updateSnapshot->rowCount();
    }
    $pdo->commit();

    echo sprintf(
        "Dynamic certificate migration complete. Added designs for 12 certificate types; preserved and snapshotted %d existing certificate records.\n",
        $backfilled
    );
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Dynamic certificate migration failed: ' . $error->getMessage());
    fwrite(STDERR, 'Migration failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
