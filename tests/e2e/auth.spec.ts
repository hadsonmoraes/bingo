import { expect, test } from '@playwright/test';

test.beforeEach(async ({ page }) => {
    const appOrigin = new URL(process.env.PLAYWRIGHT_BASE_URL ?? 'http://localhost:8000').origin;

    await page.route('http://localhost:8000/**', (route) => {
        const url = route.request().url().replace('http://localhost:8000', appOrigin);

        return route.continue({ url });
    });
});

test('login provides signup and password visibility controls', async ({ page }) => {
    await page.goto('/login');

    await expect(page.getByRole('heading', { name: 'Entrar' })).toBeVisible();
    const loginFitsViewport = await page.evaluate(
        () => document.documentElement.scrollWidth === document.documentElement.clientWidth,
    );
    expect(loginFitsViewport).toBe(true);
    const rememberY = await page.locator('label[for="remember"]').evaluate(element => element.getBoundingClientRect().y);
    const forgotPasswordY = await page.getByRole('link', { name: 'Esqueceu a senha?' }).evaluate(element => element.getBoundingClientRect().y);
    expect(Math.abs(rememberY - forgotPasswordY)).toBeLessThan(1);
    await expect(page.getByRole('link', { name: 'Esqueceu a senha?' })).toHaveAttribute('href', /\/forgot-password$/);
    await expect(page.getByRole('link', { name: 'Criar uma conta' })).toHaveAttribute('href', /\/register$/);

    const password = page.locator('#password');
    await page.getByRole('button', { name: 'Mostrar senha' }).click();
    await expect(password).toHaveAttribute('type', 'text');
    await expect(page.getByRole('button', { name: 'Ocultar senha' })).toHaveAttribute('aria-pressed', 'true');

    await page.locator('#email').fill('loading-state@example.test');
    await password.fill('password');
    await page.evaluate(() => {
        document.querySelector('form')?.addEventListener('submit', (event) => {
            event.preventDefault();
        }, { once: true });
    });
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page.getByRole('button', { name: 'Entrar' })).toBeDisabled();
    await expect(page.getByRole('button', { name: 'Entrar' })).toHaveClass(/loading/);
    await expect(page.getByRole('button', { name: 'Entrar' })).toHaveAttribute('aria-busy', 'true');
});

test('registration is accessible and fits the viewport', async ({ page }) => {
    await page.goto('/register');

    await expect(page.getByRole('heading', { name: 'Criar sua conta' })).toBeVisible();
    await expect(page.getByText('Cadastre-se para participar dos bingos e acompanhar suas partidas.')).toBeVisible();
    await expect(page.locator('#name')).toBeVisible();
    await expect(page.locator('#email')).toBeVisible();
    await expect(page.locator('#password')).toBeVisible();
    await expect(page.locator('#password_confirmation')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Criar conta' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Já possui uma conta? Entrar' })).toHaveAttribute('href', /\/login$/);
    await expect(page.locator('[name="role"]')).toHaveCount(0);

    const viewportHasNoHorizontalOverflow = await page.evaluate(
        () => document.documentElement.scrollWidth === document.documentElement.clientWidth,
    );
    expect(viewportHasNoHorizontalOverflow).toBe(true);

    await page.getByRole('button', { name: 'Mostrar senha' }).first().click();
    await expect(page.locator('#password')).toHaveAttribute('type', 'text');
    await page.getByRole('button', { name: 'Mostrar senha' }).click();
    await expect(page.locator('#password_confirmation')).toHaveAttribute('type', 'text');
});
