import { expect } from '@playwright/test';

export class AttendancePortalPage {
    constructor(page) {
        this.page = page;
        this.volunteerTab = page.getByRole('button', { name: /Relawan Internal/ });
        this.guestTab = page.getByRole('button', { name: /Partisipan Publik/ });
        this.rosterRows = page.locator('tbody tr');
    }

    async goto() {
        await this.page.goto('/portal/presensi');
        await expect(this.page.getByText('Portal Presensi Lapangan').first()).toBeVisible();
    }

    async getRosterText() {
        return this.page.locator('table').textContent();
    }

    async toggleFirstUncheckedVolunteer() {
        const targetRow = this.page
            .locator('tbody tr')
            .filter({ has: this.page.locator('input[type="checkbox"]:not(:checked)') })
            .first();
        const volunteerName = (await targetRow.locator('td').nth(1).textContent()).trim();
        const checkbox = this.page.locator('tbody tr', { hasText: volunteerName }).locator('input[type="checkbox"]');

        await expect(checkbox).toBeVisible();
        await expect(checkbox).toBeEnabled();

        const [res] = await Promise.all([
            this.page.waitForResponse((r) => r.url().includes('/portal/presensi/toggle') && r.request().method() === 'POST'),
            checkbox.click(),
        ]);

        expect(res.status()).toBe(200);
        await expect(checkbox).toBeChecked();
    }
}
