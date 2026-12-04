import http from 'k6/http';
import { check } from 'k6';

const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8019';
const EVENT_SLUG = __ENV.EVENT_SLUG || 'aksi-tanam-mangrove-bersih-pesisir-hari-ini';

// Tests concurrent Door 1 guest registration under CSRF session protection.
// On Staging (MySQL InnoDB), point TARGET_VUS > remaining quota to validate lockForUpdate() overbooking protection.
export const options = {
    scenarios: {
        concurrent_registrations: {
            executor: 'per-vu-iterations',
            vus: Number(__ENV.VUS || 5),
            iterations: 1,
            maxDuration: '30s',
        },
    },
    thresholds: {
        checks: ['rate>0.99'],
    },
};

export default function () {
    // 1. Fetch public event page to establish session + XSRF-TOKEN cookie
    const pageRes = http.get(`${BASE_URL}/kegiatan/${EVENT_SLUG}`);
    check(pageRes, {
        'GET event detail 200': (r) => r.status === 200,
    });

    const jar = http.cookieJar();
    const cookies = jar.cookiesForURL(`${BASE_URL}/`);
    const rawToken = cookies['XSRF-TOKEN'] ? cookies['XSRF-TOKEN'][0] : '';
    const xsrfToken = decodeURIComponent(rawToken);

    const uniqueSuffix = `${__VU}_${Date.now()}`;
    const payload = JSON.stringify({
        guest_name: `K6 Concurrent User ${__VU}`,
        guest_email: `k6.user.${uniqueSuffix}@example.com`,
        guest_wa: `0812${String(10000000 + __VU).slice(-8)}`,
        commitment_agreed: true,
        answers: {},
    });

    // 2. Submit registration concurrently (redirects 302 back on success; must never return 500 or 419)
    const postRes = http.post(`${BASE_URL}/kegiatan/${EVENT_SLUG}/daftar`, payload, {
        redirects: 0,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'text/html, application/xhtml+xml',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken,
            'X-Inertia': 'true',
        },
    });

    check(postRes, {
        'POST registration handled without 500 or 419': (r) => r.status >= 200 && r.status < 400,
    });
}
