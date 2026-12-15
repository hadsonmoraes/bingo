import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';

async function login(page) {
  await page.goto(`${BASE_URL}/login`);
  await page.fill('input[name="email"]', 'owner@test.com');
  await page.fill('input[name="password"]', 'password123');
  await page.locator('button[type="submit"]').click();
  await page.waitForLoadState('networkidle');
}

test('tela pública recupera sincronização após queda e retorno da conexão', async ({ page, browser }) => {
  await login(page);

  await page.goto(`${BASE_URL}/games/create`);
  await page.fill('input[name="name"]', `Reconexão ${Date.now()}`);
  await page.click('label:has(input[name="mode"][value="online"])');
  await page.click('label:has(input[name="online_participation_type"][value="rapido"])');
  await page.click('label:has(input[name="card_format"][value="75"])');
  await page.locator('main form').first().locator('button[type="submit"]').click();
  await page.waitForLoadState('networkidle');
  const gameId = page.url().match(/\/games\/(\d+)/)[1];

  await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
  await page.fill('input[name="name"]', 'Prêmio reconexão');
  await page.selectOption('select[name="rule"]', 'one_line');
  await page.locator('#prize-form button[type="submit"]').click();
  await page.waitForLoadState('networkidle');

  await page.goto(`${BASE_URL}/games/${gameId}/cards`);
  await page.fill('input[name="quantity"]', '3');
  await page.fill('input[name="blocks_count"]', '1');
  await page.locator('main form').first().locator('button[type="submit"]').click();
  await page.waitForLoadState('networkidle');

  await page.goto(`${BASE_URL}/games/${gameId}/online`);
  await page.locator('#start-btn').click();
  await page.waitForLoadState('networkidle');

  const publicContext = await browser.newContext();
  const publicPage = await publicContext.newPage();
  await publicPage.goto(`${BASE_URL}/games/${gameId}/screen`);
  await expect(publicPage.locator('#last-number')).toBeVisible();

  await publicContext.setOffline(true);
  await publicPage.waitForTimeout(800);
  await publicContext.setOffline(false);

  await page.locator('#next-btn').click();
  await expect(publicPage.locator('#last-number')).not.toHaveText('--', { timeout: 15000 });

  await publicContext.close();
});