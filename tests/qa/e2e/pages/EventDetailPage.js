import { expect } from '@playwright/test';

export class EventDetailPage {
    constructor(page) {
        this.page = page;
        this.guestName = page.locator('input[type="text"]').first();
        this.guestEmail = page.locator('input[type="email"]');
        this.guestWa = page.locator('input[type="text"]').nth(1);
        this.commitmentCheckbox = page.locator('input#commitment_agreed');
        this.submitButton = page.locator('button[type="submit"]');
    }

    async goto(slug) {
        await this.page.goto(`/kegiatan/${slug}`);
        await expect(this.page.locator('h1')).toBeVisible();
    }

    async getRemainingQuota() {
        const quotaValue = await this.page
            .locator('div:has(> span:text-is("Sisa Kuota")) span.text-emerald-600')
            .textContent();
        return Number.parseInt(quotaValue.trim(), 10);
    }

    async registerAsGuest({ name, email, wa }) {
        await this.guestName.fill(name);
        await this.guestEmail.fill(email);
        await this.guestWa.fill(wa);
        await this.commitmentCheckbox.check();
        await this.submitButton.click();
    }

    async registerAsVolunteer() {
        await this.commitmentCheckbox.check();
        await this.submitButton.click();
    }

    async expectFlashSuccess(substring) {
        await expect(this.page.locator('.bg-emerald-50').first()).toContainText(substring);
    }
}
