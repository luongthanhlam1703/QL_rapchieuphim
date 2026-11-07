import test from 'node:test';
import assert from 'node:assert/strict';
import { createAccountNavigator, isAccountUrl } from '../../public/js/account-navigation.js';

function harness(fetchPage) {
    const rendered = [];
    const committed = [];
    const loading = [];
    const errors = [];
    const navigate = createAccountNavigator({
        fetchPage,
        renderPage: page => rendered.push(page),
        commitPage: (page, options) => committed.push({ page, options }),
        setLoading: value => loading.push(value),
        reportError: (error, url) => errors.push({ error, url }),
    });
    return { navigate, rendered, committed, loading, errors };
}

test('only the four same-origin account pages use partial navigation', () => {
    const origin = 'https://cinema.test';
    for (const path of ['/profile#password-form', '/phim-xem-sau?page=2', '/ve-cua-toi', '/lich-su-giao-dich?keyword=movie']) {
        assert.equal(isAccountUrl(new URL(path, origin), origin), true);
    }
    for (const path of ['/ve-cua-toi/12', '/dat-ve/thanh-toan', '/logout', 'https://other.test/profile']) {
        assert.equal(isAccountUrl(new URL(path, origin), origin), false);
    }
    assert.equal(isAccountUrl(new URL('/cinema/profile', origin), origin, ['/cinema/profile']), true);
});

test('successful navigation commits history only after content is available', async () => {
    const page = { title: 'Tickets' };
    const app = harness(async () => page);
    assert.equal(await app.navigate('/ve-cua-toi'), true);
    assert.deepEqual(app.rendered, [page]);
    assert.deepEqual(app.committed, [{ page, options: {} }]);
    assert.deepEqual(app.loading, [true, false]);
    assert.equal(app.errors.length, 0);
});

test('a slow previous tab cannot replace the last clicked tab even if fetch ignores abort', async () => {
    const requests = [];
    const app = harness((url, signal) => new Promise(resolve => requests.push({ url, signal, resolve })));
    const first = app.navigate('/phim-xem-sau');
    const second = app.navigate('/ve-cua-toi');
    assert.equal(requests[0].signal.aborted, true);
    const tickets = { title: 'Tickets' };
    requests[1].resolve(tickets);
    assert.equal(await second, true);
    requests[0].resolve({ title: 'Saved movies' });
    assert.equal(await first, false);
    assert.deepEqual(app.rendered, [tickets]);
    assert.deepEqual(app.loading, [true, true, false]);
    assert.equal(app.committed.length, 1);
});

test('failed requests preserve current content and history and can be retried', async () => {
    let attempts = 0;
    const app = harness(async () => {
        if (++attempts === 1) throw new Error('Offline');
        return { title: 'History' };
    });
    assert.equal(await app.navigate('/lich-su-giao-dich'), false);
    assert.equal(app.rendered.length, 0);
    assert.equal(app.committed.length, 0);
    assert.equal(app.errors.length, 1);
    assert.deepEqual(app.loading, [true, false]);
    assert.equal(await app.navigate('/lich-su-giao-dich'), true);
    assert.equal(app.committed.length, 1);
});

test('back navigation passes restoration state without requesting a new history entry', async () => {
    const app = harness(async () => ({ title: 'Profile' }));
    await app.navigate('/profile', { popstate: true, scrollY: 230 });
    assert.deepEqual(app.committed[0].options, { popstate: true, scrollY: 230 });
});

test('session redirects and cancelled requests do not display network errors', async () => {
    for (const error of [Object.assign(new Error(), { redirecting: true }), Object.assign(new Error(), { name: 'AbortError' })]) {
        const app = harness(async () => { throw error; });
        assert.equal(await app.navigate('/profile'), false);
        assert.equal(app.errors.length, 0);
        assert.equal(app.rendered.length, 0);
        assert.deepEqual(app.loading, [true, false]);
    }
});
