import { test, expect } from '@playwright/test';

test.describe('Public Showcase & Content Flows', () => {
    test('landing, about us, event catalog, org structure, and articles render cleanly', async ({ page }) => {
        const errors = [];
        page.on('pageerror', (err) => errors.push(err.message));
        page.on('console', (msg) => {
            if (msg.type() === 'error') errors.push(msg.text());
        });

        // 1. Landing Page
        await page.goto('/');
        await expect(page.getByRole('heading', { name: /Gerakan Peduli Lingkungan/i })).toBeVisible();
        await expect(page.getByText('Relawan Aktif')).toBeVisible();

        // 2. Tentang Kami (/tentang-kami)
        await page.getByRole('link', { name: 'Tentang Kami' }).click();
        await expect(page).toHaveURL(/\/tentang-kami/);
        await expect(page.getByRole('heading', { name: /Tentang Green Planet Leaders/i })).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Visi' })).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Misi' })).toBeVisible();

        // 3. Katalog Kegiatan + Filter Search
        await page.goto('/kegiatan');
        await expect(page.getByRole('heading', { name: /Aksi & Kegiatan Lingkungan/i })).toBeVisible();
        await page.locator('input[placeholder*="Cari kegiatan"]').fill('Mangrove');
        await page.getByRole('button', { name: 'Cari' }).click();
        await expect(page.getByText(/Aksi Tanam Mangrove/)).toBeVisible();

        // 4. Struktur Organisasi Dinamis & Dropdown Periode
        await page.goto('/struktur-organisasi');
        await expect(page.getByText('Dewan Pengurus Inti (DPI)')).toBeVisible();
        await page.locator('select#period').selectOption('2025/2026');
        await expect(page.getByText('Demisioner Ketua')).toBeVisible();

        // 5. Artikel & Paper Reader
        await page.goto('/artikel');
        await expect(page.getByRole('heading', { name: /Artikel, Opini & Riset Ilmiah/i })).toBeVisible();
        await page.locator('a[href*="/artikel/"]').first().click();
        await expect(page).toHaveURL(/\/artikel\/.+/);
        await expect(page.getByRole('link', { name: /Kembali ke Daftar Artikel/ })).toBeVisible();

        expect(errors).toEqual([]);
    });
});
