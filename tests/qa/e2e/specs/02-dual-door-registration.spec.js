import { test, expect } from '@playwright/test';
import { LoginPage } from '../pages/LoginPage.js';
import { EventDetailPage } from '../pages/EventDetailPage.js';

test.describe('Dual-Door Event Registration (GPL-108)', () => {
    test('Door 1 guest registers as pending without deducting quota, and is blocked on internal events', async ({ page }) => {
        const eventDetail = new EventDetailPage(page);

        await eventDetail.goto('aksi-tanam-mangrove-bersih-pesisir-hari-ini');
        const quotaBefore = await eventDetail.getRemainingQuota();

        await eventDetail.registerAsGuest({
            name: 'Playwright Guest',
            email: 'playwright.guest@example.com',
            wa: '081298765432',
        });

        await eventDetail.expectFlashSuccess('Pendaftaran berhasil dikirim!');
        await expect(eventDetail.guestName).toHaveValue('');
        expect(await eventDetail.getRemainingQuota()).toBe(quotaBefore);

        // Guest blocked on internal event
        await eventDetail.goto('rapat-koordinasi-pelatihan-relawan-internal-gpl');
        await expect(page.getByText(/khusus untuk relawan terdaftar/i)).toBeVisible();
        await expect(eventDetail.submitButton).toHaveCount(0);
    });

    test('Door 2 volunteer registers on internal event atomically and decrements quota by 1', async ({ page }) => {
        const loginPage = new LoginPage(page);
        const eventDetail = new EventDetailPage(page);

        await loginPage.login('volunteer@gplyuk.com');
        await expect(page).toHaveURL(/\/dashboard\/relawan/);

        await eventDetail.goto('rapat-koordinasi-pelatihan-relawan-internal-gpl');
        const quotaBefore = await eventDetail.getRemainingQuota();

        await eventDetail.registerAsVolunteer();

        await eventDetail.expectFlashSuccess('berhasil terdaftar');
        await expect(page.getByText('Anda sudah terdaftar pada kegiatan ini.')).toBeVisible();
        expect(await eventDetail.getRemainingQuota()).toBe(quotaBefore - 1);
    });
});
