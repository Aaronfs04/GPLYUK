import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8019';
const TARGET_VUS = Number(__ENV.TARGET_VUS || 5);

// Note: Single-threaded local `php artisan serve` on Windows serializes 5 VUs (~300ms/req -> ~1.56s p95),
// so local default uses P95_SLA_MS=2000. On Staging/Production (Nginx + PHP-FPM + MySQL InnoDB), set TARGET_VUS=50 and P95_SLA_MS=300.
const P95_SLA_MS = Number(__ENV.P95_SLA_MS || 2000);

export const options = {
    stages: [
        { duration: '5s', target: TARGET_VUS },
        { duration: '8s', target: TARGET_VUS },
        { duration: '3s', target: 0 },
    ],
    thresholds: {
        http_req_failed: ['rate<0.01'],
        http_req_duration: [`p(95)<${P95_SLA_MS}`],
    },
};

export default function () {
    const routes = [
        '/',
        '/kegiatan',
        '/kegiatan/aksi-tanam-mangrove-bersih-pesisir-hari-ini',
        '/struktur-organisasi',
        '/artikel',
    ];

    for (const route of routes) {
        const res = http.get(`${BASE_URL}${route}`);
        check(res, {
            [`${route} returns 200`]: (r) => r.status === 200,
        });
        sleep(0.2);
    }
}
