import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8019';

export const options = {
    vus: 1,
    iterations: 5,
    thresholds: {
        http_req_failed: ['rate<0.01'],
        http_req_duration: ['p(95)<500'],
    },
};

const PUBLIC_PATHS = [
    '/',
    '/tentang-kami',
    '/kegiatan',
    '/struktur-organisasi',
    '/artikel',
    '/kegiatan/aksi-tanam-mangrove-bersih-pesisir-hari-ini',
];

export default function () {
    for (const path of PUBLIC_PATHS) {
        const res = http.get(`${BASE_URL}${path}`);
        check(res, {
            [`GET ${path} status 200`]: (r) => r.status === 200,
        });
    }
    sleep(0.5);
}
