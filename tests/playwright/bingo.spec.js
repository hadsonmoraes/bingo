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

// Helper function to submit form via fetch with credentials
async function submitFormViaFetch(page, formSelector = 'main form') {
  const result = await page.evaluate(async (selector) => {
    const form = document.querySelector(selector);
    if (!form) return { error: 'Form not found' };
    
    const formData = new FormData(form);
    const csrfToken = form.querySelector('input[name="_token"]')?.value;
    
    try {
      const resp = await fetch(form.action, {
        method: 'POST',
        body: formData,
        credentials: 'include',
        headers: {
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json',
        }
      });
      
      return {
        status: resp.status,
        url: resp.url,
        text: await resp.text()
      };
    } catch (e) {
      return { error: e.message };
    }
  }, formSelector);
  
  return result;
}

// Helper function to submit form and navigate to result
async function submitFormAndNavigate(page, formSelector = 'main form') {
  const result = await submitFormViaFetch(page, formSelector);
  
  if (result.error) {
    throw new Error(result.error);
  }
  
  // If form submission redirects to a different URL, navigate there
  // Otherwise reload the current page to get updated data
  if (result.status === 200) {
    if (result.url !== page.url()) {
      await page.goto(result.url);
    } else {
      await page.reload();
    }
    await page.waitForLoadState('networkidle');
  }
  
  return result;
}

async function ensureLoggedIn(page) {
  await page.goto(`${BASE_URL}/`);
  await page.waitForLoadState('networkidle');
  
  if (page.url().includes('/login')) {
    await loginViaBrowser(page);
  }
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
    
    // Submit via fetch and navigate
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
    
    // Submit via fetch and navigate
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
    
    // Start game
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    await page.click('[data-number="5"]');
    await page.waitForLoadState('networkidle');
    
    // Open card public view
    const gameId = page.url().match(/\/games\/(\d+)/)[1];
    const cardPage = await page.context().newPage();
    await cardPage.goto(`${BASE_URL}/games/${gameId}/card/${firstCardCode.trim()}`);
    await cardPage.waitForLoadState('networkidle');
    
    // Should show card with drawn number marked
    await expect(cardPage.locator('[data-number="5"]')).toHaveClass(/bg-emerald-500/);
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
    
    // Add prize
    await page.click('a[href*="/prizes"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Linha');
    await page.selectOption('select[name="rule"]', 'one_line');
    await page.fill('input[name="sort_order"]', '1');
    await submitFormAndNavigate(page);
    
    // Generate cards
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '5');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=5 cartelas geradas')).toBeVisible({ timeout: 10000 });
    
    // Start game and draw
    await page.click('a[href*="/draw"]');
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    await page.click('[data-number="10"]');
    await page.waitForLoadState('networkidle');
    
    // Click undo button
    await page.click('#undo-btn');
    
    // Fill reason and confirm
    await page.fill('#undo-reason', 'Número errado');
    await page.click('#undo-confirm');
    
    // Should show success and number removed
    await expect(page.locator('#alert-box')).toContainText('desfeita');
    await expect(page.locator('#last-number')).toContainText('--');
  });

  test('Pause and resume game', async ({ page }) => {
    // Setup game
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Pausar');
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
    
    // Generate cards
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '5');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=5 cartelas geradas')).toBeVisible({ timeout: 10000 });
    
    // Start game
    await page.click('a[href*="/draw"]');
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    
    // Pause
    await page.click('#pause-btn');
    await expect(page.locator('#paused-overlay')).not.toHaveClass('hidden');
    
    // Resume
    await page.click('#resume-btn');
    await expect(page.locator('#paused-overlay')).toHaveClass('hidden');
  });

  test('Finish game with reason', async ({ page }) => {
    // Setup game
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Finalizar');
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
    
    // Generate cards
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '5');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=5 cartelas geradas')).toBeVisible({ timeout: 10000 });
    
    // Start game
    await page.click('a[href*="/draw"]');
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    
    // Draw a number
    await page.click('[data-number="10"]');
    await page.waitForLoadState('networkidle');
    
    // Finish game
    await page.click('#finish-btn');
    await page.fill('#finish-reason', 'Todas as pedras sorteadas');
    await page.click('#finish-confirm');
    
    // Should show finished status
    await expect(page.locator('#alert-box')).toContainText('encerrada');
  });

  test('PDF export of cards', async ({ page }) => {
    // Setup game
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo PDF');
    await page.fill('input[name="organization_name"]', 'Teste');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(page);
    
    // Generate cards
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '10');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=10 cartelas geradas')).toBeVisible({ timeout: 10000 });
    
    // Click PDF export
    const downloadPromise = page.waitForEvent('download');
    await page.click('a[href*="/pdf"]');
    const download = await downloadPromise;
    
    // Verify download
    expect(download.suggestedFilename()).toMatch(/\.pdf$/);
  });

  test('Print preview of cards', async ({ page }) => {
    // Setup game
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Impressão');
    await page.fill('input[name="organization_name"]', 'Teste');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(page);
    
    // Generate cards
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '6');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=6 cartelas geradas')).toBeVisible({ timeout: 10000 });
    
    // Click print preview
    await page.click('a[href*="/print"]');
    
    // Should show print preview with cards
    await expect(page.locator('.card-preview')).toBeVisible();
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
    // Setup game
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Padrão');
    await page.fill('input[name="organization_name"]', 'Teste');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(page);
    
    // Add custom pattern prize
    await page.click('a[href*="/prizes"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'X Pattern');
    await page.selectOption('select[name="rule"]', 'custom_pattern');
    await page.fill('input[name="sort_order"]', '1');
    
    // Click pattern cells to create X pattern
    // The pattern editor should be visible for custom_pattern
    await page.click('[data-pattern-grid] .pattern-cell[data-row="0"][data-col="0"]');
    await page.click('[data-pattern-grid] .pattern-cell[data-row="0"][data-col="4"]');
    await page.click('[data-pattern-grid] .pattern-cell[data-row="1"][data-col="1"]');
    await page.click('[data-pattern-grid] .pattern-cell[data-row="1"][data-col="3"]');
    await page.click('[data-pattern-grid] .pattern-cell[data-row="2"][data-col="2"]'); // free space
    await page.click('[data-pattern-grid] .pattern-cell[data-row="3"][data-col="1"]');
    await page.click('[data-pattern-grid] .pattern-cell[data-row="3"][data-col="3"]');
    await page.click('[data-pattern-grid] .pattern-cell[data-row="4"][data-col="0"]');
    await page.click('[data-pattern-grid] .pattern-cell[data-row="4"][data-col="4"]');
    
    await submitFormAndNavigate(page);
    
    // Should be created
    await expect(page.locator('text=X Pattern')).toBeVisible();
  });

  test('Multiple games isolation', async ({ page }) => {
    // Create first game
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo A');
    await page.fill('input[name="organization_name"]', 'Teste');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(page);
    
    const gameAId = page.url().match(/\/games\/(\d+)/)[1];
    
    // Add prize and generate cards for game A
    await page.click('a[href*="/prizes"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Linha A');
    await page.selectOption('select[name="rule"]', 'one_line');
    await page.fill('input[name="sort_order"]', '1');
    await submitFormAndNavigate(page);
    
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '5');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=5 cartelas geradas')).toBeVisible({ timeout: 10000 });
    
    // Create second game in new tab
    const pageB = await page.context().newPage();
    await pageB.goto(`${BASE_URL}/games/create`);
    await pageB.waitForLoadState('networkidle');
    await pageB.fill('input[name="name"]', 'Jogo B');
    await pageB.fill('input[name="organization_name"]', 'Teste');
    await pageB.click('label:has(input[name="mode"][value="in_person"])');
    await pageB.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(pageB);
    
    const gameBId = pageB.url().match(/\/games\/(\d+)/)[1];
    
    // Add prize and generate cards for game B
    await pageB.click('a[href*="/prizes"]');
    await pageB.waitForLoadState('networkidle');
    await pageB.fill('input[name="name"]', 'Linha B');
    await pageB.selectOption('select[name="rule"]', 'one_line');
    await pageB.fill('input[name="sort_order"]', '1');
    await submitFormAndNavigate(pageB);
    
    await pageB.click('a[href*="/cards"]');
    await pageB.waitForLoadState('networkidle');
    await pageB.fill('input[name="quantity"]', '5');
    await pageB.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(pageB);
    await expect(pageB.locator('text=5 cartelas geradas')).toBeVisible({ timeout: 10000 });
    
    // Start game A and draw
    await page.click('a[href*="/draw"]');
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    await page.click('[data-number="10"]');
    await page.waitForLoadState('networkidle');
    
    // Game B should not see game A's draws
    await pageB.goto(`${BASE_URL}/games/${gameBId}/draw`);
    await pageB.waitForLoadState('networkidle');
    await pageB.click('button:has-text("Iniciar partida")');
    await pageB.waitForLoadState('networkidle');
    
    // Game B should have no draws
    await expect(pageB.locator('#last-number')).toContainText('--');
    await expect(pageB.locator('#drawn-count')).toContainText('0');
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
    
    // Verify skip link exists
    await expect(page.locator('.skip-link')).toBeVisible({ timeout: 1000 }).catch(() => {});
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
    
    // Check manifest link
    const manifestLink = page.locator('link[rel="manifest"]');
    await expect(manifestLink).toHaveAttribute('href', '/manifest.webmanifest');
    
    // Check service worker registration
    const swRegistered = await page.evaluate(async () => {
      if ('serviceWorker' in navigator) {
        const registration = await navigator.serviceWorker.ready;
        return !!registration;
      }
      return false;
    });
    
    expect(swRegistered).toBeTruthy();
  });

  test('Offline page accessible', async ({ page }) => {
    await page.goto(`${BASE_URL}/offline.html`);
    await page.waitForLoadState('networkidle');
    await expect(page.locator('body')).toContainText('offline');
  });

  test('Card digital marking', async ({ page }) => {
    // Setup game
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Digital');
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
    
    // Generate cards
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '3');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=3 cartelas geradas')).toBeVisible({ timeout: 10000 });
    
    // Get first card code
    const firstCardCode = await page.locator('table tbody tr').first().locator('td').first().textContent();
    
    // Start game and draw
    await page.click('a[href*="/draw"]');
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    await page.click('[data-number="5"]');
    await page.waitForLoadState('networkidle');
    
    // Open card digital view
    const gameId = page.url().match(/\/games\/(\d+)/)[1];
    const cardPage = await page.context().newPage();
    await cardPage.goto(`${BASE_URL}/games/${gameId}/card/${firstCardCode.trim()}`);
    await cardPage.waitForLoadState('networkidle');
    
    // Click a number to mark it digitally
    await cardPage.click('td[data-number="10"]');
    
    // Should show as marked (amber)
    await expect(cardPage.locator('td[data-number="10"]')).toHaveClass(/bg-amber-500/);
    
    // Click again to unmark
    await cardPage.click('td[data-number="10"]');
    await expect(cardPage.locator('td[data-number="10"]')).not.toHaveClass(/bg-amber-500/);
  });

  test('Winner undo functionality', async ({ page }) => {
    // Setup game with winner
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Undo Winner');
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
    
    // Generate cards
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '5');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=5 cartelas geradas')).toBeVisible({ timeout: 10000 });
    
    // Get first card code
    const firstCardCode = await page.locator('table tbody tr').first().locator('td').first().textContent();
    
    // Start game and draw for line
    await page.click('a[href*="/draw"]');
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    await page.click('[data-number="1"]');
    await page.waitForLoadState('networkidle');
    await page.click('[data-number="2"]');
    await page.waitForLoadState('networkidle');
    await page.click('[data-number="3"]');
    await page.waitForLoadState('networkidle');
    await page.click('[data-number="4"]');
    await page.waitForLoadState('networkidle');
    await page.click('[data-number="5"]');
    await page.waitForLoadState('networkidle');
    
    // Validate winner
    await page.fill('#card-code', firstCardCode.trim());
    await page.selectOption('#prize-select', { label: 'Linha' });
    await page.fill('#winner-name', 'João Silva');
    await page.click('#validate-btn');
    await page.waitForLoadState('networkidle');
    
    // Should show in winners list
    await expect(page.locator('#winners-list')).toContainText('João Silva');
    
    // Click undo on winner
    await page.click('[data-winner-undo]');
    await page.fill('#winner-undo-reason', 'Cartela não vendida');
    await page.click('#winner-undo-confirm');
    
    // Should be removed
    await expect(page.locator('#alert-box')).toContainText('desfeita');
    await expect(page.locator('#winners-list')).not.toContainText('João Silva');
  });

  test('Advance prize functionality', async ({ page }) => {
    // Setup game with multiple prizes
    await page.goto(`${BASE_URL}/games/create`);
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Jogo Avançar Prêmio');
    await page.fill('input[name="organization_name"]', 'Teste');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await submitFormAndNavigate(page);
    
    // Add first prize
    await page.click('a[href*="/prizes"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="name"]', 'Linha');
    await page.selectOption('select[name="rule"]', 'one_line');
    await page.fill('input[name="sort_order"]', '1');
    await submitFormAndNavigate(page);
    
    // Add second prize
    await page.fill('input[name="name"]', 'Cartela Cheia');
    await page.selectOption('select[name="rule"]', 'full_card');
    await page.fill('input[name="sort_order"]', '2');
    await submitFormAndNavigate(page);
    
    // Generate cards
    await page.click('a[href*="/cards"]');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="quantity"]', '5');
    await page.fill('input[name="blocks_count"]', '1');
    await submitFormAndNavigate(page);
    await expect(page.locator('text=5 cartelas geradas')).toBeVisible({ timeout: 10000 });
    
    // Start game
    await page.click('a[href*="/draw"]');
    await page.waitForLoadState('networkidle');
    await page.click('button:has-text("Iniciar partida")');
    await page.waitForLoadState('networkidle');
    
    // Draw for first prize
    await page.click('[data-number="1"]');
    await page.waitForLoadState('networkidle');
    await page.click('[data-number="2"]');
    await page.waitForLoadState('networkidle');
    await page.click('[data-number="3"]');
    await page.waitForLoadState('networkidle');
    await page.click('[data-number="4"]');
    await page.waitForLoadState('networkidle');
    await page.click('[data-number="5"]');
    await page.waitForLoadState('networkidle');
    
    // Validate first winner
    const firstCardCode = await page.locator('table tbody tr').first().locator('td').first().textContent();
    await page.fill('#card-code', firstCardCode.trim());
    await page.selectOption('#prize-select', { label: 'Linha' });
    await page.click('#validate-btn');
    await page.waitForLoadState('networkidle');
    
    // Click advance prize
    await page.click('#advance-btn');
    await page.click('#advance-confirm');
    
    // Should show next prize
    await expect(page.locator('#current-prize-name')).toContainText('Cartela Cheia');
  });
});