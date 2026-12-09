import { expect } from '@playwright/test';

export class LoginPage {
    constructor(page) {
        this.page = page;
        this.emailInput = page.locator('input#email');
        this.passwordInput = page.locator('input#password');
        this.submitButton = page.locator('form button');
    }

    async goto() {
        await this.page.goto('/login');
        await expect(this.emailInput).toBeVisible();
    }

    async login(email, password = 'password123') {
        await this.goto();
        await this.emailInput.fill(email);
        await this.passwordInput.fill(password);
        await this.submitButton.click();
        await this.page.waitForURL((url) => !url.pathname.includes('/login'));
    }
}
