(function() {
    'use strict';

    const translate = typeof window.t === 'function' ? window.t : (_app, text) => text;

    const endpoint = () => window.OC.generateUrl('/apps/orgsuite/api/admin/suite-menu');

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
        const root = document.getElementById('orgsuite-suite-menu-admin');
        if (!root) return;

        const section = document.createElement('section');
        section.className = 'orgsuite-menu-admin';
        section.setAttribute('aria-labelledby', 'orgsuite-menu-heading');
        const heading = document.createElement('h2');
        heading.id = 'orgsuite-menu-heading';
        heading.textContent = translate('orgsuite', 'Suite-Menü');
        const description = document.createElement('p');
        description.textContent = translate('orgsuite', 'Wenn deaktiviert, registriert OrgSuite keine FLZ-/BR-/Datenschutz-Einträge im Nextcloud-Appmenü; die Fachapps blenden dann ihre eigenen Hauptnavigationseinträge ein.');
        const notice = document.createElement('p');
        notice.className = 'orgsuite-menu-notice';
        notice.setAttribute('role', 'status');
        notice.setAttribute('aria-live', 'polite');
        const form = document.createElement('form');
        const label = document.createElement('label');
        const input = document.createElement('input');
        input.type = 'checkbox';
        input.name = 'menuEnabled';
        const caption = document.createElement('span');
        caption.textContent = translate('orgsuite', 'Suite-Menü anzeigen');
        const save = document.createElement('button');
        save.type = 'submit';
        save.className = 'primary';
        save.textContent = translate('orgsuite', 'Suite-Menü-Einstellung speichern');
        label.append(input, caption);
        form.append(label, save);
        section.append(heading, description, notice, form);
        root.append(section);

        form.addEventListener('submit', async event => {
            event.preventDefault();
            save.disabled = true;
            try {
                const data = await request({method: 'POST', body: JSON.stringify({menuEnabled: input.checked ? '1' : '0'})});
                input.checked = data.menuEnabled === true;
                notice.textContent = translate('orgsuite', 'Suite-Menü-Einstellung gespeichert.');
            } catch (error) {
                notice.textContent = error instanceof Error ? error.message : translate('orgsuite', 'Suite-Menü-Einstellung konnte nicht gespeichert werden.');
            } finally {
                save.disabled = false;
            }
        });

        request().then(data => {
            input.checked = data.menuEnabled === true;
        }).catch(() => {
            notice.textContent = translate('orgsuite', 'Suite-Menü-Einstellung konnte nicht geladen werden.');
            input.disabled = true;
            save.disabled = true;
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
    else init();
})();
