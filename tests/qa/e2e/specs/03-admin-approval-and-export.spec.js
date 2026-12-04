import { test, expect } from '@playwright/test';
import { LoginPage } from '../pages/LoginPage.js';
import { AdminRegistrantsPage } from '../pages/AdminRegistrantsPage.js';

test.describe('Admin Guest Approval & Official 10-Column Export (GPL-106, GPL-98)', () => {
    test('Admin accepts pending guest, sees WhatsApp/Export buttons, and downloads valid CSV & XLSX', async ({ page }) => {
        const loginPage = new LoginPage(page);
        const registrants = new AdminRegistrantsPage(page);

        await loginPage.login('admin@gplyuk.com');
        await expect(page).toHaveURL(/\/admin\/kegiatan/);

        await registrants.goto(1);
        const quotaBefore = await registrants.getRemainingQuota();

        await expect(registrants.exportCsvLink).toBeVisible();
        await expect(registrants.exportXlsxLink).toBeVisible();
        await expect(page.getByRole('link', { name: 'WhatsApp' }).first()).toBeVisible();
        await expect(registrants.rejectButtons.first()).toBeVisible();

        await registrants.acceptFirstPendingGuest();
        expect(await registrants.getRemainingQuota()).toBe(quotaBefore - 1);

        // Verify CSV 10 official columns per AGENTS.md §7.6
        const csvRes = await page.request.get('/admin/kegiatan/1/export?format=csv');
        expect(csvRes.status()).toBe(200);
        const csvText = await csvRes.text();
        for (const header of [
            'No Tiket Registrasi',
            'Nama Lengkap',
            'Tipe Peserta',
            'Divisi / Asal Instansi',
            'Nomor WhatsApp',
            'Email',
            'Jawaban Form Kustom',
            'Status Seleksi',
            'Status Kehadiran Lapangan',
            'Waktu Check-In Presensi',
        ]) {
            expect(csvText).toContain(header);
        }

        // Verify genuine OOXML .xlsx binary (PK Zip signature)
        const xlsxRes = await page.request.get('/admin/kegiatan/1/export?format=xlsx');
        expect(xlsxRes.status()).toBe(200);
        expect(xlsxRes.headers()['content-type']).toContain(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
        const buf = await xlsxRes.body();
        expect(buf[0]).toBe(0x50); // 'P'
        expect(buf[1]).toBe(0x4b); // 'K'
        expect(buf.length).toBeGreaterThan(500);
    });
});
