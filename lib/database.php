<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    seed_templates($pdo);
    return $pdo;
}

function seed_templates(PDO $pdo): void
{
    static $seeded = false;
    if ($seeded) {
        return;
    }

    $statement = $pdo->prepare(
        'INSERT IGNORE INTO templates
            (template_code, template_name, category, orientation, template_file, thumbnail, page_width_mm, page_height_mm)
         VALUES (:code, :name, :category, :orientation, :file, :thumbnail, :width, :height)'
    );
    foreach (certificate_templates() as $template) {
        $statement->execute([
            'code' => $template['code'],
            'name' => $template['name'],
            'category' => $template['category'],
            'orientation' => $template['orientation'],
            'file' => $template['code'],
            'thumbnail' => '',
            'width' => $template['orientation'] === 'portrait' ? 210 : 297,
            'height' => $template['orientation'] === 'portrait' ? 297 : 210,
        ]);
    }
    $seeded = true;
}
