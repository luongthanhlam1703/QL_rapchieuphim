import { test } from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import fs from 'node:fs';
const source = fs.readFileSync(new URL('../../public/js/usher.js', import.meta.url), 'utf8');
const tick = () => new Promise(resolve => setImmediate(resolve));
function setup(fetch) {
    const events = {}, handlers = {};
    const element = () => ({ dataset: {}, children: [], setAttribute() {}, removeAttribute() {},
        replaceChildren(...nodes) { this.children = nodes; }, append(child) { this.children.push(child); }, addEventListener() {} });
    const root = element(); root.dataset = { scanUrl: 'http://localhost/staff/soat-ve/quet', listUrl: 'http://localhost/staff/soat-ve', token: 'csrf' };
    root.addEventListener = (name, callback) => { handlers[name] = callback; };
    root.querySelector = () => null;
    const result = element(), data = element(), status = element();
    const code = { value: 'TICKET-22' }, show = { value: '12' }, button = {};
    const els = { 'usher-workspace': root, 'usher-result': result, 'usher-data': data, 'usher-data-status': status,
        'usher-code': code, 'usher-show': show, 'usher-date': element() };
    const document = { getElementById: id => els[id], querySelector: () => button, createElement: element,
        addEventListener: (name, callback) => { events[name] = callback; } };
    class DOMParser { parseFromString() { return { getElementById: () => ({ childNodes: ['refreshed counts'] }) }; } }
    vm.runInNewContext(source, { document, fetch, URL, URLSearchParams, AbortController, DOMParser,
        location: { href: 'http://localhost/staff/soat-ve', origin: 'http://localhost', assign() {} },
        history: { pushState() {} }, window: { addEventListener() {} }, setInterval() {} });
    return { result, data, events, button };
}
const okTicket = { code: 'TICKET-22', customer: '<Tên khách>', movie: 'Phim', room: 'Phòng 1', seat: 'A1', show: '18:00', scanned_at: '17:01' };
const listResponse = { ok: true, url: 'http://localhost/staff/soat-ve', text: async () => 'html' };

test('valid scan posts once, shows the server result and refreshes only ticket data', async () => {
    const calls = [];
    let resolveScan;
    const h = setup((url, options) => {
        calls.push({ url, options });
        return options.method === 'POST' ? new Promise(resolve => { resolveScan = resolve; }) : Promise.resolve(listResponse);
    });
    h.events['usher:scan']({ detail: { code: 'ticket-22' } });
    h.events['usher:scan']({ detail: { code: 'ticket-22' } });
    assert.equal(calls.length, 1);
    assert.equal(JSON.parse(calls[0].options.body).ma_ve, 'TICKET-22');
    assert.equal(JSON.parse(calls[0].options.body).suat_chieu_id, '12');
    assert.equal(calls[0].options.headers['X-CSRF-TOKEN'], 'csrf');
    resolveScan({ ok: true, json: async () => ({ message: 'Đã vào rạp', ticket: okTicket }) });
    await tick();
    assert.equal(h.result.dataset.kind, 'success');
    assert.equal(h.result.children[0].textContent, 'Đã vào rạp');
    assert.match(h.result.children[1].textContent, /<Tên khách>/);
    assert.deepEqual(h.data.children, ['refreshed counts']);
    assert.equal(calls.filter(call => call.options.method === 'POST').length, 1);
    assert.equal(h.button.disabled, false);
});

test('duplicate or invalid scan is shown as failure and does not claim admission', async () => {
    const h = setup(async (_url, options) => options.method === 'POST'
        ? { ok: false, status: 422, json: async () => ({ errors: { ma_ve: ['Vé đã vào rạp'] } }) } : listResponse);
    h.events['usher:scan']({ detail: { code: 'TICKET-22' } });
    await tick();
    assert.equal(h.result.dataset.kind, 'error');
    assert.equal(h.result.children[0].textContent, 'Vé đã vào rạp');
    assert.equal(h.result.children.length, 1);
});

test('uncertain network outcome never retries an admission POST automatically', async () => {
    let requests = 0;
    const h = setup(async () => { requests++; throw new Error('connection lost'); });
    h.events['usher:scan']({ detail: { code: 'TICKET-22' } });
    await tick();
    assert.equal(requests, 1);
    assert.equal(h.result.dataset.kind, 'error');
    assert.match(h.result.children[0].textContent, /không tự gửi lại/);
});
