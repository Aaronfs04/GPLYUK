import { expect } from '@playwright/test';

export const TINY_PNG_BUFFER = Buffer.from(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2dIAAAAASUVORK5CYII=',
    'base64'
);

export const FAKE_SVG_BUFFER = Buffer.from(
    '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"><script>alert(1)</script></svg>',
    'utf-8'
);

export class AdminGamificationPage {
    constructor(page) {
        this.page = page;
        this.heading = page.getByRole('heading', { name: /Gamifikasi & Analitik Relawan/i });
        this.growthChartSvg = page.getByRole('img', { name: 'Grafik Pertumbuhan Relawan' });
        this.badgeForm = page.locator('form').filter({ hasText: /Tambah Master Badge|Edit Badge:/ });
        this.awardForm = page.locator('form').filter({ hasText: 'Beri Badge Manual' });
    }

    async goto() {
        await this.page.goto('/admin/gamifikasi');
        await expect(this.heading).toBeVisible();
    }

    async fillAndSubmitBadge({ name, description, minAttendance, rewardPoints, file = null, isActive = true }) {
        await this.badgeForm.locator('input[type="text"]').fill(name);
        await this.badgeForm.locator('textarea').fill(description);
        await this.badgeForm.locator('input[type="number"]').nth(0).fill(String(minAttendance));
        await this.badgeForm.locator('input[type="number"]').nth(1).fill(String(rewardPoints));

        const activeCheckbox = this.badgeForm.locator('input[type="checkbox"]');
        if ((await activeCheckbox.isChecked()) !== isActive) {
            await activeCheckbox.click();
        }

        if (file) {
            await this.badgeForm.locator('input[type="file"]').setInputFiles(file);
        }

        await this.badgeForm.locator('button[type="submit"]').click();
    }

    badgeCard(name) {
        return this.page
            .locator('div.rounded-xl.border.border-gray-200')
            .filter({ has: this.page.locator('h4', { hasText: name }) });
    }

    async clickEditBadge(name) {
        await this.badgeCard(name).getByRole('button', { name: 'Edit' }).click();
        await expect(this.badgeForm).toContainText(`Edit Badge: ${name}`);
    }

    async deleteBadge(name) {
        this.page.once('dialog', (dialog) => dialog.accept());
        await this.badgeCard(name).getByRole('button', { name: 'Hapus' }).click();
    }

    async awardBadge({ volunteerLabel, badgeLabel, note = '' }) {
        const volunteerSelect = this.awardForm.locator('select').nth(0);
        const badgeSelect = this.awardForm.locator('select').nth(1);

        const volOption = await volunteerSelect.locator('option', { hasText: volunteerLabel }).first().getAttribute('value');
        const badgeOption = await badgeSelect.locator('option', { hasText: badgeLabel }).first().getAttribute('value');

        await volunteerSelect.selectOption(volOption);
        await badgeSelect.selectOption(badgeOption);
        await this.awardForm.locator('textarea').fill(note);
        await this.awardForm.locator('button[type="submit"]').click();
    }
}
