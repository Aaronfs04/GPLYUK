import { defineConfig } from '@playwright/test';
import path from 'path';

export default defineConfig({
    testDir: './tests/qa/e2e/specs',
    fullyParallel: false,
    workers: 1,
    timeout: 30_000,
    expect: {
        timeout: 10_000,
    },
    reporter: [
        ['list'],
        ['html', { outputFolder: 'playwright-report', open: 'never' }],
    ],
    use: {
        baseURL: 'http://127.0.0.1:8019',
        channel: 'chrome',
        headless: true,
        viewport: { width: 1280, height: 800 },
        screenshot: 'only-on-failure',
        trace: 'retain-on-failure',
    },
    webServer: {
        command: 'php artisan serve --host=127.0.0.1 --port=8019',
        url: 'http://127.0.0.1:8019',
        reuseExistingServer: false,
        timeout: 30_000,
        env: {
            ...process.env,
            APP_URL: 'http://127.0.0.1:8019',
            DB_CONNECTION: 'sqlite',
            DB_DATABASE: path.resolve('database/database.sqlite'),
            APP_ENV: 'local',
            SESSION_DRIVER: 'database',
            CACHE_STORE: 'array',
        },
    },
});
