<?php
declare(strict_types=1);

function decode_design_json(?string $json, string $description): array
{
    if ($json === null || $json === '') {
        return [];
    }

    $value = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($value)) {
        throw new RuntimeException('The saved ' . $description . ' is invalid.');
    }

    return $value;
}

function certificate_template_from_record(array $record): array
{
    $templateCode = (string) ($record['template_code'] ?? '');
    $frontDesign = decode_design_json($record['front_design'] ?? null, 'front template design');
    $backDesign = decode_design_json($record['back_design'] ?? null, 'back template design');
    $template = template_by_code($templateCode) ?? template_by_id(1);
    if ($template === null) {
        throw new RuntimeException('The base certificate template is unavailable.');
    }
    if ($frontDesign !== []) {
        $template = array_replace_recursive($template, $frontDesign);
    }

    $template['id'] = (int) $record['id'];
    $template['code'] = $templateCode;
    $template['name'] = (string) $record['template_name'];
    $template['category'] = (string) $record['category'];
    $template['orientation'] = (string) $record['orientation'];
    $template['page_width_mm'] = (float) ($record['page_width_mm'] ?? ($template['orientation'] === 'portrait' ? 210 : 297));
    $template['page_height_mm'] = (float) ($record['page_height_mm'] ?? ($template['orientation'] === 'portrait' ? 297 : 210));
    $template['front_design'] = $frontDesign;
    $template['back_design'] = $backDesign;
    $template['is_active'] = (bool) ($record['is_active'] ?? true);
    $template['is_custom'] = (bool) ($record['is_custom'] ?? false);

    return $template;
}

function certificate_template_by_id(int $id, bool $activeOnly = true): ?array
{
    if ($id < 1) {
        return null;
    }

    $statement = db()->prepare(
        'SELECT id, template_code, template_name, category, orientation, is_active, front_design, back_design,
                page_width_mm, page_height_mm, is_custom
         FROM templates WHERE id = :id' . ($activeOnly ? ' AND is_active = 1' : '') . ' LIMIT 1'
    );
    $statement->execute(['id' => $id]);
    $record = $statement->fetch();
    return $record ? certificate_template_from_record($record) : null;
}

function certificate_template_options(bool $activeOnly = true): array
{
    $statement = db()->query(
        'SELECT id, template_code, template_name, category, orientation, is_active, front_design, back_design,
                page_width_mm, page_height_mm, is_custom
         FROM templates' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY category, template_name'
    );
    return array_map('certificate_template_from_record', $statement->fetchAll());
}

function certificate_type_by_id(int $id, bool $activeOnly = true): ?array
{
    if ($id < 1) {
        return null;
    }
    $statement = db()->prepare(
        'SELECT id, type_code, type_name, field_schema, default_front_template_id, default_back_template_id, is_active
         FROM certificate_types WHERE id = :id' . ($activeOnly ? ' AND is_active = 1' : '') . ' LIMIT 1'
    );
    $statement->execute(['id' => $id]);
    $type = $statement->fetch();
    if (!$type) {
        return null;
    }
    $type['id'] = (int) $type['id'];
    $type['default_front_template_id'] = $type['default_front_template_id'] !== null ? (int) $type['default_front_template_id'] : null;
    $type['default_back_template_id'] = $type['default_back_template_id'] !== null ? (int) $type['default_back_template_id'] : null;
    $type['field_schema'] = decode_design_json((string) $type['field_schema'], 'certificate type fields');
    return $type;
}

function certificate_type_options(bool $activeOnly = true): array
{
    $statement = db()->query(
        'SELECT id, type_code, type_name, field_schema, default_front_template_id, default_back_template_id, is_active
         FROM certificate_types' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY type_name'
    );
    $types = [];
    foreach ($statement->fetchAll() as $type) {
        $type['id'] = (int) $type['id'];
        $type['default_front_template_id'] = $type['default_front_template_id'] !== null ? (int) $type['default_front_template_id'] : null;
        $type['default_back_template_id'] = $type['default_back_template_id'] !== null ? (int) $type['default_back_template_id'] : null;
        $type['field_schema'] = decode_design_json((string) $type['field_schema'], 'certificate type fields');
        $types[] = $type;
    }
    return $types;
}

function validate_certificate_field_schema(mixed $schema): array
{
    if (!is_array($schema) || !isset($schema['front'], $schema['back'])
        || !is_array($schema['front']) || !is_array($schema['back'])) {
        throw new InvalidArgumentException('Field settings must contain front and back field lists.');
    }

    $allowedTypes = ['text', 'textarea', 'date', 'email', 'url', 'phone', 'image'];
    $clean = ['front' => [], 'back' => []];
    foreach (['front', 'back'] as $side) {
        if (count($schema[$side]) > 32) {
            throw new InvalidArgumentException('Each certificate side can have at most 32 configurable fields.');
        }
        $seen = [];
        foreach ($schema[$side] as $field) {
            if (!is_array($field)) {
                throw new InvalidArgumentException('Every configurable field must be an object.');
            }
            $key = (string) ($field['key'] ?? '');
            $label = trim((string) ($field['label'] ?? ''));
            $type = (string) ($field['type'] ?? 'text');
            $maxLength = filter_var($field['max_length'] ?? 180, FILTER_VALIDATE_INT);
            if (!preg_match('/\A[a-z][a-z0-9_]{1,39}\z/', $key) || isset($seen[$key])
                || $label === '' || mb_strlen($label) > 80 || !in_array($type, $allowedTypes, true)
                || $maxLength === false || $maxLength < 1 || $maxLength > 4000) {
                throw new InvalidArgumentException('A configurable field has an invalid key, label, type, or length.');
            }
            $seen[$key] = true;
            $clean[$side][] = [
                'key' => $key,
                'label' => $label,
                'type' => $type,
                'required' => !empty($field['required']),
                'enabled' => !array_key_exists('enabled', $field) || !empty($field['enabled']),
                'max_length' => $maxLength,
            ];
        }
    }
    return $clean;
}

function certificate_valid_css_color(string $value): bool
{
    return preg_match('/\A(?:#[0-9a-fA-F]{3,4}|#[0-9a-fA-F]{6}|#[0-9a-fA-F]{8}|transparent|[a-zA-Z]{3,24}|rgba?\([0-9.% ,\/+-]+\)|hsla?\([0-9.% ,\/+-]+\))\z/', trim($value)) === 1;
}

function certificate_valid_gradient(string $value): bool
{
    if ($value === '') {
        return true;
    }
    return preg_match(
        '/\Alinear-gradient\(\s*(?:(?:to\s+(?:left|right|top|bottom)(?:\s+(?:left|right|top|bottom))?)|[-+]?\d{1,3}(?:\.\d+)?deg)?\s*,\s*(?:(?:#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})|[a-zA-Z]{3,24}|rgba?\([0-9.% ,\/+-]+\)|hsla?\([0-9.% ,\/+-]+\))(?:\s+\d{1,3}(?:\.\d+)?%)?)(?:\s*,\s*(?:(?:#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})|[a-zA-Z]{3,24}|rgba?\([0-9.% ,\/+-]+\)|hsla?\([0-9.% ,\/+-]+\))(?:\s+\d{1,3}(?:\.\d+)?%)?))*\s*\)\z/i',
        trim($value)
    ) === 1;
}

function certificate_default_design(array $template): array
{
    $colors = $template['colors'] ?? [];
    $fallback = [
        'page_background' => $colors['background'] ?? '#fffdf7',
        'background' => $colors['background'] ?? '#fffdf7',
        'border' => $colors['border'] ?? '#b48a3c',
        'header' => $colors['heading'] ?? '#162744',
        'footer' => $colors['text'] ?? '#263750',
        'title' => $colors['heading'] ?? '#162744',
        'name' => $colors['name'] ?? '#162744',
        'body' => $colors['text'] ?? '#263750',
        'section_heading' => $colors['heading'] ?? '#162744',
        'divider' => $colors['accent'] ?? '#c19a55',
        'pattern' => $colors['accent'] ?? '#c19a55',
        'signature_label' => $colors['border'] ?? '#b48a3c',
        'organization' => $colors['heading'] ?? '#162744',
    ];
    $saved = $template['front_design'] ?? [];
    $savedColors = is_array($saved['colors'] ?? null) ? $saved['colors'] : [];
    $colors = array_replace($fallback, $savedColors);
    foreach ($colors as $color) {
        if (!is_string($color) || !certificate_valid_css_color($color)) {
            throw new RuntimeException('The saved template contains an invalid color.');
        }
    }

    $design = [
        'colors' => $colors,
        'background_gradient' => (string) ($saved['background_gradient'] ?? ''),
        'border_gradient' => (string) ($saved['border_gradient'] ?? ''),
        'font' => (string) ($saved['font'] ?? $template['font'] ?? 'Georgia'),
        'font_size' => (int) ($saved['font_size'] ?? 15),
        'title_size' => (int) ($saved['title_size'] ?? 31),
        'name_size' => (int) ($saved['name_size'] ?? 40),
        'logo_size' => (int) ($saved['logo_size'] ?? 92),
        'stamp_size' => (int) ($saved['stamp_size'] ?? 72),
        'logo_position' => (string) ($saved['logo_position'] ?? 'center'),
        'signature_position' => (string) ($saved['signature_position'] ?? 'center'),
        'text_align' => (string) ($saved['text_align'] ?? 'center'),
        'layout' => (string) ($saved['layout'] ?? $template['layout'] ?? 'centered'),
        'style_family' => (string) ($saved['style_family'] ?? $template['style_family'] ?? 'classic'),
        'frame' => (string) ($saved['frame'] ?? $template['frame'] ?? 'double'),
        'ornament' => (string) ($saved['ornament'] ?? $template['ornament'] ?? 'stars'),
    ];
    $fontList = ['Georgia', 'Arial', 'Times New Roman', 'Trebuchet MS', 'Palatino Linotype', 'Courier New', 'Verdana', 'Garamond', 'Cambria', 'Helvetica'];
    $layoutList = ['centered', 'sidebar', 'top-band', 'split', 'arch', 'corners', 'seal', 'diagonal', 'editorial', 'double'];
    $styleList = ['classic', 'modern', 'luxury', 'academic', 'recognition', 'wedding'];
    if (!in_array($design['font'], $fontList, true)
        || !in_array($design['layout'], $layoutList, true)
        || !in_array($design['style_family'], $styleList, true)
        || !in_array($design['frame'], ['double', 'corners', 'stripe', 'inset', 'minimal'], true)
        || !in_array($design['ornament'], ['laurel', 'rays', 'rosette', 'diamond', 'stars', 'ribbon', 'arch', 'dots', 'medallion', 'lines'], true)
        || !in_array($design['logo_position'], ['left', 'center', 'right'], true)
        || !in_array($design['signature_position'], ['left', 'center', 'right'], true)
        || !in_array($design['text_align'], ['left', 'center', 'right'], true)
        || $design['font_size'] < 6 || $design['font_size'] > 48
        || $design['title_size'] < 12 || $design['title_size'] > 80
        || $design['name_size'] < 12 || $design['name_size'] > 100
        || $design['logo_size'] < 16 || $design['logo_size'] > 400
        || $design['stamp_size'] < 16 || $design['stamp_size'] > 400) {
        throw new RuntimeException('The saved template contains invalid layout or typography settings.');
    }
    if (!certificate_valid_gradient($design['background_gradient']) || !certificate_valid_gradient($design['border_gradient'])) {
        throw new RuntimeException('The saved template contains an invalid gradient.');
    }

    return $design;
}

function certificate_design_for_template(array $template, string $side = 'front'): array
{
    if (!in_array($side, ['front', 'back'], true)) {
        throw new InvalidArgumentException('The certificate side is invalid.');
    }
    if ($side === 'back' && !empty($template['back_design'])) {
        $template['front_design'] = $template['back_design'];
    }
    return certificate_default_design($template);
}

function validate_certificate_design_input(mixed $input, array $template, string $side = 'front'): array
{
    if (!is_array($input)) {
        throw new InvalidArgumentException('The certificate design settings are invalid.');
    }
    $design = certificate_design_for_template($template, $side);
    $colors = $design['colors'];
    if (isset($input['colors'])) {
        if (!is_array($input['colors'])) {
            throw new InvalidArgumentException('Certificate colors must be provided as a color map.');
        }
        foreach ($input['colors'] as $key => $value) {
            if (!array_key_exists((string) $key, $colors) || !is_string($value) || !certificate_valid_css_color($value)) {
                throw new InvalidArgumentException('Choose valid CSS colors for every certificate design element.');
            }
            $colors[$key] = trim($value);
        }
    }

    $font = trim((string) ($input['font'] ?? $design['font']));
    $allowedFonts = ['Georgia', 'Arial', 'Times New Roman', 'Trebuchet MS', 'Palatino Linotype', 'Courier New', 'Verdana', 'Garamond', 'Cambria', 'Helvetica'];
    $fontSize = filter_var($input['font_size'] ?? $design['font_size'], FILTER_VALIDATE_INT);
    $titleSize = filter_var($input['title_size'] ?? $design['title_size'], FILTER_VALIDATE_INT);
    $nameSize = filter_var($input['name_size'] ?? $design['name_size'], FILTER_VALIDATE_INT);
    $logoSize = filter_var($input['logo_size'] ?? $design['logo_size'], FILTER_VALIDATE_INT);
    $stampSize = filter_var($input['stamp_size'] ?? $design['stamp_size'], FILTER_VALIDATE_INT);
    $logoPosition = (string) ($input['logo_position'] ?? $design['logo_position']);
    $signaturePosition = (string) ($input['signature_position'] ?? $design['signature_position']);
    $textAlign = (string) ($input['text_align'] ?? $design['text_align']);
    $backgroundGradient = trim((string) ($input['background_gradient'] ?? $design['background_gradient']));
    $borderGradient = trim((string) ($input['border_gradient'] ?? $design['border_gradient']));
    $layout = (string) ($input['layout'] ?? $design['layout']);
    $styleFamily = (string) ($input['style_family'] ?? $design['style_family']);
    $frame = (string) ($input['frame'] ?? $design['frame']);
    $ornament = (string) ($input['ornament'] ?? $design['ornament']);
    if (!in_array($layout, ['centered', 'sidebar', 'top-band', 'split', 'arch', 'corners', 'seal', 'diagonal', 'editorial', 'double'], true)
        || !in_array($styleFamily, ['classic', 'modern', 'luxury', 'academic', 'recognition', 'wedding'], true)
        || !in_array($frame, ['double', 'corners', 'stripe', 'inset', 'minimal'], true)
        || !in_array($ornament, ['laurel', 'rays', 'rosette', 'diamond', 'stars', 'ribbon', 'arch', 'dots', 'medallion', 'lines'], true)) {
        throw new InvalidArgumentException('Choose a supported certificate layout, frame, and ornament.');
    }
    if (!in_array($font, $allowedFonts, true)
        || $fontSize === false || $fontSize < 6 || $fontSize > 48
        || $titleSize === false || $titleSize < 12 || $titleSize > 80
        || $nameSize === false || $nameSize < 12 || $nameSize > 100
        || $logoSize === false || $logoSize < 16 || $logoSize > 400
        || $stampSize === false || $stampSize < 16 || $stampSize > 400
        || !in_array($logoPosition, ['left', 'center', 'right'], true)
        || !in_array($signaturePosition, ['left', 'center', 'right'], true)
        || !in_array($textAlign, ['left', 'center', 'right'], true)
        || !certificate_valid_gradient($backgroundGradient)
        || !certificate_valid_gradient($borderGradient)) {
        throw new InvalidArgumentException('One or more certificate design settings are outside the allowed range.');
    }

    return [
        'colors' => $colors,
        'background_gradient' => $backgroundGradient,
        'border_gradient' => $borderGradient,
        'font' => $font,
        'font_size' => $fontSize,
        'title_size' => $titleSize,
        'name_size' => $nameSize,
        'logo_size' => $logoSize,
        'stamp_size' => $stampSize,
        'logo_position' => $logoPosition,
        'signature_position' => $signaturePosition,
        'text_align' => $textAlign,
        'layout' => $layout,
        'style_family' => $styleFamily,
        'frame' => $frame,
        'ornament' => $ornament,
    ];
}

function certificate_palette_options(): array
{
    $statement = db()->query('SELECT id, palette_name, palette_data FROM certificate_palettes ORDER BY palette_name');
    $palettes = [];
    foreach ($statement->fetchAll() as $palette) {
        $palettes[] = [
            'id' => (int) $palette['id'],
            'name' => (string) $palette['palette_name'],
            'data' => decode_design_json((string) $palette['palette_data'], 'color palette'),
        ];
    }
    return $palettes;
}

function snapshot_certificates_before_template_change(int $templateId): void
{
    $pdo = db();
    $statement = $pdo->prepare(
        'SELECT c.id, c.template_id, c.back_template_id, c.certificate_type_id, c.customization_data,
                c.front_data, c.back_data, c.generation_mode
         FROM certificates c
         WHERE (c.template_id = :front_id OR c.back_template_id = :back_id) AND c.design_snapshot IS NULL'
    );
    $statement->execute(['front_id' => $templateId, 'back_id' => $templateId]);
    $records = $statement->fetchAll();
    if ($records === []) {
        return;
    }

    $update = $pdo->prepare('UPDATE certificates SET design_snapshot = :snapshot WHERE id = :id AND design_snapshot IS NULL');
    foreach ($records as $record) {
        $frontTemplate = certificate_template_by_id((int) $record['template_id'], false);
        $backTemplate = certificate_template_by_id((int) ($record['back_template_id'] ?? $record['template_id']), false);
        if ($frontTemplate === null || $backTemplate === null) {
            throw new RuntimeException('An existing certificate template could not be snapshotted.');
        }
        $type = $record['certificate_type_id'] !== null
            ? certificate_type_by_id((int) $record['certificate_type_id'], false)
            : null;
        $customization = $record['customization_data']
            ? decode_design_json((string) $record['customization_data'], 'certificate design')
            : [];
        $frontData = $record['front_data']
            ? decode_design_json((string) $record['front_data'], 'front-side information')
            : [];
        $backData = $record['back_data']
            ? decode_design_json((string) $record['back_data'], 'back-side information')
            : [];
        $snapshot = [
            'version' => 1,
            'type' => $type
                ? ['id' => $type['id'], 'code' => $type['type_code'], 'name' => $type['type_name']]
                : ['id' => null, 'code' => 'legacy', 'name' => 'Certificate'],
            'field_schema' => $type['field_schema'] ?? ['front' => [], 'back' => []],
            'front_template' => $frontTemplate,
            'back_template' => $backTemplate,
            'front_customization' => $customization,
            'back_customization' => [],
            'front_data' => $frontData,
            'back_data' => $backData,
            'generation_mode' => $record['generation_mode'],
        ];
        $update->execute([
            'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
            'id' => $record['id'],
        ]);
    }
}

function certificate_color_picker_value(string $value): string
{
    $value = trim($value);
    if (preg_match('/\A#([0-9a-fA-F]{6,8})\z/', $value, $match)) {
        return '#' . substr($match[1], 0, 6);
    }
    if (preg_match('/\A#([0-9a-fA-F]{3})\z/', $value, $match)) {
        return '#' . $match[1][0] . $match[1][0] . $match[1][1] . $match[1][1] . $match[1][2] . $match[1][2];
    }
    return '#777777';
}

function render_certificate_color_controls(string $side, array $design, bool $showHeading = true): void
{
    $labels = [
        'page_background' => 'Page background',
        'background' => 'Certificate background',
        'border' => 'Borders and frames',
        'header' => 'Header',
        'footer' => 'Footer',
        'title' => 'Certificate title',
        'name' => "Recipient's name",
        'body' => 'Body text',
        'section_heading' => 'Section headings',
        'divider' => 'Divider lines',
        'pattern' => 'Decorative patterns',
        'signature_label' => 'Signature labels',
        'organization' => 'Organization name',
    ];
    if ($showHeading): ?><h3><?= e(ucfirst($side)) ?> side colors</h3><?php endif; ?>
    <div class="color-grid certificate-color-grid">
        <?php foreach ($labels as $key => $label):
            $value = (string) ($design['colors'][$key] ?? '#777777');
            $pickerValue = certificate_color_picker_value($value);
            ?>
            <div class="field field-color-control" data-color-control>
                <label for="<?= e($side . '_color_' . $key) ?>"><?= e($label) ?></label>
                <div class="color-picker-row">
                    <input type="color" value="<?= e($pickerValue) ?>" data-color-picker aria-label="<?= e($label) ?> color picker">
                    <input id="<?= e($side . '_color_' . $key) ?>" type="text" name="<?= e($side) ?>_design[colors][<?= e($key) ?>]" value="<?= e($value) ?>" maxlength="64" list="certificate-recent-colors" data-color-value data-color-key="<?= e($key) ?>" data-design-default="<?= e($value) ?>">
                </div>
                <details class="color-channel-controls">
                    <summary>RGB / HSL / opacity</summary>
                    <div class="channel-row" aria-label="RGB values">
                        <label>R <input type="number" min="0" max="255" data-rgb="r"></label>
                        <label>G <input type="number" min="0" max="255" data-rgb="g"></label>
                        <label>B <input type="number" min="0" max="255" data-rgb="b"></label>
                    </div>
                    <div class="channel-row" aria-label="HSL values">
                        <label>H <input type="number" min="0" max="360" data-hsl="h"></label>
                        <label>S <input type="number" min="0" max="100" data-hsl="s"></label>
                        <label>L <input type="number" min="0" max="100" data-hsl="l"></label>
                    </div>
                    <label class="opacity-control">Opacity <input type="range" min="0" max="100" value="100" data-color-alpha><output data-alpha-output>100%</output></label>
                </details>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="form-grid design-controls">
        <div class="field field-full"><label for="<?= e($side) ?>_background_gradient">Background gradient</label><input id="<?= e($side) ?>_background_gradient" type="text" name="<?= e($side) ?>_design[background_gradient]" value="<?= e($design['background_gradient'] ?? '') ?>" maxlength="240" placeholder="linear-gradient(135deg, #fff, #dce8f5)" data-design-default="<?= e($design['background_gradient'] ?? '') ?>"></div>
        <div class="field field-full"><label for="<?= e($side) ?>_border_gradient">Border gradient</label><input id="<?= e($side) ?>_border_gradient" type="text" name="<?= e($side) ?>_design[border_gradient]" value="<?= e($design['border_gradient'] ?? '') ?>" maxlength="240" placeholder="linear-gradient(90deg, #c99a3c, #fff, #c99a3c)" data-design-default="<?= e($design['border_gradient'] ?? '') ?>"></div>
        <div class="field"><label for="<?= e($side) ?>_font">Font</label><select id="<?= e($side) ?>_font" name="<?= e($side) ?>_design[font]" data-design-default="<?= e($design['font'] ?? 'Georgia') ?>"><?php foreach (['Georgia','Arial','Times New Roman','Trebuchet MS','Palatino Linotype','Courier New','Verdana','Garamond','Cambria','Helvetica'] as $font): ?><option value="<?= e($font) ?>" <?= ($design['font'] ?? 'Georgia') === $font ? 'selected' : '' ?>><?= e($font) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="<?= e($side) ?>_font_size">Body text size (px)</label><input id="<?= e($side) ?>_font_size" type="number" name="<?= e($side) ?>_design[font_size]" min="6" max="48" value="<?= (int) ($design['font_size'] ?? 15) ?>" data-design-default="<?= (int) ($design['font_size'] ?? 15) ?>"></div>
        <div class="field"><label for="<?= e($side) ?>_title_size">Title size (px)</label><input id="<?= e($side) ?>_title_size" type="number" name="<?= e($side) ?>_design[title_size]" min="12" max="80" value="<?= (int) ($design['title_size'] ?? 31) ?>" data-design-default="<?= (int) ($design['title_size'] ?? 31) ?>"></div>
        <div class="field"><label for="<?= e($side) ?>_name_size">Recipient name size (px)</label><input id="<?= e($side) ?>_name_size" type="number" name="<?= e($side) ?>_design[name_size]" min="12" max="100" value="<?= (int) ($design['name_size'] ?? 40) ?>" data-design-default="<?= (int) ($design['name_size'] ?? 40) ?>"></div>
        <div class="field"><label for="<?= e($side) ?>_logo_size">Logo size (px)</label><input id="<?= e($side) ?>_logo_size" type="number" name="<?= e($side) ?>_design[logo_size]" min="16" max="400" value="<?= (int) ($design['logo_size'] ?? 92) ?>" data-design-default="<?= (int) ($design['logo_size'] ?? 92) ?>"></div>
        <div class="field"><label for="<?= e($side) ?>_stamp_size">Stamp or seal size (px)</label><input id="<?= e($side) ?>_stamp_size" type="number" name="<?= e($side) ?>_design[stamp_size]" min="16" max="400" value="<?= (int) ($design['stamp_size'] ?? 72) ?>" data-design-default="<?= (int) ($design['stamp_size'] ?? 72) ?>"></div>
        <div class="field"><label for="<?= e($side) ?>_logo_position">Logo position</label><select id="<?= e($side) ?>_logo_position" name="<?= e($side) ?>_design[logo_position]" data-design-default="<?= e($design['logo_position'] ?? 'center') ?>"><?php foreach (['left','center','right'] as $position): ?><option value="<?= e($position) ?>" <?= ($design['logo_position'] ?? 'center') === $position ? 'selected' : '' ?>><?= e(ucfirst($position)) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="<?= e($side) ?>_signature_position">Signature position</label><select id="<?= e($side) ?>_signature_position" name="<?= e($side) ?>_design[signature_position]" data-design-default="<?= e($design['signature_position'] ?? 'center') ?>"><?php foreach (['left','center','right'] as $position): ?><option value="<?= e($position) ?>" <?= ($design['signature_position'] ?? 'center') === $position ? 'selected' : '' ?>><?= e(ucfirst($position)) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="<?= e($side) ?>_text_align">Text alignment</label><select id="<?= e($side) ?>_text_align" name="<?= e($side) ?>_design[text_align]" data-design-default="<?= e($design['text_align'] ?? 'center') ?>"><?php foreach (['left','center','right'] as $position): ?><option value="<?= e($position) ?>" <?= ($design['text_align'] ?? 'center') === $position ? 'selected' : '' ?>><?= e(ucfirst($position)) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="<?= e($side) ?>_layout">Composition</label><select id="<?= e($side) ?>_layout" name="<?= e($side) ?>_design[layout]" data-design-default="<?= e($design['layout']) ?>"><?php foreach (['centered','sidebar','top-band','split','arch','corners','seal','diagonal','editorial','double'] as $option): ?><option value="<?= e($option) ?>" <?= $design['layout'] === $option ? 'selected' : '' ?>><?= e(ucwords(str_replace('-', ' ', $option))) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="<?= e($side) ?>_style_family">Typography style</label><select id="<?= e($side) ?>_style_family" name="<?= e($side) ?>_design[style_family]" data-design-default="<?= e($design['style_family']) ?>"><?php foreach (['classic','modern','luxury','academic','recognition','wedding'] as $option): ?><option value="<?= e($option) ?>" <?= $design['style_family'] === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="<?= e($side) ?>_frame">Decorative frame</label><select id="<?= e($side) ?>_frame" name="<?= e($side) ?>_design[frame]" data-design-default="<?= e($design['frame']) ?>"><?php foreach (['double','corners','stripe','inset','minimal'] as $option): ?><option value="<?= e($option) ?>" <?= $design['frame'] === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="<?= e($side) ?>_ornament">Ornament</label><select id="<?= e($side) ?>_ornament" name="<?= e($side) ?>_design[ornament]" data-design-default="<?= e($design['ornament']) ?>"><?php foreach (['laurel','rays','rosette','diamond','stars','ribbon','arch','dots','medallion','lines'] as $option): ?><option value="<?= e($option) ?>" <?= $design['ornament'] === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option><?php endforeach; ?></select></div>
    </div>
<?php
}
