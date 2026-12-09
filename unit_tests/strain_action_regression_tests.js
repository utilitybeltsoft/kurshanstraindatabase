// Run with: node unit_tests/strain_action_regression_tests.js
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

function fixture() {
    const requests = [], alerts = [], timers = [];
    let reloads = 0;
    const element = (id, tagName = 'BUTTON') => ({
        id, tagName, disabled: false, dataset: {}, listeners: {},
        addEventListener(type, callback) { this.listeners[type] = callback; }
    });
    const handoff = element('handoff-button-row-1-strainid-1286-strain_name-PTK856');
    const ok = element('ok-button');
    const cancel = element('cancel-button');
    const dialog = {showModal() {}, close() {}};
    const elements = {
        [handoff.id]: handoff, 'ok-button': ok, 'cancel-button': cancel,
        confirmation_dialog: dialog, confirmation_string: {}, textareaID: {}
    };
    const jquery = () => ({prop() { return false; }, html() {}});
    jquery.ajax = (options) => new Promise((resolve, reject) => requests.push({options, resolve, reject}));
    const context = vm.createContext({
        $: jquery,
        document: {
            getElementById: id => elements[id],
            querySelector: () => ({value: 'fixture-token'}),
            querySelectorAll: selector => selector === '.handoff' ? [handoff] : []
        },
        window: {location: {reload() { reloads++; }}, alert: message => alerts.push(message)},
        console: {log() {}, error() {}},
        setTimeout: callback => timers.push(callback)
    });
    vm.runInContext(fs.readFileSync(path.join(__dirname, '../js/start-javascript.js'), 'utf8'), context);
    context.handleStrainButtons();
    const click = async () => {
        await handoff.listeners.click({target: handoff});
        return ok.listeners.click({preventDefault() {}});
    };
    return {context, click, requests, alerts, timers, handoff, ok, cancel, reloads: () => reloads};
}

async function run() {
    const slow = fixture();
    const pending = slow.click();
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(slow.requests.length, 1);
    assert.equal(slow.requests[0].options.data.strainID, '1286');
    assert.equal(slow.requests[0].options.data.csrf_token, 'fixture-token');
    assert.equal(slow.requests[0].options.dataType, 'json');
    assert.equal(slow.ok.disabled, true);
    assert.equal(slow.handoff.disabled, true);
    for (const timer of slow.timers) timer();
    assert.equal(slow.reloads(), 0, 'A pending save must not trigger a timed reload');
    await slow.ok.listeners.click({preventDefault() {}});
    assert.equal(slow.requests.length, 1, 'Duplicate confirmation must not send another save');
    slow.requests[0].resolve({success: true});
    await pending;
    assert.equal(slow.reloads(), 1, 'Reload only after the save is confirmed');

    for (const error of [{status: 403}, {status: 500, responseJSON: {request_id: 'test-ref'}}, {status: 0}]) {
        const failed = fixture();
        const pending = failed.click();
        await new Promise(resolve => setImmediate(resolve));
        failed.requests[0].reject(error);
        await pending;
        assert.equal(failed.reloads(), 0);
        assert.equal(failed.alerts.length, 1, 'Save failures must be visible');
        if (error.status === 403) assert.match(failed.alerts[0], /sign in again/);
        if (error.status === 500) assert.match(failed.alerts[0], /test-ref/);
        assert.equal(failed.ok.disabled, false);
        assert.equal(failed.handoff.disabled, false);
    }

    const unconfirmed = fixture();
    const pendingUnconfirmed = unconfirmed.click();
    await new Promise(resolve => setImmediate(resolve));
    unconfirmed.requests[0].resolve({success: false});
    await pendingUnconfirmed;
    assert.equal(unconfirmed.reloads(), 0);
    assert.equal(unconfirmed.alerts.length, 1);

    const cancel = fixture();
    let prevented = false;
    cancel.cancel.listeners.click({preventDefault() { prevented = true; }});
    assert.equal(prevented, true, 'Cancel must use its explicit event argument');
    assert.equal(cancel.requests.length, 0);
    console.log('PASS: delayed saves, duplicate confirmation, HTTP/network errors, unconfirmed saves, and cancellation.');
}

run().catch(error => { console.error(error); process.exitCode = 1; });
