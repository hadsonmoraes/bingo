# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: tests/playwright/eligibility.spec.js >> Elegibilidade de Cartelas por Prêmio >> Cartela criada durante prêmio não participa do prêmio atual
- Location: tests/playwright/eligibility.spec.js:162:3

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
  7   | async function loginViaBrowser(page) {
  8   |   await page.goto(`${BASE_URL}/login`);
  9   |   await page.waitForLoadState('networkidle');
  10  | 
  11  |   await page.fill('input[name="email"]', TEST_EMAIL);
  12  |   await page.fill('input[name="password"]', TEST_PASSWORD);
  13  | 
  14  |   await Promise.all([
> 15  |     page.waitForNavigation({ waitUntil: 'networkidle' }),
      |          ^ Error: page.waitForNavigation: Test timeout of 30000ms exceeded.
  16  |     page.click('button[type="submit"]')
  17  |   ]);
  18  | 
  19  |   if (page.url().includes('/login')) {
  20  |     await page.goto(`${BASE_URL}/register`);
  21  |     await page.waitForLoadState('networkidle');
  22  | 
  23  |     await page.fill('input[name="name"]', 'Test User');
  24  |     await page.fill('input[name="email"]', TEST_EMAIL);
  25  |     await page.fill('input[name="password"]', TEST_PASSWORD);
  26  |     await page.fill('input[name="password_confirmation"]', TEST_PASSWORD);
  27  | 
  28  |     await Promise.all([
  29  |       page.waitForNavigation({ waitUntil: 'networkidle' }),
  30  |       page.click('button[type="submit"]')
  31  |     ]);
  32  |   }
  33  | 
  34  |   await expect(page).not.toHaveURL(/\/login/);
  35  | }
  36  | 
  37  | async function submitFormAndNavigate(page, formSelector = 'main form') {
  38  |   const form = page.locator(formSelector).first();
  39  |   await expect(form).toBeVisible({ timeout: 10000 });
  40  | 
  41  |   const submitBtn = form.locator('button[type="submit"], input[type="submit"], button:has-text("Cadastrar"), button:has-text("Criar"), button:has-text("Gerar"), button:has-text("Avançar"), button:has-text("Validar"), button:has-text("Imprimir"), button:has-text("Exportar")').first();
  42  |   await expect(submitBtn).toBeVisible({ timeout: 5000 });
  43  | 
  44  |   const [response] = await Promise.all([
  45  |     page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }),
  46  |     submitBtn.click()
  47  |   ]);
  48  | 
  49  |   await page.waitForLoadState('networkidle');
  50  | 
  51  |   if (!response?.ok()) {
  52  |     throw new Error(`Form submission failed with HTTP ${response?.status() ?? 'no response'}.`);
  53  |   }
  54  | 
  55  |   return { status: response.status(), url: page.url() };
  56  | }
  57  | 
  58  | async function ensureLoggedIn(page) {
  59  |   await page.goto(`${BASE_URL}/`);
  60  |   await page.waitForLoadState('networkidle');
  61  | 
  62  |   if (page.url().includes('/login')) {
  63  |     await loginViaBrowser(page);
  64  |   }
  65  | }
  66  | 
  67  | async function setupCompleteGame(page, gameName = 'Test Game Eligibility') {
  68  |   // Create game
  69  |   await page.goto(`${BASE_URL}/games/create`);
  70  |   await page.waitForLoadState('networkidle');
  71  |   await page.fill('input[name="name"]', gameName);
  72  |   await page.fill('input[name="organization_name"]', 'Teste Elegibilidade');
  73  |   await page.click('label:has(input[name="mode"][value="in_person"])');
  74  |   await page.click('label:has(input[name="card_format"][value="75"])');
  75  |   await submitFormAndNavigate(page);
  76  | 
  77  |   const gameId = page.url().match(/\/games\/(\d+)/)[1];
  78  | 
  79  |   // Add 3 prizes
  80  |   for (let i = 1; i <= 3; i++) {
  81  |     await page.goto(`${BASE_URL}/games/${gameId}/prizes`);
  82  |     await page.waitForLoadState('networkidle');
  83  |     await page.fill('input[name="name"]', `Prêmio ${i}`);
  84  |     await page.selectOption('select[name="rule"]', 'one_line');
  85  |     await page.fill('input[name="sort_order"]', String(i));
  86  |     await submitFormAndNavigate(page);
  87  |   }
  88  | 
  89  |   // Generate cards before starting
  90  |   await page.goto(`${BASE_URL}/games/${gameId}/cards`);
  91  |   await page.waitForLoadState('networkidle');
  92  |   await page.fill('input[name="quantity"]', '5');
  93  |   await page.fill('input[name="blocks_count"]', '1');
  94  |   await submitFormAndNavigate(page);
  95  |   await expect(page.locator('text=cartela(s) gerada(s)')).toBeVisible({ timeout: 10000 });
  96  | 
  97  |   return gameId;
  98  | }
  99  | 
  100 | test.describe('Elegibilidade de Cartelas por Prêmio', () => {
  101 |   test.beforeEach(async ({ page }) => {
  102 |     await page.setViewportSize({ width: 1280, height: 720 });
  103 |     await ensureLoggedIn(page);
  104 |   });
  105 | 
  106 |   test('Cartela criada antes do 1º prêmio participa de todos', async ({ page }) => {
  107 |     const gameId = await setupCompleteGame(page, 'Elegibilidade Teste 1');
  108 | 
  109 |     // Start the game
  110 |     await page.click('button:has-text("Iniciar partida")');
  111 |     await page.waitForLoadState('networkidle');
  112 | 
  113 |     // Navigate to cards page
  114 |     await page.click('a[href*="/cards"]');
  115 |     await page.waitForLoadState('networkidle');
```