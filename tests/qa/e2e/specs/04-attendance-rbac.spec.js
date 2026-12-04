import { test, expect } from '@playwright/test';
import { LoginPage } from '../pages/LoginPage.js';
import { AttendancePortalPage } from '../pages/AttendancePortalPage.js';

test.describe('Manager Field Attendance Portal RBAC & Toggle (GPL-97)', () => {
    test('Sekretaris sees only supervised divisions and can toggle presence without page reload', async ({ page }) => {
        const loginPage = new LoginPage(page);
        const portal = new AttendancePortalPage(page);

        await loginPage.login('sekretaris@gplyuk.com');
        await expect(page).toHaveURL(/\/portal\/presensi/);

        const tableText = await portal.getRosterText();
        expect(tableText).toContain('Divisi Acara');
        expect(tableText).toContain('Divisi Humas');
        expect(tableText).not.toContain('Divisi Logistik');
        expect(tableText).not.toContain('Divisi Operasional');

        await portal.toggleFirstUncheckedVolunteer();
    });

    test('Ketua Umum sees all divisions in the attendance portal', async ({ page }) => {
        const loginPage = new LoginPage(page);
        const portal = new AttendancePortalPage(page);

        await loginPage.login('ketua@gplyuk.com');
        await expect(page).toHaveURL(/\/portal\/presensi/);

        const tableText = await portal.getRosterText();
        expect(tableText).toContain('Divisi Acara');
        expect(tableText).toContain('Divisi Humas');
        expect(tableText).toContain('Divisi Logistik');
        expect(tableText).toContain('Divisi Operasional');
    });
});
