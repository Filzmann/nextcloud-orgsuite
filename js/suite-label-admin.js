(function() {
    'use strict';

    const translate = typeof window.t === 'function' ? window.t : (_app, text) => text;






    const endpoint = () => window.OC.generateUrl('/apps/orgsuite/api/admin/suite-label');

    async function request(options = {}) {
        const response = await fetch(endpoint(), {
            credentials: 'same-origin',
            headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'requesttoken': window.OC.requestToken},
            ...options,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.error || `HTTP ${response.status}`);
        return data;
    }

    function init() {
        const root = document.getElementById('orgsuite-admin');
        if (!root) return;

        const section = document.createElement('section');
        section.className = 'orgsuite-label-admin';
        section.setAttribute('aria-labelledby', 'orgsuite-label-heading');
        const heading = document.createElement('h2');
        heading.id = 'orgsuite-label-heading';
        heading.textContent = translate('orgsuite', 'Suite-Menü');
        const description = document.createElement('p');
        description.textContent = translate('orgsuite', 'Die Bezeichnungen erscheinen im Nextcloud-Appmenü, benennen die gemeinsamen Quermenüs und liefern die Buchstaben-Monogramme der App-Icons (z. B. Ambulante Dienste als AD). Ohne individuelle Bezeichnung bleiben die Icons FLZ, BR bzw. DS.');
        const notice = document.createElement('p');
        notice.className = 'orgsuite-label-notice';
        notice.setAttribute('role', 'status');
        notice.setAttribute('aria-live', 'polite');
        const form = document.createElement('form');
        const buildField = (name, captionText) => {
            const label = document.createElement('label');
            const caption = document.createElement('span');
            caption.textContent = translate('orgsuite', captionText);
            const input = document.createElement('input');
            input.type = 'text';
            input.name = name;
            input.required = true;
            input.maxLength = 40;
            label.append(caption, input);
            return {label, input};
        };
        const flzField = buildField('flzLabel', 'FLZ-Menübezeichnung');
        const brField = buildField('brLabel', 'BR-Menübezeichnung (Gremien)');
        const dsField = buildField('dsLabel', 'Datenschutz-Menübezeichnung');
        const save = document.createElement('button');
        save.type = 'submit';
        save.className = 'primary';
        save.textContent = translate('orgsuite', 'Menübezeichnung speichern');
        form.append(flzField.label, brField.label, dsField.label, save);
        section.append(heading, description, notice, form);
        root.append(section);

        let flzAvailable = true;
        let brAvailable = true;
        let dsAvailable = true;

        form.addEventListener('submit', async event => {
            event.preventDefault();
            save.disabled = true;
            try {
                const body = {};
                if (flzAvailable) body.flzLabel = flzField.input.value.trim();
                if (brAvailable) body.brLabel = brField.input.value.trim();
                if (dsAvailable) body.dsLabel = dsField.input.value.trim();
                const data = await request({method: 'POST', body: JSON.stringify(body)});
                flzField.input.value = typeof data.flzLabel === 'string' ? data.flzLabel : flzField.input.value;
                brField.input.value = typeof data.brLabel === 'string' ? data.brLabel : brField.input.value;
                dsField.input.value = typeof data.dsLabel === 'string' ? data.dsLabel : dsField.input.value;
                notice.textContent = translate('orgsuite', 'Menübezeichnung gespeichert.');
            } catch (error) {
                notice.textContent = error instanceof Error ? error.message : translate('orgsuite', 'Menübezeichnung konnte nicht gespeichert werden.');
            } finally {
                save.disabled = false;
            }
        });

        request().then(data => {
            flzField.input.value = typeof data.flzLabel === 'string' ? data.flzLabel : '';
            brField.input.value = typeof data.brLabel === 'string' ? data.brLabel : '';
            dsField.input.value = typeof data.dsLabel === 'string' ? data.dsLabel : '';
            const suites = data.suites || {};
            flzAvailable = !suites.flz || suites.flz.available !== false;
            brAvailable = !suites.br || suites.br.available !== false;
            dsAvailable = !suites.ds || suites.ds.available !== false;
            // Suite-Einstellungen sind nur sichtbar, wenn Apps der Suite installiert sind.
            flzField.label.hidden = !flzAvailable;
            brField.label.hidden = !brAvailable;
            dsField.label.hidden = !dsAvailable;
            flzField.input.disabled = !flzAvailable;
            brField.input.disabled = !brAvailable;
            dsField.input.disabled = !dsAvailable;
        }).catch(() => {
            notice.textContent = translate('orgsuite', 'Menübezeichnung konnte nicht geladen werden.');
            flzField.input.disabled = true;
            brField.input.disabled = true;
            dsField.input.disabled = true;
            save.disabled = true;
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
    else init();
})();
