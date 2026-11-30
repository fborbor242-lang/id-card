(() => {
    document.querySelectorAll('[data-print-certificate]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });

    const search = document.querySelector('[data-gallery-search]');
    const category = document.querySelector('[data-gallery-category]');
    if (search || category) {
        const cards = [...document.querySelectorAll('[data-template-card]')];
        const count = document.querySelector('[data-gallery-count]');
        const empty = document.querySelector('[data-gallery-empty]');
        const filter = () => {
            const query = (search?.value || '').trim().toLowerCase();
            const selectedCategory = category?.value || '';
            let visible = 0;
            cards.forEach((card) => {
                const match = (!query || card.dataset.name.includes(query) || card.dataset.category.toLowerCase().includes(query))
                    && (!selectedCategory || card.dataset.category === selectedCategory);
                card.hidden = !match;
                if (match) visible++;
            });
            if (count) count.textContent = `${visible} design${visible === 1 ? '' : 's'}`;
            if (empty) empty.hidden = visible !== 0;
        };
        search?.addEventListener('input', filter);
        category?.addEventListener('change', filter);
    }

    const form = document.querySelector('[data-certificate-form]');
    if (!form) return;
    document.querySelector('#selected_type')?.addEventListener('change', (event) => {
        const option = event.target.selectedOptions[0];
        const frontId = option?.dataset.frontTemplateId;
        const backId = option?.dataset.backTemplateId;
        if (frontId && Number(frontId) > 0) document.querySelector('#selected_front_template').value = frontId;
        if (backId && Number(backId) > 0) document.querySelector('#selected_back_template').value = backId;
    });
    document.querySelectorAll('[data-confirm-delete]').forEach((deleteForm) => {
        deleteForm.addEventListener('submit', (event) => {
            if (!window.confirm('Delete this item? Existing certificates and records will not be removed.')) event.preventDefault();
        });
    });

    const certificates = [...document.querySelectorAll('[data-certificate]')];
    const backs = [...document.querySelectorAll('[data-certificate-back]')];
    const stepSections = [...document.querySelectorAll('[data-create-step]')];
    let activeStep = Number(form.dataset.activeStep || 2);
    const showStep = (step) => {
        activeStep = step;
        stepSections.forEach((section) => {
            section.hidden = Number(section.dataset.createStep) !== step;
        });
        form.dataset.activeStep = String(step);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };
    if (stepSections.length) showStep(activeStep);

    const validateRequiredFields = (step) => {
        const section = stepSections.find((item) => Number(item.dataset.createStep) === step);
        if (!section) return true;
        const invalid = [...section.querySelectorAll('input,select,textarea')].find((input) => (
            input.required && !input.disabled && !input.checkValidity()
        ));
        if (!invalid) return true;
        invalid.reportValidity();
        invalid.focus();
        return false;
    };
    document.querySelectorAll('[data-step-next]').forEach((button) => {
        button.addEventListener('click', () => {
            const nextStep = Number(button.dataset.stepNext);
            if (activeStep === 2 && nextStep === 3 && !validateRequiredFields(2)) return;
            showStep(nextStep);
        });
    });
    form.noValidate = true;
    form.addEventListener('submit', (event) => {
        if (!validateRequiredFields(2)) {
            event.preventDefault();
            showStep(2);
        }
    });

    const textOutputs = {
        organization_name: '[data-cert-organization]',
        certificate_title: '[data-cert-title]',
        recipient_name: '[data-cert-recipient]',
        course_name: '[data-cert-course]',
        description: '[data-cert-description]',
        director_name: '[data-cert-director]',
        certificate_id: '[data-cert-id]',
    };
    Object.entries(textOutputs).forEach(([name, selector]) => {
        const input = form.elements.namedItem(name);
        if (!input) return;
        input.addEventListener('input', () => {
            document.querySelectorAll(selector).forEach((output) => {
                output.textContent = input.value.trim() || input.dataset.previewFallback || '';
            });
        });
        input.dispatchEvent(new Event('input'));
    });

    const dateInput = form.elements.namedItem('issue_date');
    const dateOutputs = [...document.querySelectorAll('[data-cert-date]')];
    if (dateInput?.dataset.localToday === 'true') {
        const now = new Date();
        dateInput.value = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    }
    dateInput?.addEventListener('input', () => {
        if (!dateInput.value) return;
        const [year, month, day] = dateInput.value.split('-').map(Number);
        const formatted = new Date(year, month - 1, day).toLocaleDateString(undefined, {
            year: 'numeric', month: 'long', day: 'numeric',
        });
        dateOutputs.forEach((output) => { output.textContent = formatted; });
    });
    if (dateInput?.dataset.localToday === 'true') dateInput.dispatchEvent(new Event('input'));

    const imagePreview = (input, selector, targetList = certificates) => {
        input.addEventListener('change', () => {
            targetList.forEach((target) => {
                const existing = target.querySelector(selector);
                if (!input.files?.[0]) {
                    if (existing?.src.startsWith('blob:')) URL.revokeObjectURL(existing.src);
                    existing?.remove();
                    return;
                }
                const image = existing || document.createElement('img');
                if (existing?.src.startsWith('blob:')) URL.revokeObjectURL(existing.src);
                image.className = input.dataset.imagePreview === 'logo' ? 'certificate-logo' : 'certificate-signature';
                image.alt = input.dataset.imagePreview === 'logo' ? 'Organization logo' : 'Authorized signature';
                image.dataset[input.dataset.imagePreview === 'logo' ? 'certLogo' : 'certSignature'] = '';
                image.src = URL.createObjectURL(input.files[0]);
                if (!existing) {
                    if (input.dataset.imagePreview === 'logo') target.querySelector('.certificate-header')?.prepend(image);
                    else target.querySelector('.certificate-signature-block')?.prepend(image);
                }
            });
        });
    };
    const logoInput = form.elements.namedItem('logo');
    const signatureInput = form.elements.namedItem('signature');
    if (logoInput) imagePreview(logoInput, '[data-cert-logo]');
    if (signatureInput) imagePreview(signatureInput, '[data-cert-signature]');

    const previewExtraText = (input) => {
        const key = input.dataset.extraPreview;
        const side = input.dataset.extraSide;
        const roots = side === 'back' ? backs : certificates;
        roots.forEach((root) => {
            const output = root.querySelector(`[data-field-key="${key}"]`);
            if (!output) return;
            output.hidden = input.value.trim() === '';
            const value = output.querySelector('span:last-child');
            if (value) value.textContent = input.value.trim();
        });
    };
    form.querySelectorAll('[data-extra-preview]').forEach((input) => {
        input.addEventListener('input', () => previewExtraText(input));
        previewExtraText(input);
    });
    form.querySelectorAll('[data-image-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const side = input.dataset.imageSide;
            const roots = side === 'back' ? backs : certificates;
            roots.forEach((root) => {
                const key = input.dataset.imagePreview;
                let figure = root.querySelector(`.certificate-extra-image[data-field-key="${key}"]`);
                if (!input.files?.[0]) {
                    if (figure?.dataset.blobUrl) URL.revokeObjectURL(figure.dataset.blobUrl);
                    figure?.remove();
                    return;
                }
                if (!figure) {
                    figure = document.createElement('figure');
                    figure.className = 'certificate-extra-image';
                    figure.dataset.fieldKey = key;
                    figure.innerHTML = '<img alt=""><figcaption></figcaption>';
                    const target = side === 'back' ? root.querySelector('.certificate-back-images') : root.querySelector('.certificate-extra-images');
                    target?.append(figure);
                }
                if (figure.dataset.blobUrl) URL.revokeObjectURL(figure.dataset.blobUrl);
                const url = URL.createObjectURL(input.files[0]);
                figure.dataset.blobUrl = url;
                figure.querySelector('img').src = url;
                figure.querySelector('img').alt = input.labels[0]?.textContent.trim() || 'Certificate image';
                figure.querySelector('figcaption').textContent = input.labels[0]?.textContent.trim() || '';
            });
        });
    });

    const designProperties = {
        page_background: ['--page-bg'],
        background: ['--paper'],
        border: ['--border'],
        header: ['--header'],
        footer: ['--footer'],
        title: ['--title', '--heading'],
        name: ['--recipient'],
        body: ['--ink'],
        section_heading: ['--section'],
        divider: ['--divider', '--accent'],
        pattern: ['--pattern'],
        signature_label: ['--signature-label'],
        organization: ['--organization'],
    };
    const targetsForSide = (side) => side === 'back' ? backs : certificates;
    const colorControlSide = (control) => control.querySelector('[data-color-value]')?.name.startsWith('back_design') ? 'back' : 'front';
    const updateColorPreview = (control, value) => {
        const input = control.querySelector('[data-color-value]');
        if (!input || !value) return;
        const key = input.name.match(/\[colors\]\[([a-z_]+)\]/)?.[1];
        const properties = designProperties[key] || [];
        targetsForSide(colorControlSide(control)).forEach((target) => {
            properties.forEach((property) => target.style.setProperty(property, value));
        });
    };

    const rgbToHex = ({ r, g, b }) => `#${[r, g, b].map((value) => Math.round(value).toString(16).padStart(2, '0')).join('')}`;
    const rgbToHsl = ({ r, g, b }) => {
        r /= 255; g /= 255; b /= 255;
        const max = Math.max(r, g, b); const min = Math.min(r, g, b);
        let h = 0; let s = 0; const l = (max + min) / 2;
        if (max !== min) {
            const delta = max - min;
            s = l > 0.5 ? delta / (2 - max - min) : delta / (max + min);
            if (max === r) h = (g - b) / delta + (g < b ? 6 : 0);
            else if (max === g) h = (b - r) / delta + 2;
            else h = (r - g) / delta + 4;
            h *= 60;
        }
        return { h: Math.round(h), s: Math.round(s * 100), l: Math.round(l * 100) };
    };
    const hslToRgb = (h, s, l) => {
        h = ((h % 360) + 360) % 360 / 360; s /= 100; l /= 100;
        if (s === 0) return { r: l * 255, g: l * 255, b: l * 255 };
        const hue = (p, q, t) => {
            if (t < 0) t += 1;
            if (t > 1) t -= 1;
            if (t < 1 / 6) return p + (q - p) * 6 * t;
            if (t < 1 / 2) return q;
            if (t < 2 / 3) return p + (q - p) * (2 / 3 - t) * 6;
            return p;
        };
        const q = l < 0.5 ? l * (1 + s) : l + s - l * s;
        const p = 2 * l - q;
        return { r: hue(p, q, h + 1 / 3) * 255, g: hue(p, q, h) * 255, b: hue(p, q, h - 1 / 3) * 255 };
    };
    const readColor = (value) => {
        const hex = value.trim().match(/^#([0-9a-f]{3,8})$/i);
        if (hex) {
            let digits = hex[1];
            if (digits.length === 3 || digits.length === 4) digits = [...digits].map((part) => part + part).join('');
            if (digits.length >= 6) return { r: parseInt(digits.slice(0, 2), 16), g: parseInt(digits.slice(2, 4), 16), b: parseInt(digits.slice(4, 6), 16), alpha: digits.length === 8 ? parseInt(digits.slice(6, 8), 16) / 255 : 1 };
        }
        const rgb = value.match(/^rgba?\(\s*([\d.]+)\s*[, ]\s*([\d.]+)\s*[, ]\s*([\d.]+)(?:\s*[,/]\s*([\d.]+)%?)?\s*\)$/i);
        if (rgb) return { r: Number(rgb[1]), g: Number(rgb[2]), b: Number(rgb[3]), alpha: rgb[4] === undefined ? 1 : Number(rgb[4]) > 1 ? Number(rgb[4]) / 100 : Number(rgb[4]) };
        const hsl = value.match(/^hsla?\(\s*([\d.]+)\s*[, ]\s*([\d.]+)%\s*[, ]\s*([\d.]+)%(?:\s*[,/]\s*([\d.]+)%?)?\s*\)$/i);
        if (hsl) {
            const color = hslToRgb(Number(hsl[1]), Number(hsl[2]), Number(hsl[3]));
            return { ...color, alpha: hsl[4] === undefined ? 1 : Number(hsl[4]) > 1 ? Number(hsl[4]) / 100 : Number(hsl[4]) };
        }
        const probe = document.createElement('span');
        probe.style.color = value;
        if (!probe.style.color) return null;
        document.body.append(probe);
        const normalized = getComputedStyle(probe).color;
        probe.remove();
        const match = normalized.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)/);
        return match ? { r: Number(match[1]), g: Number(match[2]), b: Number(match[3]), alpha: 1 } : null;
    };
    const writeColorValue = (control, color) => {
        const input = control.querySelector('[data-color-value]');
        if (!input) return;
        input.value = color;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        syncColorControl(control);
    };
    const syncColorControl = (control) => {
        const input = control.querySelector('[data-color-value]');
        const picker = control.querySelector('[data-color-picker]');
        if (!input) return;
        const color = readColor(input.value);
        if (!color) {
            input.setAttribute('aria-invalid', 'true');
            return;
        }
        input.removeAttribute('aria-invalid');
        if (picker) picker.value = rgbToHex(color);
        const hsl = rgbToHsl(color);
        control.querySelector('[data-rgb="r"]').value = Math.round(color.r);
        control.querySelector('[data-rgb="g"]').value = Math.round(color.g);
        control.querySelector('[data-rgb="b"]').value = Math.round(color.b);
        control.querySelector('[data-hsl="h"]').value = hsl.h;
        control.querySelector('[data-hsl="s"]').value = hsl.s;
        control.querySelector('[data-hsl="l"]').value = hsl.l;
        const alpha = control.querySelector('[data-color-alpha]');
        if (alpha) alpha.value = Math.round(color.alpha * 100);
        const output = control.querySelector('[data-alpha-output]');
        if (output && alpha) output.value = `${alpha.value}%`;
        updateColorPreview(control, input.value);
    };
    const colorValue = (color, alpha) => alpha < 100
        ? `rgba(${Math.round(color.r)}, ${Math.round(color.g)}, ${Math.round(color.b)}, ${(alpha / 100).toFixed(2)})`
        : rgbToHex(color);
    form.querySelectorAll('[data-color-control]').forEach((control) => {
        const input = control.querySelector('[data-color-value]');
        const picker = control.querySelector('[data-color-picker]');
        input?.addEventListener('input', () => {
            syncColorControl(control);
            updateRecentColors(input.value);
        });
        picker?.addEventListener('input', () => {
            const previous = readColor(input.value);
            const selected = readColor(picker.value);
            if (selected) writeColorValue(control, colorValue(selected, Math.round((previous?.alpha ?? 1) * 100)));
        });
        control.querySelectorAll('[data-rgb]').forEach((channel) => {
            channel.addEventListener('input', () => {
                const fields = [...control.querySelectorAll('[data-rgb]')];
                if (fields.some((field) => field.value === '')) return;
                const selected = { r: Number(fields[0].value), g: Number(fields[1].value), b: Number(fields[2].value) };
                const alpha = Math.round((readColor(input.value)?.alpha ?? 1) * 100);
                writeColorValue(control, colorValue(selected, alpha));
            });
        });
        control.querySelectorAll('[data-hsl]').forEach((channel) => {
            channel.addEventListener('input', () => {
                const fields = [...control.querySelectorAll('[data-hsl]')];
                if (fields.some((field) => field.value === '')) return;
                const selected = hslToRgb(Number(fields[0].value), Number(fields[1].value), Number(fields[2].value));
                const alpha = Math.round((readColor(input.value)?.alpha ?? 1) * 100);
                writeColorValue(control, colorValue(selected, alpha));
            });
        });
        const alpha = control.querySelector('[data-color-alpha]');
        alpha?.addEventListener('input', () => {
            const selected = readColor(input.value);
            if (!selected) return;
            const output = control.querySelector('[data-alpha-output]');
            if (output) output.value = `${alpha.value}%`;
            writeColorValue(control, colorValue(selected, Number(alpha.value)));
        });
        if (input) syncColorControl(control);
    });

    const recentColorsKey = 'blaze231-certificate-recent-colors';
    const readLocalList = (key) => {
        try {
            const parsed = JSON.parse(localStorage.getItem(key) || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    };
    const updateRecentColors = (value) => {
        if (!readColor(value)) return;
        const colors = [value, ...readLocalList(recentColorsKey).filter((color) => (
            typeof color === 'string' && color !== value && readColor(color)
        ))].slice(0, 12);
        try { localStorage.setItem(recentColorsKey, JSON.stringify(colors)); } catch {}
        const list = document.querySelector('#certificate-recent-colors');
        if (list) {
            list.replaceChildren(...colors.map((color) => {
                const option = document.createElement('option');
                option.value = color;
                return option;
            }));
        }
    };
    updateRecentColors(readLocalList(recentColorsKey)[0] || '#ffffff');
    const collectPalette = () => {
        const palette = { front: { colors: {} }, back: { colors: {} } };
        form.querySelectorAll('[data-color-control]').forEach((control) => {
            const input = control.querySelector('[data-color-value]');
            const key = input.name.match(/\[colors\]\[([a-z_]+)\]/)?.[1];
            if (key) palette[colorControlSide(control)].colors[key] = input.value;
        });
        return palette;
    };
    const applyPalette = (palette) => {
        if (!palette || typeof palette !== 'object') return;
        form.querySelectorAll('[data-color-control]').forEach((control) => {
            const input = control.querySelector('[data-color-value]');
            const key = input.name.match(/\[colors\]\[([a-z_]+)\]/)?.[1];
            const side = colorControlSide(control);
            const value = palette[side]?.colors?.[key] ?? palette.colors?.[key];
            if (typeof value === 'string') writeColorValue(control, value);
        });
    };
    document.querySelector('[data-apply-palette]')?.addEventListener('click', () => {
        const option = document.querySelector('[data-palette-picker] option:checked');
        if (!option?.dataset.palette) return;
        try { applyPalette(JSON.parse(option.dataset.palette)); } catch { option.selected = false; }
    });
    document.querySelector('[data-save-local-palette]')?.addEventListener('click', () => {
        try {
            localStorage.setItem('blaze231-certificate-local-palette', JSON.stringify(collectPalette()));
            window.alert('This palette is saved in this browser and can be reused on another certificate.');
        } catch {
            window.alert('This browser could not save the palette.');
        }
    });
    document.querySelector('[data-apply-local-palette]')?.addEventListener('click', () => {
        try { applyPalette(JSON.parse(localStorage.getItem('blaze231-certificate-local-palette') || 'null')); } catch {}
    });

    const styleControls = {
        font: '--certificate-font',
        font_size: '--body-size',
        title_size: '--title-size',
        name_size: '--name-size',
        logo_size: '--logo-size',
        stamp_size: '--stamp-size',
        text_align: '--certificate-align',
    };
    const updateDesignControl = (input) => {
        const match = input.name.match(/^(front|back)_design\[(.*?)\]/);
        if (!match) return;
        const [, side, key] = match;
        const property = styleControls[key];
        const targets = targetsForSide(side);
        if (key === 'font') {
            targets.forEach((target) => target.style.setProperty(property, `'${input.value}'`));
        } else if (property) {
            const unitValue = ['font_size', 'title_size', 'name_size', 'logo_size', 'stamp_size'].includes(key) ? `${input.value}px` : input.value;
            targets.forEach((target) => target.style.setProperty(property, unitValue));
        } else if (key === 'background_gradient') {
            targets.forEach((target) => {
                if (input.value.trim()) target.style.setProperty('--background-gradient', input.value);
                else target.style.removeProperty('--background-gradient');
            });
        } else if (key === 'border_gradient') {
            targets.forEach((target) => target.style.setProperty('--border-gradient', input.value || 'none'));
        } else if (key === 'logo_position') {
            targets.forEach((target) => {
                const logo = target.querySelector('.certificate-logo');
                if (logo) logo.style.alignSelf = ({ left: 'flex-start', center: 'center', right: 'flex-end' })[input.value];
            });
        } else if (key === 'signature_position') {
            targets.forEach((target) => {
                const signature = target.querySelector('.certificate-signature-block');
                if (signature) signature.style.alignItems = ({ left: 'flex-start', center: 'center', right: 'flex-end' })[input.value];
            });
        } else if (['layout', 'style_family', 'frame', 'ornament'].includes(key)) {
            const prefix = key === 'style_family' ? 'style-family-' : `${key}-`;
            targets.forEach((target) => {
                target.className = target.className.replace(new RegExp(`(?:^|\\s)${prefix}[a-z0-9-]+`), '');
                target.classList.add(`${prefix}${input.value}`);
            });
        }
    };
    form.querySelectorAll('[name^="front_design["],[name^="back_design["]').forEach((input) => {
        input.addEventListener('input', () => updateDesignControl(input));
        input.addEventListener('change', () => updateDesignControl(input));
    });
    form.querySelector('[data-reset-design]')?.addEventListener('click', () => {
        form.querySelectorAll('[data-design-default]').forEach((input) => {
            input.value = input.dataset.designDefault;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        form.querySelectorAll('[data-color-control]').forEach(syncColorControl);
    });
    form.querySelector('[data-save-palette-server]')?.addEventListener('click', () => {
        const name = form.querySelector('[data-palette-name]');
        if (!name?.value.trim()) {
            name?.focus();
            name?.setCustomValidity('Enter a palette name.');
            name?.reportValidity();
            name?.addEventListener('input', () => name.setCustomValidity(''), { once: true });
            return;
        }
        const action = form.querySelector('[data-template-action]');
        const paletteJson = form.querySelector('[data-palette-json]');
        if (!action || !paletteJson) return;
        paletteJson.value = JSON.stringify(collectPalette());
        action.value = 'save_palette';
        form.requestSubmit();
    });
})();
