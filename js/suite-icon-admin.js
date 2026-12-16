(function() {
    'use strict';

    const translate = typeof window.t === 'function' ? window.t : (_app, text) => text;

    const settingsEndpoint = () => window.OC.generateUrl('/apps/orgsuite/api/admin/suite-label');
    const iconEndpoint = () => window.OC.generateUrl('/apps/orgsuite/api/admin/suite-icon');

    async function request(url, options = {}) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: {'Accept': 'application/json', 'requesttoken': window.OC.requestToken},
            ...options,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.error || `HTTP ${response.status}`);
        return data;
    }

    function suiteTitle(suite) {
        const titles = {'flz': 'FLZ-Menübezeichnung', 'br': 'BR-Menübezeichnung (Gremien)', 'ds': 'Datenschutz-Menübezeichnung'};
        return translate('orgsuite', titles[suite] || suite);
    }

    function buildSuiteBlock(suite, info) {
        const block = document.createElement('section');
        block.className = 'orgsuite-icon-admin-suite';
        block.setAttribute('aria-labelledby', `orgsuite-icon-${suite}-heading`);

        const heading = document.createElement('h3');
        heading.id = `orgsuite-icon-${suite}-heading`;
        heading.textContent = suiteTitle(suite);

        const preview = document.createElement('img');
        preview.className = 'orgsuite-icon-preview';
        preview.alt = '';
        preview.setAttribute('aria-hidden', 'true');
        preview.src = info.iconUrl;

        const notice = document.createElement('p');
        notice.className = 'orgsuite-icon-notice';
        notice.setAttribute('role', 'status');
        notice.setAttribute('aria-live', 'polite');

        const form = document.createElement('form');
        const fileLabel = document.createElement('label');
        const fileCaption = document.createElement('span');
        fileCaption.textContent = translate('orgsuite', 'Eigenes Icon hochladen (SVG oder PNG, max. 256 KB)');
        const fileInput = document.createElement('input');
        fileInput.type = 'file';
        fileInput.name = 'icon';
        fileInput.accept = '.svg,image/svg+xml,image/png';
        fileInput.required = true;
        const upload = document.createElement('button');
        upload.type = 'submit';
        upload.className = 'primary';
        upload.textContent = translate('orgsuite', 'Icon hochladen');
        fileLabel.append(fileCaption, fileInput);
        form.append(fileLabel, upload);

        const deleteButton = document.createElement('button');
        deleteButton.type = 'button';
        deleteButton.textContent = translate('orgsuite', 'Eigenes Icon entfernen');
        deleteButton.hidden = !info.customIcon;

        const refreshPreview = () => {
            preview.src = `${info.iconUrl}${info.iconUrl.includes('?') ? '&' : '?'}v=${Date.now()}`;
        };

        form.addEventListener('submit', async event => {
            event.preventDefault();
            upload.disabled = true;
            deleteButton.disabled = true;
            try {
                const body = new FormData();
                body.append('suite', suite);
                body.append('icon', fileInput.files[0]);
                await request(iconEndpoint(), {method: 'POST', body});
                notice.textContent = translate('orgsuite', 'Icon gespeichert.');
                deleteButton.hidden = false;
                fileInput.value = '';
                refreshPreview();
            } catch (error) {
                notice.textContent = error instanceof Error ? error.message : translate('orgsuite', 'Icon konnte nicht gespeichert werden.');
            } finally {
                upload.disabled = false;
                deleteButton.disabled = false;
            }
        });

        deleteButton.addEventListener('click', async () => {
            deleteButton.disabled = true;
            upload.disabled = true;
            try {
                await request(`${iconEndpoint()}?suite=${encodeURIComponent(suite)}`, {method: 'DELETE'});
                notice.textContent = translate('orgsuite', 'Icon entfernt. Es wird wieder das Monogramm verwendet.');
                deleteButton.hidden = true;
                refreshPreview();
            } catch (error) {
                notice.textContent = error instanceof Error ? error.message : translate('orgsuite', 'Icon konnte nicht entfernt werden.');
            } finally {
                deleteButton.disabled = false;
                upload.disabled = false;
            }
        });

        block.append(heading, preview, notice, form, deleteButton);
        return block;
    }

    function init() {
        const root = document.getElementById('orgsuite-admin');
        if (!root) return;

        const section = document.createElement('section');
        section.className = 'orgsuite-icon-admin';
        section.setAttribute('aria-labelledby', 'orgsuite-icon-heading');
        const heading = document.createElement('h2');
        heading.id = 'orgsuite-icon-heading';
        heading.textContent = translate('orgsuite', 'App-Icons');
        const description = document.createElement('p');
        description.textContent = translate('orgsuite', 'Pro Suite kann ein eigenes Icon hochgeladen werden; ohne Upload wird das Monogramm aus der Menübezeichnung verwendet. Die Einstellungen einer Suite sind nur sichtbar, wenn Apps dieser Suite installiert sind.');
        const container = document.createElement('div');
        container.id = 'orgsuite-icon-suites';
        const notice = document.createElement('p');
        notice.className = 'orgsuite-icon-admin-notice';
        notice.setAttribute('role', 'status');
        notice.setAttribute('aria-live', 'polite');
        section.append(heading, description, notice, container);
        root.append(section);

        request(settingsEndpoint()).then(data => {
            const suites = data.suites || {};
            let visible = 0;
            for (const suite of ['flz', 'br', 'ds']) {
                const info = suites[suite];
                if (!info || info.available !== true) continue;
                container.append(buildSuiteBlock(suite, info));
                visible += 1;
            }
            if (visible === 0) {
                notice.textContent = translate('orgsuite', 'Icon-Einstellungen erscheinen, sobald Apps einer Suite installiert sind.');
            }
        }).catch(() => {
            notice.textContent = translate('orgsuite', 'Icon-Einstellungen konnten nicht geladen werden.');
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
    else init();
})();
