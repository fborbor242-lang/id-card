(() => {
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
    const certificate = document.querySelector('[data-certificate]');
    if (!form || !certificate) return;

    const fields = {
        organization_name: '[data-cert-organization]',
        certificate_title: '[data-cert-title]',
        recipient_name: '[data-cert-recipient]',
        course_name: '[data-cert-course]',
        description: '[data-cert-description]',
        director_name: '[data-cert-director]',
        certificate_id: '[data-cert-id]',
    };
    Object.entries(fields).forEach(([name, selector]) => {
        const input = form.elements.namedItem(name);
        const output = certificate.querySelector(selector);
        if (!input || !output) return;
        input.addEventListener('input', () => {
            output.textContent = input.value.trim() || input.dataset.previewFallback || '';
        });
    });

    const dateInput = form.elements.namedItem('issue_date');
    const dateOutput = certificate.querySelector('[data-cert-date]');
    if (dateInput?.dataset.localToday === 'true') {
        const now = new Date();
        dateInput.value = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    }
    dateInput?.addEventListener('input', () => {
        if (!dateOutput || !dateInput.value) return;
        const [year, month, day] = dateInput.value.split('-').map(Number);
        dateOutput.textContent = new Date(year, month - 1, day).toLocaleDateString(undefined, {
            year: 'numeric', month: 'long', day: 'numeric',
        });
    });
    if (dateInput?.dataset.localToday === 'true') dateInput.dispatchEvent(new Event('input'));

    const previewImage = (inputName, selector) => {
        const input = form.elements.namedItem(inputName);
        input?.addEventListener('change', () => {
            const existing = certificate.querySelector(selector);
            if (!input.files?.[0]) {
                if (existing?.src.startsWith('blob:')) URL.revokeObjectURL(existing.src);
                existing?.remove();
                return;
            }
            const image = existing || document.createElement('img');
            if (existing?.src.startsWith('blob:')) URL.revokeObjectURL(existing.src);
            image.className = inputName === 'logo' ? 'certificate-logo' : 'certificate-signature';
            image.alt = inputName === 'logo' ? 'Organization logo' : 'Authorized signature';
            image.dataset[inputName === 'logo' ? 'certLogo' : 'certSignature'] = '';
            image.src = URL.createObjectURL(input.files[0]);
            if (inputName === 'logo') {
                const alignment = form.elements.namedItem('custom_logo_position')?.value || 'center';
                image.style.alignSelf = ({ left: 'flex-start', center: 'center', right: 'flex-end' })[alignment];
            }
            if (!existing) {
                if (inputName === 'logo') certificate.querySelector('.certificate-header')?.prepend(image);
                else certificate.querySelector('.certificate-signature-block')?.prepend(image);
            }
        });
    };
    previewImage('logo', '[data-cert-logo]');
    previewImage('signature', '[data-cert-signature]');

    const customFields = {
        background: '--paper', border: '--border', heading: '--heading',
        name: '--recipient', text: '--ink', accent: '--accent',
    };
    Object.entries(customFields).forEach(([name, property]) => {
        const input = form.elements.namedItem(`custom_${name}`);
        input?.addEventListener('input', () => certificate.style.setProperty(property, input.value));
    });
    form.elements.namedItem('custom_font')?.addEventListener('change', (event) => {
        certificate.style.setProperty('--certificate-font', `'${event.target.value}'`);
    });
    form.elements.namedItem('custom_font_size')?.addEventListener('input', (event) => {
        certificate.style.setProperty('--body-size', `${event.target.value}px`);
    });
    form.elements.namedItem('custom_logo_size')?.addEventListener('input', (event) => {
        certificate.style.setProperty('--logo-size', `${event.target.value}px`);
    });
    form.elements.namedItem('custom_logo_position')?.addEventListener('change', (event) => {
        const logo = certificate.querySelector('[data-cert-logo]');
        if (logo) logo.style.alignSelf = ({ left: 'flex-start', center: 'center', right: 'flex-end' })[event.target.value];
    });
    form.elements.namedItem('custom_signature_position')?.addEventListener('change', (event) => {
        const signature = certificate.querySelector('.certificate-signature-block');
        if (signature) signature.style.alignItems = ({ left: 'flex-start', center: 'center', right: 'flex-end' })[event.target.value];
    });

    form.querySelector('[data-reset-design]')?.addEventListener('click', () => {
        form.querySelectorAll('[data-design-default]').forEach((input) => {
            input.value = input.dataset.designDefault;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        certificate.style.removeProperty('--logo-size');
        const logo = certificate.querySelector('[data-cert-logo]');
        if (logo) logo.style.removeProperty('align-self');
        const signature = certificate.querySelector('.certificate-signature-block');
        if (signature) signature.style.removeProperty('align-items');
    });
})();
