import { test } from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import fs from 'node:fs';

const script = fs.readFileSync(new URL('../../public/js/cashier-navigation.js', import.meta.url), 'utf8');
function harness(fetcher, service = false) {
    const listeners = {}, windowListeners = {}, attributes = new Map();
    const content = {
        childNodes: [], contains: () => true,
        setAttribute: (k, v) => attributes.set(k, v), removeAttribute: k => attributes.delete(k),
        hasAttribute: k => attributes.has(k), querySelector: () => null, querySelectorAll: () => [],
        replaceChildren(...nodes) { this.childNodes = nodes; },
    };
    const status = { setAttribute() {} }, heading = {};
    const location = { href: 'http://localhost/staff/thu-ngan', origin: 'http://localhost', assign() {}, reload() {} };
    const pushes = [], events = [];
    const document = {
        title: 'Thu ngân · CineViet', body: { classList: { remove() {}, contains: name => service && name === 'service-shell' } },
        getElementById: id => id === (service ? 'service-live-content' : 'cashier-live-content') ? content : id === 'seller-navigation-status' ? status : { setAttribute() {} },
        querySelector: () => heading, querySelectorAll: () => [],
        addEventListener: (name, callback) => { listeners[name] = callback; },
        dispatchEvent(event) { events.push(event.type); listeners[event.type]?.(event); },
    };
    const history = {
        pushState(_state, _title, url) { pushes.push(url); location.href = url; },
        replaceState(_state, _title, url) { location.href = url; },
    };
    class DOMParser {
        parseFromString(text) {
            return { title: 'Chi tiết đơn · CineViet', getElementById: () => ({ childNodes: [text] }) };
        }
    }
    vm.runInNewContext(script, {
        document, location, history, URL, URLSearchParams, AbortController, DOMParser, fetch: fetcher,
        FormData: class { constructor(form) { this.form = form; } },
        CustomEvent: class { constructor(type, options) { this.type = type; this.detail = options?.detail; } },
        window: { addEventListener: (name, callback) => { windowListeners[name] = callback; }, print() {} },
        setInterval() {}, requestAnimationFrame: callback => callback(),
    });
    return { listeners, document, content, pushes, status, events };
}
const tick = () => new Promise(resolve => setImmediate(resolve));
const response = (url, text = 'new content') => ({ ok: true, url, text: async () => text });

test('QR lookup follows the server redirect and only replaces live content', async () => {
    let request;
    const h = harness(async (url, options) => {
        request = { url, options };
        return response('http://localhost/staff/thu-ngan/22');
    });
    const original = h.content;
    h.document.dispatchEvent({ type: 'cashier:navigate', detail: { url: 'http://localhost/staff/thu-ngan?q=CV000022' } });
    await tick();
    assert.equal(request.options.method, 'GET');
    assert.equal(h.content, original);
    assert.deepEqual(h.content.childNodes, ['new content']);
    assert.deepEqual(h.pushes, ['http://localhost/staff/thu-ngan/22']);
    assert.ok(h.events.includes('cashier:leaving'));
    assert.ok(h.events.includes('cashier:updated'));
});

test('a slow old request cannot overwrite the newer tab', async () => {
    const pending = [];
    const h = harness(url => new Promise(resolve => pending.push({ url, resolve })));
    for (const tab of ['hoan_tat', 'can_hoan_tien']) h.document.dispatchEvent({ type: 'cashier:navigate', detail: { url: `http://localhost/staff/thu-ngan?tab=${tab}` } });
    pending[1].resolve(response(pending[1].url, 'newest'));
    await tick();
    pending[0].resolve(response(pending[0].url, 'stale'));
    await tick();
    assert.deepEqual(h.content.childNodes, ['newest']);
    assert.equal(h.pushes.length, 1);
});

test('payment is sent once and never automatically retried on a network failure', async () => {
    let reject, calls = 0;
    const h = harness(() => { calls++; return new Promise((_resolve, fail) => { reject = fail; }); });
    const form = { action: 'http://localhost/staff/thu-ngan/22/xac-nhan', method: 'post' };
    const submit = () => h.listeners.submit({ target: form, preventDefault() {} });
    submit(); submit();
    assert.equal(calls, 1);
    reject(new Error('connection lost'));
    await tick();
    assert.equal(calls, 1);
    assert.match(h.status.textContent, /kiểm tra trạng thái đơn/);
    assert.deepEqual(h.content.childNodes, []);
});

test('service lookup and delivery update the service content without replacing its shell', async () => {
    const requests = [];
    const h = harness(async (url, options) => {
        requests.push({ url, options });
        return response('http://localhost/staff/dich-vu/tra-cuu?ma_ve=TEST22', 'service result');
    }, true);
    const form = { action: 'http://localhost/staff/dich-vu/tra-cuu', method: 'get' };
    // The lookup link uses the same navigation event as a GET form after serialization.
    h.document.dispatchEvent({ type: 'cashier:navigate', detail: { url: form.action + '?ma_ve=TEST22' } });
    await tick();
    assert.deepEqual(h.content.childNodes, ['service result']);
    h.listeners.submit({ target: { action: 'http://localhost/staff/dich-vu/7/giao', method: 'post' }, preventDefault() {} });
    await tick();
    assert.equal(requests.length, 2);
    assert.equal(requests[1].options.method, 'POST');
    assert.equal(requests[1].options.body.form.action, 'http://localhost/staff/dich-vu/7/giao');
    assert.deepEqual(h.content.childNodes, ['service result']);
});

test('cash refund form follows the detail redirect and is not posted twice while pending', async () => {
    let resolve, count = 0;
    const h = harness(() => { count++; return new Promise(done => { resolve = done; }); });
    const form = { action: 'http://localhost/staff/thu-ngan/22/hoan-tien', method: 'post' };
    h.listeners.submit({ target: form, preventDefault() {} });
    h.listeners.submit({ target: form, preventDefault() {} });
    assert.equal(count, 1);
    resolve(response('http://localhost/staff/thu-ngan/22', 'refund receipt'));
    await tick();
    assert.deepEqual(h.content.childNodes, ['refund receipt']);
    assert.deepEqual(h.pushes, ['http://localhost/staff/thu-ngan/22']);
});
