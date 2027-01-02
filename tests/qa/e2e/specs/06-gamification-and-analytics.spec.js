import { test, expect } from '@playwright/test';
import { LoginPage } from '../pages/LoginPage.js';
import {
    AdminGamificationPage,
    FAKE_SVG_BUFFER,
    TINY_PNG_BUFFER,
} from '../pages/AdminGamificationPage.js';

const AUTO_BADGE_NAME = 'Pejuang Aksi E2E';
const MANUAL_BADGE_NAME = 'Relawan Teladan E2E';
const TEMP_BADGE_NAME = 'Badge Sementara E2E';

test.describe.serial('Sprint 3 Gamification, Auto-Badges, Notifications & Analytics (GPL-132..136)', () => {
    test('Admin views analytics, filters ranges, rejects SVG upload, and performs full Master Badge CRUD', async ({ page }) => {
        const consoleErrors = [];
        const pageErrors = [];
        const failedResponses = [];

        page.on('pageerror', (err) => pageErrors.push(err.message));
        page.on('console', (msg) => {
            if (msg.type() === 'error') consoleErrors.push(msg.text());
        });
        page.on('response', (res) => {
            // Only flag unexpected 4xx/5xx (we intentionally test SVG validation error via Inertia 302/422 redirect)
            if (res.status() >= 400) {
                failedResponses.push(`${res.status()} ${res.url()}`);
            }
        });

        const loginPage = new LoginPage(page);
        const gamification = new AdminGamificationPage(page);

        await loginPage.login('admin@gplyuk.com');
        await gamification.goto();

        // KPI cards, growth chart SVG, attendance ratio & leaderboard render cleanly
        await expect(page.getByText('Relawan Aktif', { exact: true })).toBeVisible();
        await expect(page.getByText('Master Badge', { exact: true })).toBeVisible();
        await expect(page.getByText('Badge Diraih', { exact: true })).toBeVisible();
        await expect(page.getByText('Rata-rata Kehadiran', { exact: true })).toBeVisible();
        await expect(gamification.growthChartSvg).toBeVisible();
        await expect(page.getByText('Rasio Kehadiran Kegiatan', { exact: true })).toBeVisible();
        await expect(page.getByText('Papan Peringkat Relawan (Top 10)', { exact: true })).toBeVisible();

        // Range filters trigger Inertia GET requests cleanly
        const growthCard = page.locator('div.rounded-xl').filter({ hasText: 'Pertumbuhan Relawan' }).first();
        await Promise.all([
            page.waitForResponse((r) => r.url().includes('growth_range=1_month') && r.status() === 200),
            growthCard.locator('select').selectOption('1_month'),
        ]);

        const leaderboardCard = page.locator('div.rounded-xl').filter({ hasText: 'Papan Peringkat Relawan (Top 10)' }).first();
        await Promise.all([
            page.waitForResponse((r) => r.url().includes('leaderboard_range=month') && r.status() === 200),
            leaderboardCard.locator('select').selectOption('month'),
        ]);

        // Reject SVG upload (stored XSS hardening)
        await gamification.fillAndSubmitBadge({
            name: 'XSS SVG E2E',
            description: 'Harus ditolak oleh server.',
            minAttendance: 1,
            rewardPoints: 10,
            file: {
                name: 'evil.svg',
                mimeType: 'image/svg+xml',
                buffer: FAKE_SVG_BUFFER,
            },
        });
        await expect(gamification.badgeForm).toContainText(/SVG tidak diizinkan/i);
        await expect(gamification.badgeCard('XSS SVG E2E')).toHaveCount(0);

        // Create Auto-Badge with valid PNG
        await gamification.fillAndSubmitBadge({
            name: AUTO_BADGE_NAME,
            description: 'Auto badge saat hadir minimal 1 kegiatan.',
            minAttendance: 1,
            rewardPoints: 50,
            file: {
                name: 'auto-badge.png',
                mimeType: 'image/png',
                buffer: TINY_PNG_BUFFER,
            },
        });
        await expect(page.getByText('Badge baru berhasil ditambahkan.')).toBeVisible();
        const autoCard = gamification.badgeCard(AUTO_BADGE_NAME);
        await expect(autoCard).toBeVisible();
        await expect(autoCard).toContainText('+50 poin');
        await expect(autoCard).toContainText('Min. 1 hadir');

        // Confirm badge image loads from /storage/badges/ without 404
        const autoImg = autoCard.locator('img');
        await expect.poll(async () => autoImg.evaluate((el) => el.complete && el.naturalWidth > 0)).toBe(true);

        // Create Manual Badge then Edit its points to 120
        await gamification.fillAndSubmitBadge({
            name: MANUAL_BADGE_NAME,
            description: 'Apresiasi khusus admin.',
            minAttendance: 0,
            rewardPoints: 100,
            file: {
                name: 'manual-badge.png',
                mimeType: 'image/png',
                buffer: TINY_PNG_BUFFER,
            },
        });
        await expect(gamification.badgeCard(MANUAL_BADGE_NAME)).toBeVisible();

        await gamification.clickEditBadge(MANUAL_BADGE_NAME);
        await gamification.fillAndSubmitBadge({
            name: MANUAL_BADGE_NAME,
            description: 'Apresiasi khusus admin (updated).',
            minAttendance: 0,
            rewardPoints: 120,
        });
        await expect(page.getByText('Badge berhasil diperbarui.')).toBeVisible();
        await expect(gamification.badgeCard(MANUAL_BADGE_NAME)).toContainText('+120 poin');

        // Create and Delete temporary badge
        await gamification.fillAndSubmitBadge({
            name: TEMP_BADGE_NAME,
            description: 'Untuk diuji hapus.',
            minAttendance: 5,
            rewardPoints: 25,
            file: {
                name: 'temp-badge.png',
                mimeType: 'image/png',
                buffer: TINY_PNG_BUFFER,
            },
        });
        await expect(gamification.badgeCard(TEMP_BADGE_NAME)).toBeVisible();
        await gamification.deleteBadge(TEMP_BADGE_NAME);
        await expect(page.getByText('Badge berhasil dihapus.')).toBeVisible();
        await expect(gamification.badgeCard(TEMP_BADGE_NAME)).toHaveCount(0);

        expect(pageErrors).toEqual([]);
        expect(consoleErrors).toEqual([]);
        expect(failedResponses).toEqual([]);
    });

    test('Admin awards manual badge and duplicate award is rejected with flash error', async ({ page }) => {
        const loginPage = new LoginPage(page);
        const gamification = new AdminGamificationPage(page);

        await loginPage.login('admin@gplyuk.com');
        await gamification.goto();

        // First award succeeds
        await gamification.awardBadge({
            volunteerLabel: 'Volunteer Fulan (Acara)',
            badgeLabel: MANUAL_BADGE_NAME,
            note: 'Kontribusi luar biasa E2E',
        });
        await expect(
            page.getByText(`Badge "${MANUAL_BADGE_NAME}" berhasil diberikan kepada Volunteer Fulan (Acara).`)
        ).toBeVisible();

        // Duplicate award blocked cleanly
        await gamification.awardBadge({
            volunteerLabel: 'Volunteer Fulan (Acara)',
            badgeLabel: MANUAL_BADGE_NAME,
            note: 'Duplikat',
        });
        await expect(page.getByText(/sudah memiliki badge/i)).toBeVisible();
    });

    test('Bendahara attendance toggle auto-awards Pejuang Aksi E2E to Bambang Logistik', async ({ page }) => {
        const loginPage = new LoginPage(page);
        await loginPage.login('bendahara@gplyuk.com');
        await expect(page).toHaveURL(/\/portal\/presensi/);

        const bambangRow = page.locator('tbody tr', { hasText: 'Bambang Logistik' });
        await expect(bambangRow).toBeVisible();

        const checkbox = bambangRow.locator('input[type="checkbox"]');
        await expect(checkbox).not.toBeChecked();

        const [res] = await Promise.all([
            page.waitForResponse((r) => r.url().includes('/portal/presensi/toggle') && r.request().method() === 'POST'),
            checkbox.click(),
        ]);

        expect(res.status()).toBe(200);
        const body = await res.json();
        expect(body.is_present).toBe(true);
        expect(body.awarded_badges.map((b) => b.name)).toContain(AUTO_BADGE_NAME);
        await expect(checkbox).toBeChecked();
    });

    test('Bambang sees auto-badge Celebration Modal, passes stealth 404 & Anti-IDOR checks, and dismisses permanently', async ({ page }) => {
        const loginPage = new LoginPage(page);
        await loginPage.login('logistik@gplyuk.com');
        await expect(page).toHaveURL(/\/dashboard\/relawan/);

        const modal = page.getByRole('dialog');
        await expect(modal).toBeVisible();
        await expect(modal).toContainText('Badge Baru Diraih!');
        await expect(modal).toContainText(AUTO_BADGE_NAME);
        await expect(modal).toContainText('+50 Poin Reward');

        // Stealth 404 on Admin gamification route
        const adminRes = await page.request.get('/admin/gamifikasi');
        expect(adminRes.status()).toBe(404);

        // Anti-IDOR: nonexistent/foreign notification ID returns 404
        const idorStatus = await page.evaluate(async () => {
            try {
                await window.axios.post('/notifications/00000000-0000-0000-0000-000000000000/read');
                return 200;
            } catch (err) {
                return err.response?.status ?? 0;
            }
        });
        expect(idorStatus).toBe(404);

        // Dismiss Celebration Modal via POST /notifications/{id}/read
        const [readRes] = await Promise.all([
            page.waitForResponse((r) => r.url().includes('/notifications/') && r.url().endsWith('/read') && r.request().method() === 'POST'),
            modal.getByRole('button', { name: 'Keren! Tutup' }).click(),
        ]);
        expect(readRes.status()).toBe(200);
        await expect(modal).toHaveCount(0);

        // Points KPI and unlocked badge card reflect 50 points
        await expect(page.locator('div').filter({ hasText: /^Total Poin50$/ }).first()).toBeVisible();
        const badgeCard = page.locator('div.rounded-xl.border.border-emerald-200').filter({ has: page.locator('h5', { hasText: AUTO_BADGE_NAME }) });
        await expect(badgeCard).toContainText('+50 poin');

        // Reload confirms notification stays marked read
        await page.reload();
        await expect(page.getByRole('dialog')).toHaveCount(0);
    });

    test('Volunteer Fulan sees manual badge modal with note, and Admin Leaderboard reflects exact rankings', async ({ browser }) => {
        // 1. Volunteer Fulan verifies manual badge Celebration Modal
        const volCtx = await browser.newContext();
        const volPage = await volCtx.newPage();
        const volLogin = new LoginPage(volPage);

        await volLogin.login('volunteer@gplyuk.com');
        await expect(volPage).toHaveURL(/\/dashboard\/relawan/);

        const modal = volPage.getByRole('dialog');
        await expect(modal).toBeVisible();
        await expect(modal).toContainText(MANUAL_BADGE_NAME);
        await expect(modal).toContainText('+120 Poin Reward');
        await expect(modal).toContainText('Kontribusi luar biasa E2E');

        const [readRes] = await Promise.all([
            volPage.waitForResponse((r) => r.url().includes('/notifications/') && r.url().endsWith('/read') && r.request().method() === 'POST'),
            modal.getByRole('button', { name: 'Keren! Tutup' }).click(),
        ]);
        expect(readRes.status()).toBe(200);
        await expect(modal).toHaveCount(0);
        await expect(volPage.locator('div').filter({ hasText: /^Total Poin120$/ }).first()).toBeVisible();
        await volCtx.close();

        // 2. Admin Leaderboard verifies ranking order: Volunteer Fulan (#1, 120 pts) & Bambang Logistik (50 pts)
        const adminCtx = await browser.newContext();
        const adminPage = await adminCtx.newPage();
        const adminLogin = new LoginPage(adminPage);
        const gamification = new AdminGamificationPage(adminPage);

        await adminLogin.login('admin@gplyuk.com');
        await gamification.goto();

        const leaderboardRows = adminPage.locator('table tbody tr');
        await expect(leaderboardRows.nth(0)).toContainText('#1');
        await expect(leaderboardRows.nth(0)).toContainText('Volunteer Fulan (Acara)');
        await expect(leaderboardRows.nth(0)).toContainText('120');

        const bambangRow = leaderboardRows.filter({ hasText: 'Bambang Logistik' });
        await expect(bambangRow).toContainText('50');
        await adminCtx.close();
    });
});
