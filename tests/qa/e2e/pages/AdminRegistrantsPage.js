import { expect } from '@playwright/test';

export class AdminRegistrantsPage {
    constructor(page) {
        this.page = page;
        this.exportCsvLink = page.getByRole('link', { name: 'Export CSV' });
        this.exportXlsxLink = page.getByRole('link', { name: 'Export Excel (.xlsx)' });
        this.acceptButtons = page.getByRole('button', { name: 'Terima' });
        this.rejectButtons = page.getByRole('button', { name: 'Tolak' });
    }

    async goto(eventId) {
        await this.page.goto(`/admin/kegiatan/${eventId}/pendaftar`);
        await expect(this.page.getByText('Partisipan Publik')).toBeVisible();
    }

    async getRemainingQuota() {
        const text = await this.page.locator('p:has-text("Sisa Kuota:")').textContent();
        const match = text.match(/Sisa Kuota:\s*(\d+)/);
        return match ? Number.parseInt(match[1], 10) : null;
    }

    async acceptFirstPendingGuest() {
        await expect(this.acceptButtons.first()).toBeVisible();
        await this.acceptButtons.first().click();
        await expect(this.page.locator('.bg-emerald-50')).toContainText('berhasil disetujui');
    }
}
