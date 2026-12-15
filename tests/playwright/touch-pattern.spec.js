import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';

test.use({ hasTouch: true, viewport: { width: 375, height: 667 } });

async function login(page) {
  await page.goto(`${BASE_URL}/login`);
  await page.fill('input[name="email"]', 'owner@test.com');
  await page.fill('input[name="password"]', 'password123');
  await page.locator('button[type="submit"]').click();
  await page.waitForLoadState('networkidle');
}

test('editor de padrão funciona por toque e persiste após reabrir', async ({ page }) => {
  await login(page);

  await page.goto(`${BASE_URL}/games/create`);
  await page.fill('input[name="name"]', `Toque padrão ${Date.now()}`);
  await page.click('label:has(input[name="mode"][value="online"])');
  await page.click('label:has(input[name="online_participation_type"][value="rapido"])');
  await page.click('label:has(input[name="card_format"][value="75"])');
  await page.locator('main form').first().locator('button[type="submit"]').click();
  await page.waitForLoadState('networkidle');
  const gameId = page.url().match(/\/games\/(\d+)/)[1];

  await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
  await page.fill('input[name="name"]', 'Prêmio toque');
  await page.selectOption('select[name="rule"]', 'custom_pattern');
  await expect(page.locator('[data-pattern-block]')).toBeVisible();

  const cells = page.locator('[data-pattern-grid] button');
  await cells.nth(0).tap();
  await cells.nth(1).tap();
  await expect(cells.nth(0)).toHaveAttribute('aria-pressed', 'true');
  await expect(cells.nth(1)).toHaveAttribute('aria-pressed', 'true');
  await cells.nth(1).tap();
  await expect(cells.nth(1)).toHaveAttribute('aria-pressed', 'false');

  await page.locator('#prize-form button[type="submit"]').tap();
  await page.waitForLoadState('networkidle');

  await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
  await page.locator('a:has-text("Editar")').first().tap();
  await expect(cells.nth(0)).toHaveAttribute('aria-pressed', 'true');
  await expect(cells.nth(1)).toHaveAttribute('aria-pressed', 'false');
});