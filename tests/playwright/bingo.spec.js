import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const TEST_EMAIL = 'test@example.com';
const TEST_PASSWORD = 'password123';

// Helper function to login via browser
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
    console.log('Login failed, registering new user...');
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

// Helper function to submit form and navigate to result using browser's native form submission
async function submitFormAndNavigate(page, formSelector = 'main form') {
  const form = page.locator(formSelector).first();
  await expect(form).toBeVisible({ timeout: 10000 });

  // Get the submit button within the form - try multiple selectors
  const submitBtn = form.locator('button[type="submit"], input[type="submit"], button:has-text("Cadastrar"), button:has-text("Criar"), button:has-text("Gerar"), button:has-text("Avançar"), button:has-text("Validar"), button:has-text("Imprimir"), button:has-text("Exportar")').first();
  await expect(submitBtn).toBeVisible({ timeout: 5000 });

  // Submit the form and retain the actual response from the browser navigation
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

// Helper function to set up a complete game with prize and cards
async function setupCompleteGame(page, gameName = 'Test Game', mode = 'in_person') {
  // Create game
  await page.goto(`${BASE_URL}/games/create`);
  await page.waitForLoadState('networkidle');
  await page.fill('input[name="name"]', gameName);
  await page.fill('input[name="organization_name"]', 'Teste');
  await page.click(`label:has(input[name="mode"][value="${mode}"])`);
  await page.click('label:has(input[name="card_format"][value="75"])');
  await submitFormAndNavigate(page);

  // Get game ID from URL
  const gameId = page.url().match(/\/games\/(\d+)/)[1];

  // Add prize - navigate directly to prizes page
  await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
  await page.waitForLoadState('networkidle');
  await page.fill('input[name="name"]', 'Linha');
  await page.selectOption('select[name="rule"]', 'one_line');
  await page.fill('input[name="sort_order"]', '1');
  await submitFormAndNavigate(page);

  // Generate cards - navigate directly to cards page
  await page.goto(`${BASE_URL}/games/${gameId}/cards`);
  await page.waitForLoadState('networkidle');
  await page.fill('input[name="quantity"]', '5');
  await page.fill('input[name="blocks_count"]', '1');
  await submitFormAndNavigate(page);
  await expect(page.locator('text=cartela(s) gerada(s)')).toBeVisible({ timeout: 10000 });

  return gameId;
}

test.describe('Bingo Application - Visual Tests', () => {
  test.beforeEach(async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 720 });
    await ensureLoggedIn(page);
  });

  test('Home page loads and shows games list', async ({ page }) => {
    await page.goto(BASE_URL);
    await page.waitForLoadState('networkidle');
    await expect(page).toHaveTitle(/Partidas/);

    // Check for create game button (text "Nova partida") - use first one
    await expect(page.locator('a:has-text("Nova partida")').first()).toBeVisible();
  });

  test('Create in-person game flow', async ({ page }) => {
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');

    // Fill game creation form - required fields: name, mode, card_format, number_min, number_max
    await page.fill('input[name="name"]', 'Teste Bingo Presencial');
    await page.fill('input[name="organization_name"]', 'Igreja Teste');
    // Mode is radio buttons - click the label wrapper to avoid interception
    await page.click('label:has(input[name="mode"][value="in_person"])');
    // card_format - select "Personalizado" to show number_min/number_max fields (they're hidden for "75" format)
    await page.click('label:has(input[name="card_format"][value="custom"])');
    // Required number range fields (now visible)
    await page.fill('input[name="number_min"]', '1');
    await page.fill('input[name="number_max"]', '75');

    // Submit through the browser's native form handling
    await submitFormAndNavigate(page);

    // Should redirect to game show page
    await expect(page.locator('h1')).toContainText('Teste Bingo Presencial');

    // Check for game management links (on game show page)
    await expect(page.locator('a[href*="/prizes"]')).toBeVisible();
    await expect(page.locator('a[href*="/cards"]')).toBeVisible();
    // Draw link appears after game is started - check for "Iniciar partida" button
    await expect(page.locator('button:has-text("Iniciar partida")')).toBeVisible();
  });

  test('Create online game flow', async ({ page }) => {
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');

    await page.fill('input[name="name"]', 'Teste Bingo Online');
    await page.fill('input[name="organization_name"]', 'Evento Online');
    // Mode is radio buttons - click the label wrapper
    await page.click('label:has(input[name="mode"][value="online"])');
    // card_format - default is 75 (already selected)
    // For "75" format, number_min/number_max are set automatically by server

    // Submit through the browser's native form handling
    await submitFormAndNavigate(page);

    await expect(page.locator('h1')).toContainText('Teste Bingo Online');
    // Online game show page has "Iniciar partida" button and links to prizes/cards/report
    await expect(page.locator('button:has-text("Iniciar partida")')).toBeVisible();
    await expect(page.locator('a[href*="/prizes"]')).toBeVisible();
    await expect(page.locator('a[href*="/cards"]')).toBeVisible();
  });

  test('Add prizes to game', async ({ page }) => {
    // First create a game
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo com Prêmios');
    await page.fill('input[name="organization_name"]', 'Teste');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(page);

    // Navigate to prizes
    await page.click('a[href*="/prizes"]');
    await page.waitForLoadState('networkidle');

    // Add first prize
    await page.fill('input[name="name"]', 'Linha');
    await page.selectOption('select[name="rule"]', 'one_line');
    await page.fill('input[name="sort_order"]', '1');
    await page.fill('input[name="estimated_value"]', '50.00');
    const result1 = await submitFormAndNavigate(page, '#prize-form');
    console.log('First prize submission result:', result1);

    // Add second prize
    await page.fill('input[name="name"]', 'Cartela Cheia');
    await page.selectOption('select[name="rule"]', 'full_card');
    await page.fill('input[name="sort_order"]', '2');
    await page.fill('input[name="estimated_value"]', '200.00');
    const result2 = await submitFormAndNavigate(page, '#prize-form');
    console.log('Second prize submission result:', result2);

    // Verify prizes listed - use more specific selector (table cell with prize name)
    await expect(page.locator('table tbody tr:has-text("Linha")')).toBeVisible();
    await expect(page.locator('table tbody tr:has-text("Cartela Cheia")')).toBeVisible();
  });

  test('Generate cards for game', async ({ page }) => {
    // Create game with prizes
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Cartelas');
    await page.fill('input[name="organization_name"]', 'Teste');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(page);

    // Add prize
    await page.click('a[href*="/prizes"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Linha');
    await page.selectOption('select[name="rule"]', 'one_line');
    await page.fill('input[name="sort_order"]', '1');
    await submitFormAndNavigate(page);

    // Navigate back to game show page to access cards link
    await page.click('a:has-text("Voltar")');
    await page.waitForLoadState('networkidle');

    // Generate cards
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '10');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);

    // Wait for generation - check for cards in table (success message may not appear for small batches)
    await expect(page.locator('table tbody tr').first()).toBeVisible({ timeout: 10000 });
    await expect(page.locator('table tbody tr')).toHaveCount(10);
  });

  test('In-person draw page - manual number entry', async ({ page }) => {
    // Setup: create game, add prize, generate cards, start game
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Sorteio Presencial');
    await page.fill('input[name="organization_name"]', 'Teste');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(page);

    // Add prize
    await page.click('a[href*="/prizes"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Linha');
    await page.selectOption('select[name="rule"]', 'one_line');
    await page.fill('input[name="sort_order"]', '1');
    await submitFormAndNavigate(page);

    // Navigate back to game show page to access cards link
    await page.click('a:has-text("Voltar")');
    await page.waitForLoadState('networkidle');

    // Generate cards
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '5');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('table tbody tr').first()).toBeVisible({ timeout: 10000 });
    await expect(page.locator('table tbody tr')).toHaveCount(5);

    // Navigate back to game show page
    await page.click('a:has-text("Voltar")');
    await page.waitForLoadState('networkidle');

    // Start game - this redirects to the draw page
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');

    // Should be on draw page with keypad (game show redirects to draw after start)
    await expect(page.locator('#keypad')).toBeVisible();
    await expect(page.locator('#last-number')).toBeVisible();

    // Click a number on keypad
    await page.click('[data-number="1"]');

    // Should show the number as drawn
    await expect(page.locator('#last-number')).toContainText('1');
    await expect(page.locator('#drawn-count')).toContainText('1');
  });

  test('Online draw page - automatic draw', async ({ page }) => {
    // Setup: create online game, add prize, generate cards, start game
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Sorteio Online');
    await page.fill('input[name="organization_name"]', 'Teste');
    await page.click('label:has(input[name="mode"][value="online"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(page);

    // Get game ID from URL
    const gameId = page.url().match(/\/games\/(\d+)/)[1];

    // Add prize
    await page.click('a[href*="/prizes"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Linha');
    await page.selectOption('select[name="rule"]', 'one_line');
    await page.fill('input[name="sort_order"]', '1');
    await submitFormAndNavigate(page);

    // Navigate back to game show page to access cards link
    await page.click('a:has-text("Voltar")');
    await page.waitForLoadState('networkidle');

    // Generate cards
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '5');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('table tbody tr').first()).toBeVisible({ timeout: 10000 });
    await expect(page.locator('table tbody tr')).toHaveCount(5);

    // Navigate back to game show page
    await page.click('a:has-text("Voltar")');
    await page.waitForLoadState('networkidle');

    // Navigate directly to online draw page (no link on game show page for online games)
    await page.goto(`${BASE_URL}/games/${gameId}/online`);
    await page.waitForLoadState('networkidle');

    // Start game
    await page.click('button:has-text("Iniciar sorteio")');
    await page.waitForLoadState('networkidle');

    // Should be on online page with next button
    await expect(page.locator('#next-btn')).toBeVisible();
    await expect(page.locator('#last-number')).toBeVisible();

    // Click draw next
    await page.click('#next-btn');

    // Should show a number drawn
    await expect(page.locator('#last-number')).not.toContainText('--');
    await expect(page.locator('#drawn-count')).toContainText('1');
  });

  test('Screen view shows drawn numbers', async ({ page }) => {
    // Setup game
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Tela');
    await page.fill('input[name="organization_name"]', 'Teste');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(page);

    // Add prize
    await page.click('a[href*="/prizes"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Linha');
    await page.selectOption('select[name="rule"]', 'one_line');
    await page.fill('input[name="sort_order"]', '1');
    await submitFormAndNavigate(page);

    // Navigate back to game show page to access cards link
    await page.click('a:has-text("Voltar")');
    await page.waitForLoadState('networkidle');

    // Generate cards
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '5');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('table tbody tr').first()).toBeVisible({ timeout: 10000 });
    await expect(page.locator('table tbody tr')).toHaveCount(5);

    // Navigate back to game show page
    await page.click('a:has-text("Voltar")');
    await page.waitForLoadState('networkidle');

    // Start game - this redirects to the draw page
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');

    // Draw a number
    await page.click('[data-number="10"]');
    await page.waitForLoadState('networkidle');

    // Open screen view in new tab
    const gameId = page.url().match(/\/games\/(\d+)/)[1];
    const screenPage = await page.context().newPage();
    await screenPage.goto(`${BASE_URL}/games/${gameId}/screen`);
    await screenPage.waitForLoadState('networkidle');

    // Screen should show the drawn number
    await expect(screenPage.locator('#last-number')).toContainText('10');
    await expect(screenPage.locator('#last-letter')).toContainText('B');
  });

  test('Card public view via QR code path', async ({ page }) => {
    // Setup game
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Cartela Pública');
    await page.fill('input[name="organization_name"]', 'Teste');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(page);

    // Add prize
    await page.click('a[href*="/prizes"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Linha');
    await page.selectOption('select[name="rule"]', 'one_line');
    await page.fill('input[name="sort_order"]', '1');
    await submitFormAndNavigate(page);

    // Navigate back to game show page to access cards link
    await page.click('a:has-text("Voltar")');
    await page.waitForLoadState('networkidle');

    // Generate cards
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '3');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('table tbody tr').first()).toBeVisible({ timeout: 10000 });
    await expect(page.locator('table tbody tr')).toHaveCount(3);

    // Get first card code
    const firstCardCode = await page.locator('table tbody tr').first().locator('td').first().textContent();

    // Navigate back to game show page
    await page.click('a:has-text("Voltar")');
    await page.waitForLoadState('networkidle');

    // Open card public view
    const gameId = page.url().match(/\/games\/(\d+)/)[1];
    const cardPage = await page.context().newPage();
    await cardPage.goto(`${BASE_URL}/games/${gameId}/card/${firstCardCode.trim()}`);
    await cardPage.waitForLoadState('networkidle');
    const numberToDraw = await cardPage.locator('td[data-number]').first().getAttribute('data-number');
    expect(numberToDraw).not.toBeNull();

    // Start game and draw a number present on this card
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    await page.click(`[data-number="${numberToDraw}"]`);
    await page.waitForLoadState('networkidle');

    // Should show card with drawn number marked
    await expect(cardPage.locator(`td[data-number="${numberToDraw}"]`)).toHaveClass(/bg-emerald-500/);
  });

  // test('Validate winner flow', async ({ page }) => {
  //   test.setTimeout(60000);
  //   // Setup game with cards
  //   await page.goto(`${BASE_URL}/games/create`);
  //   await page.waitForLoadState('networkidle');
  //   await page.fill('input[name="name"]', 'Jogo Validação');
  //   await page.fill('input[name="organization_name"]', 'Teste');
  //   await page.click('label:has(input[name="mode"][value="in_person"])');
  //   await page.click('label:has(input[name="card_format"][value="75"])');
  //   await submitFormAndNavigate(page);
  //
  //   // Add prize
  //   await page.click('a[href*="/prizes"]');
  //   await page.waitForLoadState('networkidle');
  //   await page.fill('input[name="name"]', 'Linha');
  //   await page.selectOption('select[name="rule"]', 'one_line');
  //   await page.fill('input[name="sort_order"]', '1');
  //   await submitFormAndNavigate(page);
  //
  //   // Navigate back to game show page to access cards link
  //   await page.click('a:has-text("Voltar")');
  //   await page.waitForLoadState('networkidle');
  //
  //   // Generate cards
  //   await page.click('a[href*="/cards"]');
  //   await page.waitForLoadState('networkidle');
  //   await page.fill('input[name="quantity"]', '5');
  //   await page.fill('input[name="blocks_count"]', '1');
  //   await submitFormAndNavigate(page);
  //   await expect(page.locator('table tbody tr').first()).toBeVisible({ timeout: 10000 });
  //   await expect(page.locator('table tbody tr')).toHaveCount(5);
  //
  //   // Get first card code from the cards page (before navigating back)
  //   const firstCardCode = await page.locator('table tbody tr').first().locator('td').first().textContent();
  //
  //   // Navigate back to game show page
  //   await page.click('a:has-text("Voltar")');
  //   await page.waitForLoadState('networkidle');
  //
  //   // Start game and draw numbers for a line
  //   await page.click('button:has-text("Iniciar partida")');
  //   await page.waitForLoadState('networkidle');
  //
  //   // Draw B column numbers (1-15) for first row - reduce wait times
  //   await page.click('[data-number="1"]');
  //   await page.click('[data-number="2"]');
  //   await page.click('[data-number="3"]');
  //   await page.click('[data-number="4"]');
  //   await page.click('[data-number="5"]');
  //   await page.waitForLoadState('networkidle');
  //
  //   // Validate winner using the card code we got earlier
  //   await page.fill('#card-code', firstCardCode.trim());
  //   await page.selectOption('#prize-select', { label: 'Linha — Linha horizontal' });
  //   await page.fill('#winner-name', 'João Silva');
  //
  //   // Click validate and wait for response
  //   const validatePromise = page.click('#validate-btn');
  //   const alertPromise = page.waitForSelector('#alert-box:not(.hidden)', { timeout: 10000 });
  //   await Promise.race([validatePromise, page.waitForTimeout(10000).then(() => { throw new Error('Validation timeout'); })]);
  //
  //   // Should show success
  //   await expect(page.locator('#alert-box')).toContainText('Ganhador validado', { timeout: 10000 });
  // });

  test('Undo draw functionality', async ({ page }) => {
    // Setup game
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Desfazer');
    await page.fill('input[name="organization_name"]', 'Teste');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(page);

    // Get game ID from URL
    const gameId = page.url().match(/\/games\/(\d+)/)[1];

    // Add prize - navigate directly to prizes page
    await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Linha');
    await page.selectOption('select[name="rule"]', 'one_line');
    await page.fill('input[name="sort_order"]', '1');
    await submitFormAndNavigate(page);

    // Navigate to game show page to access cards link
    await page.goto(`${BASE_URL}/games/${gameId}`);
    await page.waitForLoadState('networkidle');

    // Generate cards - wait for link to be visible
    await page.waitForSelector('a[href*="/cards"]', { state: 'visible', timeout: 10000 });
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }),
      page.click('a[href*="/cards"]')
    ]);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '5');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    // Success message: "5 cartela(s) gerada(s) no lote 1."
    await expect(page.locator('text=cartela(s) gerada(s)')).toBeVisible({ timeout: 10000 });

    // Navigate to draw page
    await page.goto(`${BASE_URL}/games/${gameId}/draw`);
    await page.waitForLoadState('networkidle');

    // Listen for console messages
    page.on('console', msg => console.log('BROWSER:', msg.type(), msg.text()));
    page.on('pageerror', err => console.log('BROWSER ERROR:', err.message));

    // Start game - the button triggers a page reload via window.location.reload()
    await page.click('button:has-text("Iniciar partida")');
    // Wait for page to reload and start button to be hidden (game started)
    await page.waitForLoadState('networkidle');
    await page.waitForFunction(() => {
      const startBtn = document.getElementById('start-btn');
      return startBtn && startBtn.classList.contains('hidden');
    }, { timeout: 15000 });

    await page.click('[data-number="10"]');
    // Wait for draw to be registered and state to update
    await page.waitForFunction(() => {
      const lastNumber = document.getElementById('last-number');
      return lastNumber && lastNumber.textContent === '10';
    }, { timeout: 15000 });

    // Click undo button
    await page.click('#undo-btn');

    // Wait for undo modal to appear
    await page.waitForSelector('#undo-modal:not(.hidden)', { state: 'visible', timeout: 5000 });

    // Fill reason and confirm
    await page.fill('#undo-reason', 'Número errado');
    await page.click('#undo-confirm');

    // Should show success and number removed
    await expect(page.locator('#alert-box')).toContainText('desfeito');
    await expect(page.locator('#last-number')).toContainText('--');
  });

  test('Pause and resume game', async ({ page }) => {
    // Setup complete game
    const gameId = await setupCompleteGame(page, 'Jogo Pausar');

    // Start game - navigate to draw page
    await page.goto(`${BASE_URL}/games/${gameId}/draw`);
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    await page.waitForFunction(() => {
      const startBtn = document.getElementById('start-btn');
      return startBtn && startBtn.classList.contains('hidden');
    }, { timeout: 15000 });

    // Pause
    await page.click('#pause-btn');
    await expect(page.locator('#paused-overlay')).toBeVisible();

    // Resume
    await page.click('#resume-btn');
    await expect(page.locator('#paused-overlay')).toBeHidden();
  });

  test('Finish game with reason', async ({ page }) => {
    // Setup complete game
    const gameId = await setupCompleteGame(page, 'Jogo Finalizar');

    // Start game - navigate to draw page
    await page.goto(`${BASE_URL}/games/${gameId}/draw`);
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    await page.waitForFunction(() => {
      const startBtn = document.getElementById('start-btn');
      return startBtn && startBtn.classList.contains('hidden');
    }, { timeout: 15000 });

    // Draw a number
    await page.click('[data-number="10"]');
    await page.waitForFunction(() => {
      const lastNumber = document.getElementById('last-number');
      return lastNumber && lastNumber.textContent === '10';
    }, { timeout: 15000 });

    // Finish game
    await page.click('#finish-btn');
    await page.fill('#finish-reason', 'Todas as pedras sorteadas');
    await page.click('#finish-confirm');

    // Should show finished status
    await expect(page.locator('#alert-box')).toContainText('encerrada');
  });

  test('PDF export of cards', async ({ page }) => {
    // Setup complete game
    const gameId = await setupCompleteGame(page, 'Jogo PDF');

    // Navigate to cards page and generate more cards for PDF
    await page.goto(`${BASE_URL}/games/${gameId}/cards`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '10');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=cartela(s) gerada(s)')).toBeVisible({ timeout: 10000 });

    // Click PDF export
    const downloadPromise = page.waitForEvent('download');
    await page.click('a[href*="/pdf"]');
    const download = await downloadPromise;

    // Verify download
    expect(download.suggestedFilename()).toMatch(/\.pdf$/);
  });

  test('Print preview of cards', async ({ page }) => {
    // Setup complete game
    const gameId = await setupCompleteGame(page, 'Jogo Impressão');

    // Navigate to cards page and generate more cards for print
    await page.goto(`${BASE_URL}/games/${gameId}/cards`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '6');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=cartela(s) gerada(s)')).toBeVisible({ timeout: 10000 });

    // Click print preview
    await page.goto(`${BASE_URL}/games/${gameId}/cards/print`);
    await page.waitForLoadState('networkidle');

    // Should show print preview with cards
    await expect(page.locator('.bingo-card').first()).toBeVisible();

    await page.selectOption('select[name="per_page"]', '4');
    await page.waitForURL(/per_page=4/);
    await expect(page.locator('.sheet')).toHaveClass(/sheet--4/);

    await page.evaluate(() => {
      window.print = () => {
        document.documentElement.dataset.printRequested = 'true';
      };
    });
    await page.locator('[data-action="print"]').click();
    await expect(page.locator('html')).toHaveAttribute('data-print-requested', 'true');
  });

  test('Threshold "na boa" persistence', async ({ page }) => {
    // Setup game
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Threshold');
    await page.fill('input[name="organization_name"]', 'Teste');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(page);

    // Add prize
    await page.click('a[href*="/prizes"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Linha');
    await page.selectOption('select[name="rule"]', 'one_line');
    await page.fill('input[name="sort_order"]', '1');
    await submitFormAndNavigate(page);

    // Navigate back to game show page
    await page.click('a:has-text("Voltar")');
    await page.waitForLoadState('networkidle');

    // Generate cards
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '10');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('table tbody tr').first()).toBeVisible({ timeout: 10000 });
    await expect(page.locator('table tbody tr')).toHaveCount(10);

    // Navigate back to game show page
    await page.click('a:has-text("Voltar")');
    await page.waitForLoadState('networkidle');

    // Start game
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');

    // Change threshold
    await page.selectOption('#threshold-select', '3');

    // Verify it's set
    await expect(page.locator('#threshold-select')).toHaveValue('3');

    // Reload page
    await page.reload();
    await page.waitForLoadState('networkidle');

    // Threshold should persist (from localStorage)
    await expect(page.locator('#threshold-select')).toHaveValue('3');
  });

  test('Custom pattern prize', async ({ page }) => {
    // Setup complete game
    const gameId = await setupCompleteGame(page, 'Jogo Pattern');

    // Add custom pattern prize - navigate directly to prizes page
    await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'X Pattern');
    await page.selectOption('select[name="rule"]', 'custom_pattern');
    await page.fill('input[name="sort_order"]', '2');

    // Click pattern cells to create X pattern
    // The pattern editor should be visible for custom_pattern
    await page.click('[data-pattern-grid] button[data-row="0"][data-column="0"]');
    await page.click('[data-pattern-grid] button[data-row="0"][data-column="4"]');
    await page.click('[data-pattern-grid] button[data-row="1"][data-column="1"]');
    await page.click('[data-pattern-grid] button[data-row="1"][data-column="3"]');
    await page.click('[data-pattern-grid] button[data-row="3"][data-column="1"]');
    await page.click('[data-pattern-grid] button[data-row="3"][data-column="3"]');
    await page.click('[data-pattern-grid] button[data-row="4"][data-column="0"]');
    await page.click('[data-pattern-grid] button[data-row="4"][data-column="4"]');

    await submitFormAndNavigate(page, '#prize-form');

    // Should be created
    await expect(page.locator('text=X Pattern')).toBeVisible();
  });

  test('Multiple games isolation', async ({ page }) => {
    // Create first game
    const gameAId = await setupCompleteGame(page, 'Jogo A');

    // Create second game in new tab
    const pageB = await page.context().newPage();
    await ensureLoggedIn(pageB);
    const gameBId = await setupCompleteGame(pageB, 'Jogo B', 'in_person');

    // Verify game A has its own draws
    await page.goto(`${BASE_URL}/games/${gameAId}/draw`);
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    await page.waitForFunction(() => {
      const startBtn = document.getElementById('start-btn');
      return startBtn && startBtn.classList.contains('hidden');
    }, { timeout: 15000 });
    await page.click('[data-number="10"]');
    await page.waitForFunction(() => {
      const lastNumber = document.getElementById('last-number');
      return lastNumber && lastNumber.textContent === '10';
    }, { timeout: 15000 });

    // Verify game B has its own draws
    await pageB.goto(`${BASE_URL}/games/${gameBId}/draw`);
    await pageB.waitForLoadState('networkidle');
    await pageB.click('button:has-text("Iniciar partida")');
    await pageB.waitForLoadState('networkidle');
    await pageB.waitForFunction(() => {
      const startBtn = document.getElementById('start-btn');
      return startBtn && startBtn.classList.contains('hidden');
    }, { timeout: 15000 });
    await pageB.click('[data-number="20"]');
    await pageB.waitForFunction(() => {
      const lastNumber = document.getElementById('last-number');
      return lastNumber && lastNumber.textContent === '20';
    }, { timeout: 15000 });

    // Verify isolation - game A should have draw 10, game B should have draw 20
    await page.goto(`${BASE_URL}/games/${gameAId}/draw`);
    await page.waitForLoadState('networkidle');
    await expect(page.locator('#last-number')).toContainText('10');

    await pageB.goto(`${BASE_URL}/games/${gameBId}/draw`);
    await pageB.waitForLoadState('networkidle');
    await expect(pageB.locator('#last-number')).toContainText('20');
  });

  test('Accessibility - keyboard navigation', async ({ page }) => {
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');

    // Verify key form elements are focusable and have focus-visible styles
    // Test name input
    await page.locator('input[name="name"]').focus();
    await expect(page.locator('input[name="name"]')).toBeFocused();
    const nameFocusStyles = await page.locator('input[name="name"]').evaluate(el => getComputedStyle(el).outlineWidth);
    expect(nameFocusStyles).not.toBe('0px');

    // Test organization_name input
    await page.locator('input[name="organization_name"]').focus();
    await expect(page.locator('input[name="organization_name"]')).toBeFocused();
    const orgFocusStyles = await page.locator('input[name="organization_name"]').evaluate(el => getComputedStyle(el).outlineWidth);
    expect(orgFocusStyles).not.toBe('0px');

    // Test mode radio button label (has tabindex="0" for accessibility)
    await page.locator('label:has(input[name="mode"][value="in_person"])').focus();
    await expect(page.locator('label:has(input[name="mode"][value="in_person"])')).toBeFocused();
    const modeFocusStyles = await page.locator('label:has(input[name="mode"][value="in_person"])').evaluate(el => getComputedStyle(el).outlineWidth);
    expect(modeFocusStyles).not.toBe('0px');

    // Test card_format radio button label (has tabindex="0" for accessibility)
    await page.locator('label:has(input[name="card_format"][value="75"])').focus();
    await expect(page.locator('label:has(input[name="card_format"][value="75"])')).toBeFocused();
    const formatFocusStyles = await page.locator('label:has(input[name="card_format"][value="75"])').evaluate(el => getComputedStyle(el).outlineWidth);
    expect(formatFocusStyles).not.toBe('0px');

    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.keyboard.press('Tab');
    await expect(page.locator('.skip-link')).toBeFocused();
    await expect(page.locator('.skip-link')).toBeVisible();
    await expect(page.locator('.skip-link')).toHaveAttribute('href', '#main-content');
  });

  test('Responsive design - mobile viewport', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 });
    await page.goto(BASE_URL);
    await page.waitForLoadState('networkidle');

    // Should still be usable
    await expect(page.locator('a:has-text("Nova partida")').first()).toBeVisible();

    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await expect(page.locator('input[name="name"]')).toBeVisible();
  });

  test('PWA manifest and service worker', async ({ page }) => {
    await page.goto(BASE_URL);
    await page.waitForLoadState('networkidle');

    // Check manifest link (can be relative or absolute)
    const manifestLink = page.locator('link[rel="manifest"]');
    await expect(manifestLink).toHaveAttribute('href', /manifest\.webmanifest$/);

    // Verify manifest.json is accessible and valid
    const manifestResponse = await page.request.get(`${BASE_URL}/manifest.webmanifest`);
    expect(manifestResponse.ok()).toBeTruthy();
    const manifest = await manifestResponse.json();
    expect(manifest.name).toBeTruthy();
    expect(manifest.start_url).toBeTruthy();
    expect(manifest.icons).toBeTruthy();

    // Verify service worker script is accessible (check for service worker patterns)
    const swResponse = await page.request.get(`${BASE_URL}/sw.js`);
    expect(swResponse.ok()).toBeTruthy();
    const swText = await swResponse.text();
    expect(swText.length).toBeGreaterThan(0);
    // Check for service worker event listeners
    expect(swText).toContain('addEventListener');
    expect(swText).toContain('install');
    expect(swText).toContain('fetch');

    // Verify offline page is accessible
    const offlineResponse = await page.request.get(`${BASE_URL}/offline.html`);
    expect(offlineResponse.ok()).toBeTruthy();
    expect(offlineResponse.headers()['content-security-policy']).toContain("script-src 'self'");
  });

  test('Offline page accessible', async ({ page }) => {
    await page.goto(`${BASE_URL}/offline.html`);
    await page.waitForLoadState('networkidle');
    // Page is in Portuguese: "Bingo indisponivel temporariamente" / "Sem conexao com o servidor"
    await expect(page.locator('body')).toContainText('indisponivel');
    await expect(page.locator('body')).toContainText('conexao');
  });

  test('Card digital marking', async ({ page }) => {
    // Setup complete game
    const gameId = await setupCompleteGame(page, 'Jogo Digital');

    // Get first card code
    await page.goto(`${BASE_URL}/games/${gameId}/cards`);
    await page.waitForLoadState('networkidle');
    const firstCardCode = await page.locator('table tbody tr').first().locator('td').first().textContent();

    // Start game and draw
    await page.goto(`${BASE_URL}/games/${gameId}/draw`);
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    await page.waitForFunction(() => {
      const startBtn = document.getElementById('start-btn');
      return startBtn && startBtn.classList.contains('hidden');
    }, { timeout: 15000 });
    await page.click('[data-number="5"]');
    await page.waitForFunction(() => {
      const lastNumber = document.getElementById('last-number');
      return lastNumber && lastNumber.textContent === '5';
    }, { timeout: 15000 });

    // Open card digital view
    const cardPage = await page.context().newPage();
    await cardPage.goto(`${BASE_URL}/games/${gameId}/card/${firstCardCode.trim()}`);
    await cardPage.waitForLoadState('networkidle');

    // Mark a cell that was not drawn
    const markableCell = cardPage.locator('td[data-number]:not([data-number="5"])').first();
    const numberToMark = await markableCell.getAttribute('data-number');
    expect(numberToMark).not.toBeNull();
    await markableCell.click();

    // Should show as marked (amber)
    await expect(markableCell).toHaveClass(/bg-amber-500/);

    // Click again to unmark
    await markableCell.click();
    await expect(markableCell).not.toHaveClass(/bg-amber-500/);
  });

  test('Winner undo functionality', async ({ page }) => {
    // Setup complete game
    const gameId = await setupCompleteGame(page, 'Jogo Undo Winner');

    // Get first card code
    await page.goto(`${BASE_URL}/games/${gameId}/cards`);
    await page.waitForLoadState('networkidle');
    const firstCardCode = await page.locator('table tbody tr').first().locator('td').first().textContent();

    // Start game
    await page.goto(`${BASE_URL}/games/${gameId}/draw`);
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    await page.waitForFunction(() => {
      const startBtn = document.getElementById('start-btn');
      return startBtn && startBtn.classList.contains('hidden');
    }, { timeout: 15000 });

    // Draw all numbers (1-75) to ensure the card wins
    for (let num = 1; num <= 75; num++) {
      await page.click(`[data-number="${num}"]`);
      await page.waitForLoadState('networkidle');
    }

    // Validate winner
    await page.fill('#card-code', firstCardCode.trim());
    await page.selectOption('#prize-select', { label: 'Linha — Linha horizontal' });
    await page.fill('#winner-name', 'João Silva');

    // Wait for API response after validation
    const validateResponse = page.waitForResponse(response =>
      response.url().includes('/winners/validate') && response.status() === 200
    );
    await page.click('#validate-btn');
    await validateResponse;
    await expect(page.locator('#alert-box')).toContainText('GANHADOR');

    // Wait for state to update and render to complete
    await page.waitForTimeout(2000);

    // Wait for winner to appear in list, then click undo
    await page.waitForSelector('button[data-winner-undo]', { state: 'visible', timeout: 15000 });

    // Undo winner
    await page.click('button[data-winner-undo]');
    await page.fill('#winner-undo-reason', 'Cartela não vendida');
    await page.click('#winner-undo-confirm');
    await expect(page.locator('#alert-box')).toContainText('desfeita');
  });

  test('Advance prize functionality', async ({ page }) => {
    // Setup complete game
    const gameId = await setupCompleteGame(page, 'Jogo Avançar Prêmio');

    // Add second prize (Cartela Cheia, sort_order=2) - FIRST in 'desc' sequence
    await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Cartela Cheia');
    await page.selectOption('select[name="rule"]', 'full_card');
    await page.fill('input[name="sort_order"]', '2');
    await submitFormAndNavigate(page, '#prize-form');

    // Add third prize (Terno, sort_order=3) - SECOND in 'desc' sequence
    await page.fill('input[name="name"]', 'Terno');
    await page.selectOption('select[name="rule"]', 'two_lines');
    await page.fill('input[name="sort_order"]', '3');
    await submitFormAndNavigate(page, '#prize-form');

    // Start game
    await page.goto(`${BASE_URL}/games/${gameId}/draw`);
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    await page.waitForFunction(() => {
      const startBtn = document.getElementById('start-btn');
      return startBtn && startBtn.classList.contains('hidden');
    }, { timeout: 15000 });

    // Draw all numbers to ensure first prize (Cartela Cheia, sort_order=2) is won
    for (let num = 1; num <= 75; num++) {
      await page.click(`[data-number="${num}"]`);
      await page.waitForLoadState('networkidle');
    }

    // Validate first winner (Cartela Cheia - first in 'desc' sequence)
    await page.goto(`${BASE_URL}/games/${gameId}/cards`);
    await page.waitForLoadState('networkidle');
    const firstCardCode = await page.locator('table tbody tr').first().locator('td').first().textContent();

    await page.goto(`${BASE_URL}/games/${gameId}/draw`);
    await page.waitForLoadState('networkidle');
    await page.fill('#card-code', firstCardCode.trim());
    await page.selectOption('#prize-select', { label: 'Cartela Cheia — Cartela cheia' });

    // Wait for API response after validation
    const validateResponse = page.waitForResponse(response =>
      response.url().includes('/winners/validate') && response.status() === 200
    );
    await page.click('#validate-btn');
    await validateResponse;
    await expect(page.locator('#alert-box')).toContainText('Ganhador');

    // Wait for state to update and render to complete
    await page.waitForTimeout(2000);

    // Wait for advance button to appear (state updated) - should show because Terno is next
    await page.waitForSelector('#advance-btn:not(.hidden)', { state: 'visible', timeout: 15000 });

    // Click advance prize
    await page.click('#advance-btn');
    await page.click('#advance-confirm');

    // Should show next prize (Terno - sort_order=3)
    await expect(page.locator('#current-prize-name')).toContainText('Terno');
  });
});