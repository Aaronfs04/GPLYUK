import { test, expect } from '@playwright/test';
import { LoginPage } from '../pages/LoginPage.js';

test.describe('Security Stealth 404, Pending Gate & Admin CMS Pages', () => {
    test('unauthenticated guest gets Stealth 404 on admin routes', async ({ request }) => {
        expect((await request.get('/admin/kegiatan')).status()).toBe(404);
        expect((await request.get('/admin/users')).status()).toBe(404);
        expect((await request.get('/admin/rekrutmen')).status()).toBe(404);
    });

    test('pending user redirects to /daftar-relawan and admin can open all admin modules', async ({ browser }) => {
        // Pending user flow
        const pendingContext = await browser.newContext();
        const pendingPage = await pendingContext.newPage();
        const pendingLogin = new LoginPage(pendingPage);
        await pendingLogin.login('pending@gplyuk.com');
        await expect(pendingPage).toHaveURL(/\/daftar-relawan/);
        await pendingContext.close();

        // Admin views all CMS & user modules cleanly
        const adminContext = await browser.newContext();
        const adminPage = await adminContext.newPage();
        const errors = [];
        adminPage.on('pageerror', (e) => errors.push(e.message));

        const adminLogin = new LoginPage(adminPage);
        await adminLogin.login('admin@gplyuk.com');

        for (const path of ['/admin/kegiatan', '/admin/rekrutmen', '/admin/users', '/admin/cms/org-members', '/admin/cms/articles']) {
            await adminPage.goto(path);
            await expect(adminPage.locator('h1, h2').first()).toBeVisible();
        }

        expect(errors).toEqual([]);
        await adminContext.close();
    });
});
