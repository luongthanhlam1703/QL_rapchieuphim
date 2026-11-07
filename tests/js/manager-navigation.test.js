import test from 'node:test';
import assert from 'node:assert/strict';
import { isManagerUrl } from '../../public/js/manager-layout.js';

const origin = 'http://127.0.0.1:8000';
const managed = path => isManagerUrl(new URL(path, origin), origin, '/staff/quan-ly', '/staff/thong-bao');

test('manager tabs, filters, paging and personal notifications use partial navigation', () => {
    for (const path of ['/staff/quan-ly', '/staff/quan-ly/nhan-su', '/staff/quan-ly/lich-tuan?ngay=2026-11-02', '/staff/quan-ly/yeu-cau-ca?page=2', '/staff/quan-ly/thong-ke?nam=2026#stats-staff', '/staff/thong-bao?page=2']) {
        assert.equal(managed(path), true, path);
    }
});

test('authentication, admin, staff workflows and foreign destinations remain native', () => {
    for (const path of ['/staff/login', '/staff/logout', '/admin/thong-ke', '/staff/ban-ve', '/staff/quan-ly-other', '/staff/thong-bao/id/doc', 'https://other.test/staff/quan-ly', '/']) {
        assert.equal(managed(path), false, path);
    }
});

test('manager navigation respects an application installed in a subdirectory', () => {
    assert.equal(isManagerUrl(new URL('/cinema/staff/quan-ly/nhan-su', origin), origin, '/cinema/staff/quan-ly/', '/cinema/staff/thong-bao'), true);
    assert.equal(isManagerUrl(new URL('/staff/quan-ly/nhan-su', origin), origin, '/cinema/staff/quan-ly', '/cinema/staff/thong-bao'), false);
});
