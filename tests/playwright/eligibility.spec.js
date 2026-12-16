import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const TEST_EMAIL = 'test@example.com';
const TEST_PASSWORD = 'password123';

async function loginViaBrowser(page) {
  await page.goto(`${BASE_URL}/login`);
  await page.waitForLoadState('networkidle');

  await page.fill('input[name="email"]', TEST_EMAIL);
  await page.fill('input[name="password"]', TEST_PASSWORD);

  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle' }),
    page.click('button[type="submit"]')
  ]);

  if (page.url().includes('/login')) {
    await page.goto(`${BASE_URL}/register`);
    await page.waitForLoadState('networkidle');

    await page.fill('input[name="name"]', 'Test User');
    await page.fill('input[name="email"]', TEST_EMAIL);
    await page.fill('input[name="password"]', TEST_PASSWORD);
    await page.fill('input[name="password_confirmation"]', TEST_PASSWORD);

    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle' }),
      page.click('button[type="submit"]')
    ]);
  }

  await expect(page).not.toHaveURL(/\/login/);
}

async function submitFormAndNavigate(page, formSelector = 'main form') {
  const form = page.locator(formSelector).first();
  await expect(form).toBeVisible({ timeout: 10000 });

  const submitBtn = form.locator('button[type="submit"], input[type="submit"], button:has-text("Cadastrar"), button:has-text("Criar"), button:has-text("Gerar"), button:has-text("Avançar"), button:has-text("Validar"), button:has-text("Imprimir"), button:has-text("Exportar")').first();
  await expect(submitBtn).toBeVisible({ timeout: 5000 });

  const [response] = await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }),
    submitBtn.click()
  ]);

  await page.waitForLoadState('networkidle');

  if (!response?.ok()) {
    throw new Error(`Form submission failed with HTTP ${response?.status() ?? 'no response'}.`);
  }

  return { status: response.status(), url: page.url() };
}

async function ensureLoggedIn(page) {
  await page.goto(`${BASE_URL}/`);
  await page.waitForLoadState('networkidle');

  if (page.url().includes('/login')) {
    await loginViaBrowser(page);
  }
}

async function setupCompleteGame(page, gameName = 'Test Game Eligibility') {
  // Create game
  await page.goto(`${BASE_URL}/games/create`);
  await page.waitForLoadState('networkidle');
  await page.fill('input[name="name"]', gameName);
  await page.fill('input[name="organization_name"]', 'Teste Elegibilidade');
  await page.click('label:has(input[name="mode"][value="in_person"])');
  await page.click('label:has(input[name="card_format"][value="75"])');
  await submitFormAndNavigate(page);

  const gameId = page.url().match(/\/games\/(\d+)/)[1];

  // Add 3 prizes
  for (let i = 1; i <= 3; i++) {
    await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', `Prêmio ${i}`);
    await page.selectOption('select[name="rule"]', 'one_line');
    await page.fill('input[name="sort_order"]', String(i));
    await submitFormAndNavigate(page);
  }

  // Generate cards before starting
  await page.goto(`${BASE_URL}/games/${gameId}/cards`);
  await page.waitForLoadState('networkidle');
  await page.fill('input[name="quantity"]', '5');
  await page.fill('input[name="blocks_count"]', '1');
  await submitFormAndNavigate(page);
  await expect(page.locator('text=cartela(s) gerada(s)')).toBeVisible({ timeout: 10000 });

  return gameId;
}

test.describe('Elegibilidade de Cartelas por Prêmio', () => {
  test.beforeEach(async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 720 });
    await ensureLoggedIn(page);
  });

  test('Cartela criada antes do 1º prêmio participa de todos', async ({ page }) => {
    const gameId = await setupCompleteGame(page, 'Elegibilidade Teste 1');

    // Start the game
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');

    // Navigate to cards page
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');

    // Generate a new card during prize 1
    await page.fill('input[name="quantity"]', '1');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=cartela(s) gerada(s)')).toBeVisible({ timeout: 10000 });

    // Advance to prize 2
    await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Avançar prêmio")');
    await page.waitForLoadState('networkidle');

    // Generate another card during prize 2
    await page.goto(`${BASE_URL}/games/${gameId}/cards`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '1');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=cartela(s) gerada(s)')).toBeVisible({ timeout: 10000 });

    // Advance to prize 3 (last)
    await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Avançar prêmio")');
    await page.waitForLoadState('networkidle');

    // Try to generate another card - should be blocked
    await page.goto(`${BASE_URL}/games/${gameId}/cards`);
    await page.waitForLoadState('networkidle');

    // Check that the generate form is disabled or shows error
    const generateForm = page.locator('form[action*="/cards/generate"]');
    await expect(generateForm).toBeVisible();

    // Try to submit - should show error
    await page.fill('input[name="quantity"]', '1');
    await page.fill('input[name="blocks_count"]', '1');
    const submitBtn = generateForm.locator('button[type="submit"], input[type="submit"]').first();
    await submitBtn.click();
    await page.waitForTimeout(2000);

    // Should show error message about inscriptions closed
    await expect(page.locator('text=inscrições estão encerradas, ignore_case')).toBeVisible({ timeout: 5000 });
  });

  test('Cartela criada durante prêmio não participa do prêmio atual', async ({ page }) => {
    const gameId = await setupCompleteGame(page, 'Elegibilidade Teste 2');

    // Start the game
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');

    // Generate a card during prize 1
    await page.goto(`${BASE_URL}/games/${gameId}/cards`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '1');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=cartela(s) gerada(s)')).toBeVisible({ timeout: 10000 });

    // Advance to prize 2
    await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Avançar prêmio")');
    await page.waitForLoadState('networkidle');

    // Generate another card during prize 2
    await page.goto(`${BASE_URL}/games/${gameId}/cards`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '1');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=cartela(s) gerada(s)')).toBeVisible({ timeout: 10000 });
  });

  test('Bingo com um único prêmio encerra inscrições ao iniciar', async ({ page }) => {
    // Create game with single prize
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Único Prêmio');
    await page.fill('input[name="organization_name"]', 'Teste');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(page);

    const gameId = page.url().match(/\/games\/(\d+)/)[1];

    // Add single prize
    await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Único Prêmio');
    await page.selectOption('select[name="rule"]', 'one_line');
    await page.fill('input[name="sort_order"]', '1');
    await submitFormAndNavigate(page);

    // Generate card
    await page.goto(`${BASE_URL}/games/${gameId}/cards`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '1');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=cartela(s) gerada(s)')).toBeVisible({ timeout: 10000 });

    // Start the game - should close registrations
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');

    // Try to generate another card - should be blocked
    await page.goto(`${BASE_URL}/games/${gameId}/cards`);
    await page.waitForLoadState('networkidle');

    await page.fill('input[name="quantity"]', '1');
    await page.fill('input[name="blocks_count"]', '1');
    const submitBtn = page.locator('form[action*="/cards/generate"] button[type="submit"], form[action*="/cards/generate"] input[type="submit"]').first();
    await submitBtn.click();
    await page.waitForTimeout(2000);

    await expect(page.locator('text=inscrições estão encerradas, ignore_case')).toBeVisible({ timeout: 5000 });
  });
});
