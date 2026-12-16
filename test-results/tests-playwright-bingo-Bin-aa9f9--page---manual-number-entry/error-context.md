# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: tests/playwright/bingo.spec.js >> Bingo Application - Visual Tests >> In-person draw page - manual number entry
- Location: tests/playwright/bingo.spec.js:238:3

# Error details

```
Test timeout of 30000ms exceeded while running "beforeEach" hook.
```

```
Error: page.waitForNavigation: Test timeout of 30000ms exceeded.
=========================== logs ===========================
waiting for navigation until "networkidle"
============================================================
```

# Page snapshot

```yaml
- generic [ref=f1e2]:
  - link "B Bingo" [ref=f1e3] [cursor=pointer]:
    - /url: ""
    - generic [ref=f1e4]: B
    - text: Bingo
  - generic [ref=f1e6]:
    - generic [ref=f1e7]:
      - generic [ref=f1e8]: E-mail
      - textbox "E-mail" [required] [ref=f1e9]: test@example.com
    - generic [ref=f1e10]:
      - generic [ref=f1e11]: Senha
      - textbox "Senha" [active] [required] [ref=f1e12]: password123
    - generic [ref=f1e14]:
      - checkbox "Lembrar de mim" [ref=f1e15]
      - generic [ref=f1e16]: Lembrar de mim
    - generic [ref=f1e17]:
      - link "Esqueceu a senha?" [ref=f1e18] [cursor=pointer]:
        - /url: /forgot-password
      - button "Entrar" [ref=f1e19] [cursor=pointer]
```

# Test source

```ts
  1   | import { test, expect } from '@playwright/test';
  2   | 
  3   | const BASE_URL = 'http://localhost:8000';
  4   | const TEST_EMAIL = 'test@example.com';
  5   | const TEST_PASSWORD = 'password123';
  6   | 
  7   | // Helper function to login via browser
  8   | async function loginViaBrowser(page) {
  9   |   await page.goto(`${BASE_URL}/login`);
  10  |   await page.waitForLoadState('networkidle');
  11  | 
  12  |   await page.fill('input[name="email"]', TEST_EMAIL);
  13  |   await page.fill('input[name="password"]', TEST_PASSWORD);
  14  | 
  15  |   await Promise.all([
> 16  |     page.waitForNavigation({ waitUntil: 'networkidle' }),
      |          ^ Error: page.waitForNavigation: Test timeout of 30000ms exceeded.
  17  |     page.click('button[type="submit"]')
  18  |   ]);
  19  | 
  20  |   if (page.url().includes('/login')) {
  21  |     console.log('Login failed, registering new user...');
  22  |     await page.goto(`${BASE_URL}/register`);
  23  |     await page.waitForLoadState('networkidle');
  24  | 
  25  |     await page.fill('input[name="name"]', 'Test User');
  26  |     await page.fill('input[name="email"]', TEST_EMAIL);
  27  |     await page.fill('input[name="password"]', TEST_PASSWORD);
  28  |     await page.fill('input[name="password_confirmation"]', TEST_PASSWORD);
  29  | 
  30  |     await Promise.all([
  31  |       page.waitForNavigation({ waitUntil: 'networkidle' }),
  32  |       page.click('button[type="submit"]')
  33  |     ]);
  34  |   }
  35  | 
  36  |   await expect(page).not.toHaveURL(/\/login/);
  37  | }
  38  | 
  39  | // Helper function to submit form and navigate to result using browser's native form submission
  40  | async function submitFormAndNavigate(page, formSelector = 'main form') {
  41  |   const form = page.locator(formSelector).first();
  42  |   await expect(form).toBeVisible({ timeout: 10000 });
  43  | 
  44  |   // Get the submit button within the form - try multiple selectors
  45  |   const submitBtn = form.locator('button[type="submit"], input[type="submit"], button:has-text("Cadastrar"), button:has-text("Criar"), button:has-text("Gerar"), button:has-text("Avançar"), button:has-text("Validar"), button:has-text("Imprimir"), button:has-text("Exportar")').first();
  46  |   await expect(submitBtn).toBeVisible({ timeout: 5000 });
  47  | 
  48  |   // Submit the form and retain the actual response from the browser navigation
  49  |   const [response] = await Promise.all([
  50  |     page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }),
  51  |     submitBtn.click()
  52  |   ]);
  53  | 
  54  |   await page.waitForLoadState('networkidle');
  55  | 
  56  |   if (!response?.ok()) {
  57  |     throw new Error(`Form submission failed with HTTP ${response?.status() ?? 'no response'}.`);
  58  |   }
  59  | 
  60  |   return { status: response.status(), url: page.url() };
  61  | }
  62  | 
  63  | async function ensureLoggedIn(page) {
  64  |   await page.goto(`${BASE_URL}/`);
  65  |   await page.waitForLoadState('networkidle');
  66  | 
  67  |   if (page.url().includes('/login')) {
  68  |     await loginViaBrowser(page);
  69  |   }
  70  | }
  71  | 
  72  | // Helper function to set up a complete game with prize and cards
  73  | async function setupCompleteGame(page, gameName = 'Test Game', mode = 'in_person') {
  74  |   // Create game
  75  |   await page.goto(`${BASE_URL}/games/create`);
  76  |   await page.waitForLoadState('networkidle');
  77  |   await page.fill('input[name="name"]', gameName);
  78  |   await page.fill('input[name="organization_name"]', 'Teste');
  79  |   await page.click(`label:has(input[name="mode"][value="${mode}"])`);
  80  |   await page.click('label:has(input[name="card_format"][value="75"])');
  81  |   await submitFormAndNavigate(page);
  82  | 
  83  |   // Get game ID from URL
  84  |   const gameId = page.url().match(/\/games\/(\d+)/)[1];
  85  | 
  86  |   // Add prize - navigate directly to prizes page
  87  |   await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
  88  |   await page.waitForLoadState('networkidle');
  89  |   await page.fill('input[name="name"]', 'Linha');
  90  |   await page.selectOption('select[name="rule"]', 'one_line');
  91  |   await page.fill('input[name="sort_order"]', '1');
  92  |   await submitFormAndNavigate(page);
  93  | 
  94  |   // Generate cards - navigate directly to cards page
  95  |   await page.goto(`${BASE_URL}/games/${gameId}/cards`);
  96  |   await page.waitForLoadState('networkidle');
  97  |   await page.fill('input[name="quantity"]', '5');
  98  |   await page.fill('input[name="blocks_count"]', '1');
  99  |   await submitFormAndNavigate(page);
  100 |   await expect(page.locator('text=cartela(s) gerada(s)')).toBeVisible({ timeout: 10000 });
  101 | 
  102 |   return gameId;
  103 | }
  104 | 
  105 | test.describe('Bingo Application - Visual Tests', () => {
  106 |   test.beforeEach(async ({ page }) => {
  107 |     await page.setViewportSize({ width: 1280, height: 720 });
  108 |     await ensureLoggedIn(page);
  109 |   });
  110 | 
  111 |   test('Home page loads and shows games list', async ({ page }) => {
  112 |     await page.goto(BASE_URL);
  113 |     await page.waitForLoadState('networkidle');
  114 |     await expect(page).toHaveTitle(/Partidas/);
  115 | 
  116 |     // Check for create game button (text "Nova partida") - use first one
```