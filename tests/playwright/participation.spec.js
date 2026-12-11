import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const PASSWORD = 'password123';
const OWNER = 'owner@test.com';
const PARTICIPANT = 'guest@test.com';

async function login(page, email) {
  await page.context().clearCookies();
  await page.goto(`${BASE_URL}/login`);
  await page.fill('input[name="email"]', email);
  await page.fill('input[name="password"]', PASSWORD);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }).catch(() => null),
    page.click('button[type="submit"]'),
  ]);
}

async function createGame(page, name, participationType) {
  await page.goto(`${BASE_URL}/games/create`);
  await page.fill('input[name="name"]', name);
  await page.click('label:has(input[name="mode"][value="online"])');
  await page.click('label:has(input[name="card_format"][value="75"])');
  await page.click(`label:has(input[name="online_participation_type"][value="${participationType}"])`);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }).catch(() => null),
    page.locator('main form').first().locator('button[type="submit"]').click(),
  ]);
  await page.waitForLoadState('networkidle');
  const match = page.url().match(/\/games\/(\d+)/);
  if (!match) throw new Error(`Não criou o jogo; URL atual: ${page.url()}`);
  return match[1];
}

test.describe('Participação online', () => {
  test('Bingo Rápido exige nome e gera uma cartela', async ({ page }) => {
    await login(page, OWNER);
    const id = await createGame(page, 'Bingo Rapido Playwright', 'rapido');

    await page.goto(`${BASE_URL}/bingo-rapido/${id}/link-playwright-seguro`);
    await expect(page.locator('text=Bingo Rápido')).toBeVisible();
    await expect(page.locator('input[name="name"]')).toBeVisible();
    const isRequired = await page.locator('input[name="name"]').evaluate((input) => input.required);
    expect(isRequired).toBe(true);

    await page.fill('input[name="name"]', 'Ana Rapida');
    await page.click('button:has-text("Gerar minha cartela")');
    await page.waitForLoadState('networkidle');
    await expect(page.locator('text=Ana Rapida')).toBeVisible();
    await expect(page.locator('text=Sua cartela')).toBeVisible();
  });

  test('Bingo Rápido não gera duplicado ao repetir o link', async ({ page }) => {
    await login(page, OWNER);
    const id = await createGame(page, 'Bingo Rapido Sem Duplicado', 'rapido');
    const token = 'token-sem-duplicado-playwright';

    await page.goto(`${BASE_URL}/bingo-rapido/${id}/${token}`);
    await page.fill('input[name="name"]', 'Participante Repetido');
    await page.click('button:has-text("Gerar minha cartela")');
    await page.waitForLoadState('networkidle');

    await page.reload();
    await page.waitForLoadState('networkidle');
    await expect(page.locator('text=Participante Repetido')).toBeVisible();
  });

  test('Bingo com cadastro exige autenticação', async ({ page }) => {
    await login(page, OWNER);
    const id = await createGame(page, 'Bingo Cadastro Playwright', 'cadastro');

    await page.context().clearCookies();
    await page.goto(`${BASE_URL}/games/${id}`);
    await expect(page).toHaveURL(/\/login/);
  });

  test('Participante autenticado visualiza meus bingos', async ({ page }) => {
    await login(page, PARTICIPANT);
    await page.goto(`${BASE_URL}/meus-bingos`);
    await expect(page.getByRole('heading', { name: 'Meus Bingos' })).toBeVisible();
  });

  test('Organizador visualiza participantes do próprio jogo', async ({ page }) => {
    await login(page, OWNER);
    const id = await createGame(page, 'Bingo Participantes', 'rapido');
    await page.goto(`${BASE_URL}/games/${id}/participants`);
    await expect(page.locator('text=Participantes')).toBeVisible();
  });
});
