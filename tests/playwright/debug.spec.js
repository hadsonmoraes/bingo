import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const TEST_EMAIL = 'test@example.com';
const TEST_PASSWORD = 'password123';

async function loginViaBrowser(page) {
  await page.goto(`${BASE_URL}/login`);
  await page.waitForLoadState('networkidle');
  
  // Fill login form
  await page.fill('input[name="email"]', TEST_EMAIL);
  await page.fill('input[name="password"]', TEST_PASSWORD);
  
  // Submit and wait for navigation
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle' }),
    page.click('button[type="submit"]')
  ]);
  
  console.log('After login, URL:', page.url());
  
  // If still on login page, try to register
  if (page.url().includes('/login')) {
    console.log('Login failed, trying to register...');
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
    
    console.log('After register, URL:', page.url());
  }
  
  // Should be on dashboard now
  await expect(page).not.toHaveURL(/\/login/);
}

test('Debug game creation with browser login', async ({ page }) => {
  await page.setViewportSize({ width: 1280, height: 720 });
  
  // Login via browser
  await loginViaBrowser(page);
  
  // Now navigate to create page
  await page.goto(`${BASE_URL}/games/create`);
  await page.waitForLoadState('networkidle');
  
  console.log('Current URL:', page.url());
  
  // Check if we're redirected to login
  if (page.url().includes('/login')) {
    console.log('Redirected to login - session not persisting');
    return;
  }
  
  // Fill game creation form
  await page.fill('input[name="name"]', 'Teste Bingo Presencial');
  await page.fill('input[name="organization_name"]', 'Igreja Teste');
  await page.click('label:has(input[name="mode"][value="in_person"])');
  await page.click('label:has(input[name="card_format"][value="custom"])');
  await page.fill('input[name="number_min"]', '1');
  await page.fill('input[name="number_max"]', '75');
  
  // Listen for console messages
  page.on('console', msg => console.log('BROWSER CONSOLE:', msg.type(), msg.text()));
  page.on('pageerror', err => console.log('BROWSER ERROR:', err.message));
  
  // Get the CSRF token from the page (first one)
  const csrfToken = await page.locator('input[name="_token"]').first().getAttribute('value');
  console.log('CSRF Token:', csrfToken);
  
  // Get the form data from the main form (not the navigation form)
  const formData = await page.evaluate(() => {
    const form = document.querySelector('main form') || document.querySelector('form[action*="games"]');
    if (!form) return { error: 'Form not found' };
    const formData = new FormData(form);
    const data = {};
    for (const [key, value] of formData.entries()) {
      data[key] = value;
    }
    return data;
  });
  console.log('Form data:', formData);
  
  // Get the form action URL
  const formAction = await page.evaluate(() => {
    const form = document.querySelector('main form') || document.querySelector('form[action*="games"]');
    return form ? form.action : null;
  });
  console.log('Form action:', formAction);
  
  // Submit via fetch to see response
  const response = await page.evaluate(async ({ csrf, action }) => {
    const form = document.querySelector('main form') || document.querySelector('form[action*="games"]');
    if (!form) return { error: 'Form not found' };
    const formData = new FormData(form);
    
    const resp = await fetch(action, {
      method: 'POST',
      body: formData,
      credentials: 'include',
      headers: {
        'X-CSRF-TOKEN': csrf,
        'Accept': 'application/json',
      }
    });
    
    return {
      status: resp.status,
      url: resp.url,
      text: await resp.text()
    };
  }, { csrf: csrfToken, action: formAction });
  
  console.log('Fetch response:', response);
  
  // Wait a bit
  await page.waitForTimeout(3000);
  console.log('Current URL:', page.url());
  
  // Check for validation errors
  const errors = await page.locator('.text-red-600').allTextContents();
  console.log('Validation errors:', errors);
  
  // Check for success message
  const success = await page.locator('.bg-emerald-100, .bg-green-100').allTextContents();
  console.log('Success messages:', success);
});