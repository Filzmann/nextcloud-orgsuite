import {readFileSync} from 'node:fs';
import vm from 'node:vm';

const sourceUrl = new URL('../../js/suite-label-admin.js', import.meta.url);
const source = readFileSync(sourceUrl, 'utf8');

for (const contract of [
    "OC.generateUrl('/apps/orgsuite/api/admin/suite-label')", "document.createElement('section')",
    "document.createElement('form')", "document.createElement('label')", "document.createElement('input')",
    "document.createElement('button')", "'requesttoken': window.OC.requestToken", "method: 'POST'", 'aria-live',
    "'flzLabel'", "'brLabel'", "'dsLabel'", 'if (flzAvailable) body.flzLabel = flzField.input.value.trim();', 'if (brAvailable) body.brLabel = brField.input.value.trim();', 'if (dsAvailable) body.dsLabel = dsField.input.value.trim();',
]) {
    if (!source.includes(contract)) throw new Error(`Suite-Bezeichnungs-Adminvertrag fehlt: ${contract}`);
}
if (source.includes('.innerHTML')) throw new Error('Die Suite-Bezeichnungen dürfen nicht per innerHTML ausgegeben werden.');

class FakeElement {
    constructor(tagName) {
        this.tagName = tagName;
        this.children = [];
        this.listeners = new Map();
        this.attributes = new Map();
    }
    append(...children) { this.children.push(...children); }
    setAttribute(name, value) { this.attributes.set(name, value); }
    addEventListener(type, listener) { this.listeners.set(type, listener); }
    async trigger(type) { return this.listeners.get(type)?.({preventDefault: () => {}}); }
}

const tick = () => new Promise(resolve => setImmediate(resolve));
const response = (data, ok = true, status = 200) => ({ok, status, json: async () => data});
const defaultSettings = {
    flzLabel: 'Filzmann',
    brLabel: 'BR',
    dsLabel: 'Datenschutz',
    suites: {
        flz: {available: true, customIcon: false, iconUrl: '/apps/orgsuite/icon/flz.svg'},
        br: {available: true, customIcon: false, iconUrl: '/apps/orgsuite/icon/br.svg'},
        ds: {available: true, customIcon: false, iconUrl: '/apps/orgsuite/icon/ds.svg'},
    },
};
const createRuntime = ({responses = [response(defaultSettings)], readyState = 'complete'} = {}) => {
    const root = new FakeElement('main');
    const documentListeners = new Map();
    const requests = [];
    const document = {
        readyState,
        createElement: tagName => new FakeElement(tagName),
        getElementById: id => id === 'orgsuite-admin' ? root : null,
        addEventListener: (type, listener) => documentListeners.set(type, listener),
    };
    const fetch = async (url, options) => {
        requests.push({url, options});
        const next = responses.shift();
        if (next instanceof Error || typeof next === 'string') throw next;
        return next;
    };
    vm.runInNewContext(source, {
        window: {OC: {generateUrl: path => path, requestToken: 'token'}}, document, fetch, console,
    }, {filename: sourceUrl.pathname});
    return {root, requests, responses, documentListeners};
};

vm.runInNewContext(source, {
    window: {OC: {generateUrl: path => path, requestToken: 'token'}},
    document: {readyState: 'complete', getElementById: () => null, addEventListener: () => {}},
    fetch: async () => {}, console,
}, {filename: sourceUrl.pathname});

const runtime = createRuntime();
await tick();
const section = runtime.root.children[0];
const notice = section.children[2];
const form = section.children[3];
const flzInput = form.children[0].children[1];
const brInput = form.children[1].children[1];
const dsInput = form.children[2].children[1];
const save = form.children[3];
if (flzInput.value !== 'Filzmann' || brInput.value !== 'BR' || dsInput.value !== 'Datenschutz' || flzInput.maxLength !== 40 || brInput.maxLength !== 40 || dsInput.maxLength !== 40 || save.disabled) {
    throw new Error('Die vorhandenen Suite-Bezeichnungen werden nicht als bedienbarer Ausgangszustand geladen.');
}
if (form.children[0].hidden || form.children[1].hidden || form.children[2].hidden) {
    throw new Error('Verfügbare Suites müssen sichtbar sein.');
}

flzInput.value = 'FLZ Demo';
brInput.value = 'Personalrat';
dsInput.value = 'Datenschutz X';
runtime.responses.push(response({flzLabel: 'FLZ Demo', brLabel: 'Personalrat', dsLabel: 'Datenschutz X'}));
await form.trigger('submit');
const saved = runtime.requests.at(-1);
const savedBody = JSON.parse(saved.options.body);
if (saved.url !== '/apps/orgsuite/api/admin/suite-label' || saved.options.method !== 'POST'
    || saved.options.headers.requesttoken !== 'token' || savedBody.flzLabel !== 'FLZ Demo' || savedBody.brLabel !== 'Personalrat' || savedBody.dsLabel !== 'Datenschutz X'
    || notice.textContent !== 'Menübezeichnung gespeichert.' || save.disabled) {
    throw new Error('Die Suite-Bezeichnungen werden nicht vollständig und CSRF-geschützt gespeichert.');
}

runtime.responses.push(response({error: 'Ungültig'}, false, 400));
await form.trigger('submit');
if (notice.textContent !== 'Ungültig' || save.disabled) throw new Error('Validierungsfehler bleiben nicht verständlich und bedienbar.');

const failed = createRuntime({responses: ['offline']});
await tick();
const failedSection = failed.root.children[0];
const failedForm = failedSection.children[3];
if (failedSection.children[2].textContent !== 'Menübezeichnung konnte nicht geladen werden.'
    || !failedForm.children[0].children[1].disabled || !failedForm.children[1].children[1].disabled || !failedForm.children[2].children[1].disabled || !failedForm.children[3].disabled) {
    throw new Error('Ladefehler hinterlassen keinen sicheren deaktivierten Zustand.');
}

// Nicht verfügbare Suite: Feld wird ausgeblendet und nicht gespeichert.
const brHidden = createRuntime({responses: [response({...defaultSettings, suites: {...defaultSettings.suites, br: {available: false, customIcon: false, iconUrl: '/apps/orgsuite/icon/br.svg'}}})]});
await tick();
const hiddenForm = brHidden.root.children[0].children[3];
if (hiddenForm.children[1].hidden !== true || hiddenForm.children[1].children[1].disabled !== true || hiddenForm.children[2].hidden !== false) {
    throw new Error('Eine nicht verfügbare Suite muss ausgeblendet und deaktiviert werden.');
}
hiddenForm.children[0].children[1].value = 'FLZ Demo';
brHidden.responses.push(response({flzLabel: 'FLZ Demo', brLabel: 'BR', dsLabel: 'Datenschutz'}));
await hiddenForm.trigger('submit');
const partialBody = JSON.parse(brHidden.requests.at(-1).options.body);
if (!('flzLabel' in partialBody) || 'brLabel' in partialBody || !('dsLabel' in partialBody)) {
    throw new Error('Nicht verfügbare Suites dürfen nicht mitgespeichert werden.');
}

const loading = createRuntime({readyState: 'loading'});
loading.documentListeners.get('DOMContentLoaded')();
await tick();
if (loading.root.children.length !== 1) throw new Error('Die Suite-Administration initialisiert nicht nach DOMContentLoaded.');

console.log('OrgSuite suite label admin JavaScript smoke passed');
