import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';

async function login(page) {
  await page.goto(`${BASE_URL}/login`);
  await page.fill('input[name="email"]', 'owner@test.com');
  await page.fill('input[name="password"]', 'password123');
  await page.locator('button[type="submit"]').click();
  await page.waitForLoadState('networkidle');
}

async function createOnlineGame(page, name) {
  await page.goto(`${BASE_URL}/games/create`);
  await page.fill('input[name="name"]', name);
  await page.click('label:has(input[name="mode"][value="online"])');
  await page.click('label:has(input[name="online_participation_type"][value="rapido"])');
  await page.click('label:has(input[name="card_format"][value="75"])');
  await page.locator('main form').first().locator('button[type="submit"]').click();
  await page.waitForLoadState('networkidle');
  return page.url().match(/\/games\/(\d+)/)[1];
}

async function addPrize(page, gameId) {
  await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
  await page.fill('input[name="name"]', 'Prêmio carga');
  await page.selectOption('select[name="rule"]', 'one_line');
  await page.locator('#prize-form button[type="submit"]').click();
  await page.waitForLoadState('networkidle');
}

test('lote acima do limite síncrono é processado pelo worker real', async ({ page }) => {
  await login(page);
  const gameId = await createOnlineGame(page, `Carga worker ${Date.now()}`);
  await addPrize(page, gameId);

  await page.goto(`${BASE_URL}/games/${gameId}/cards`);
  await page.fill('input[name="quantity"]', '51');
  await page.fill('input[name="blocks_count"]', '1');
  await page.locator('main form').first().locator('button[type="submit"]').click();
  await page.waitForLoadState('networkidle');

  await expect(page.locator('#cards-generation-panel')).toBeVisible();

  await expect.poll(async () => {
    const response = await page.request.get(`${BASE_URL}/games/${gameId}/cards/generation-status?batch=1`);
    const data = await response.json();
    return data.generated;
  }, { timeout: 60000, intervals: [1000, 2000, 3000] }).toBe(51);
});