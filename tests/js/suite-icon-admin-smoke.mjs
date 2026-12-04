import {readFileSync} from 'node:fs';
import vm from 'node:vm';

const sourceUrl = new URL('../../js/suite-icon-admin.js', import.meta.url);
const source = readFileSync(sourceUrl, 'utf8');

for (const contract of [
    "OC.generateUrl('/apps/orgsuite/api/admin/suite-label')", "OC.generateUrl('/apps/orgsuite/api/admin/suite-icon')",
    "method: 'POST'", "method: 'DELETE'", 'new FormData()', "append('suite', suite)", "append('icon', fileInput.files[0])",
    "'requesttoken': window.OC.requestToken", 'aria-live', "accept = '.svg,image/svg+xml,image/png'",
    'info.available !== true', 'info.customIcon', 'deleteButton.hidden', 'encodeURIComponent(suite)',
]) {
    if (!source.includes(contract)) throw new Error(`Icon-Adminvertrag fehlt: ${contract}`);
}
if (source.includes('.innerHTML')) throw new Error('Icon-Admin darf nicht per innerHTML ausgeben.');

class FakeElement {
    constructor(tagName) {
        this.tagName = tagName;
        this.children = [];
        this.listeners = new Map();
        this.attributes = new Map();
        this.hidden = false;
        this.disabled = false;
        this.files = [];
        this.value = '';
        this.src = '';
    }
    append(...children) { this.children.push(...children); }
    setAttribute(name, value) { this.attributes.set(name, value); }
    addEventListener(type, listener) { this.listeners.set(type, listener); }
    async trigger(type) { return this.listeners.get(type)?.({preventDefault: () => {}}); }
}

class FakeFormData {
    constructor() { this.fields = []; }
    append(name, value) { this.fields.push([name, value]); }
}

const tick = () => new Promise(resolve => setImmediate(resolve));
const response = (data, ok = true, status = 200) => ({ok, status, json: async () => data});

const bothAvailable = {
    flzLabel: 'Filzmann',
    brLabel: 'BR',
    suites: {
        flz: {available: true, customIcon: false, iconUrl: '/apps/orgsuite/icon/flz.svg'},
        br: {available: true, customIcon: true, iconUrl: '/apps/orgsuite/icon/br.svg'},
    },
};

const createRuntime = ({settings = [response(bothAvailable)], iconResponses = [], readyState = 'complete'} = {}) => {
    const root = new FakeElement('main');
    const documentListeners = new Map();
    const requests = [];
    const document = {
        readyState,
        createElement: tagName => new FakeElement(tagName),
        getElementById: id => id === 'orgsuite-admin' ? root : null,
        addEventListener: (type, listener) => documentListeners.set(type, listener),
    };
    const fetch = async (url, options = {}) => {
        requests.push({url, options});
        const queue = url.includes('suite-icon') ? iconResponses : settings;
        const next = queue.shift();
        if (next instanceof Error || typeof next === 'string') throw next;
        return next;
    };
    vm.runInNewContext(source, {
        window: {OC: {generateUrl: path => path, requestToken: 'token'}}, document, fetch, FormData: FakeFormData, console,
    }, {filename: sourceUrl.pathname});
    return {root, requests, iconResponses, documentListeners};
};

vm.runInNewContext(source, {
    window: {OC: {generateUrl: path => path, requestToken: 'token'}},
    document: {readyState: 'complete', getElementById: () => null, addEventListener: () => {}},
    fetch: async () => {}, FormData: FakeFormData, console,
}, {filename: sourceUrl.pathname});

// Beide Suites verfügbar: zwei Blöcke mit Preview; Lösch-Button nur bei vorhandenem eigenen Icon.
const runtime = createRuntime();
await tick();
const section = runtime.root.children[0];
const container = section.children[3];
if (container.children.length !== 2) throw new Error('Verfügbare Suites müssen je einen Icon-Block rendern.');
const flzBlock = container.children[0];
const brBlock = container.children[1];
const flzPreview = flzBlock.children[1];
const flzNotice = flzBlock.children[2];
const flzForm = flzBlock.children[3];
const flzDelete = flzBlock.children[4];
const flzFileInput = flzForm.children[0].children[1];
if (flzPreview.src !== '/apps/orgsuite/icon/flz.svg' || flzDelete.hidden !== true) {
    throw new Error('FLZ-Block muss Preview-Icon zeigen und Lösch-Button ohne eigenes Icon verstecken.');
}
if (brBlock.children[4].hidden !== false) throw new Error('BR-Block muss bei customIcon=true den Lösch-Button zeigen.');

// Upload: multipart POST mit suite + Datei und CSRF-Token.
flzFileInput.files = [{name: 'logo.svg'}];
runtime.iconResponses.push(response({suite: 'flz', mime: 'image/svg+xml', customIcon: true}));
await flzForm.trigger('submit');
const upload = runtime.requests.at(-1);
if (upload.url !== '/apps/orgsuite/api/admin/suite-icon' || upload.options.method !== 'POST'
    || upload.options.headers.requesttoken !== 'token'
    || !(upload.options.body instanceof FakeFormData)
    || upload.options.body.fields[0][0] !== 'suite' || upload.options.body.fields[0][1] !== 'flz'
    || upload.options.body.fields[1][0] !== 'icon'
    || flzNotice.textContent !== 'Icon gespeichert.' || flzDelete.hidden !== false) {
    throw new Error('Der Icon-Upload muss CSRF-geschützt als Multipart-POST mit suite und icon erfolgen.');
}

// Entfernen: DELETE mit suite-Parameter.
runtime.iconResponses.push(response({suite: 'flz', customIcon: false}));
await flzDelete.trigger('click');
const deletion = runtime.requests.at(-1);
if (deletion.url !== '/apps/orgsuite/api/admin/suite-icon?suite=flz' || deletion.options.method !== 'DELETE'
    || deletion.options.headers.requesttoken !== 'token'
    || flzNotice.textContent !== 'Icon entfernt. Es wird wieder das Monogramm verwendet.' || flzDelete.hidden !== true) {
    throw new Error('Das Entfernen muss als CSRF-geschütztes DELETE mit suite-Parameter erfolgen.');
}

// Upload-Fehler bleibt verständlich.
flzFileInput.files = [{name: 'evil.svg'}];
runtime.iconResponses.push(response({error: 'Das SVG-Icon darf keine Skript-Inhalte enthalten.'}, false, 400));
await flzForm.trigger('submit');
if (flzNotice.textContent !== 'Das SVG-Icon darf keine Skript-Inhalte enthalten.') {
    throw new Error('Validierungsfehler des Uploads müssen angezeigt werden.');
}

// Nur verfügbare Suites rendern Blöcke.
const flzOnly = createRuntime({settings: [response({...bothAvailable, suites: {...bothAvailable.suites, br: {...bothAvailable.suites.br, available: false}}})]});
await tick();
if (flzOnly.root.children[0].children[3].children.length !== 1) {
    throw new Error('Nicht verfügbare Suites dürfen keinen Icon-Block rendern.');
}

const noneAvailable = createRuntime({settings: [response({suites: {flz: {available: false}, br: {available: false}}})]});
await tick();
const noneSection = noneAvailable.root.children[0];
if (noneSection.children[3].children.length !== 0
    || noneSection.children[2].textContent !== 'Icon-Einstellungen erscheinen, sobald Apps einer Suite installiert sind.') {
    throw new Error('Ohne verfügbare Suite muss ein Hinweis erscheinen.');
}

// Ladefehler der Settings wird sicher angezeigt.
const failed = createRuntime({settings: ['offline']});
await tick();
if (failed.root.children[0].children[2].textContent !== 'Icon-Einstellungen konnten nicht geladen werden.') {
    throw new Error('Ladefehler müssen einen sicheren Hinweis liefern.');
}

const loading = createRuntime({readyState: 'loading'});
loading.documentListeners.get('DOMContentLoaded')();
await tick();
if (loading.root.children.length !== 1) throw new Error('Das Icon-Admin initialisiert nicht nach DOMContentLoaded.');

console.log('OrgSuite suite icon admin JavaScript smoke passed');
