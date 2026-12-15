import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const PASSWORD = 'password123';
const ADMIN = 'admin@test.com';

async function login(page, email) {
  await page.context().clearCookies();
  await page.goto(`${BASE_URL}/login`);
  await page.fill('input[name="email"]', email);
  await page.fill('input[name="password"]', PASSWORD);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }).catch(() => null),
    page.click('button[type="submit"]'),
  ]);
  await page.waitForLoadState('networkidle');
}

test.describe('Painel Administrativo', () => {
  test('administrador acessa o dashboard', async ({ page }) => {
    await login(page, ADMIN);
    await page.goto(`${BASE_URL}/admin`);
    await expect(page.locator('text=Painel Administrativo')).toBeVisible();
    await expect(page.locator('text=Total de Usuários')).toBeVisible();
  });

  test('organizador não acessa painel administrativo', async ({ page }) => {
    await login(page, 'owner@test.com');
    const response = await page.goto(`${BASE_URL}/admin`);
    expect(response.status()).toBe(403);
  });

  test('participante não acessa painel administrativo', async ({ page }) => {
    await login(page, 'guest@test.com');
    const response = await page.goto(`${BASE_URL}/admin`);
    expect(response.status()).toBe(403);
  });

  test('administrador bloqueia usuário', async ({ page }) => {
    await login(page, ADMIN);
    await page.goto(`${BASE_URL}/admin/users`);
    await page.waitForLoadState('networkidle');
    
    const guestRow = page.locator('tr:has-text("guest@test.com")').first();
    await expect(guestRow).toBeVisible();

    const unblockButton = guestRow.locator('button:has-text("Desbloquear")');
    if (await unblockButton.count()) {
      await unblockButton.click();
      await page.waitForLoadState('networkidle');
    }

    await page.goto(`${BASE_URL}/admin/users`);
    await page.waitForLoadState('networkidle');
    const activeGuestRow = page.locator('tr:has-text("guest@test.com")').first();
    await expect(activeGuestRow).toBeVisible();
    
    await activeGuestRow.locator('button:has-text("Bloquear")').click();
    await page.locator('.swal2-confirm').click();
    await page.waitForLoadState('networkidle');
    
    await page.goto(`${BASE_URL}/admin/users`);
    await page.waitForLoadState('networkidle');
    
    const blockedBadge = page.locator('tr:has-text("guest@test.com") .rounded-full:has-text("Bloqueado")');
    await expect(blockedBadge).toBeVisible();
  });

  test('usuário bloqueado não consegue entrar', async ({ page }) => {
    await page.goto(`${BASE_URL}/logout`);
    await page.waitForLoadState('networkidle');
    
    await login(page, 'guest@test.com');
    await expect(page.locator('text=Sua conta está bloqueada')).toBeVisible();
  });

  test('administrador desbloqueia usuário', async ({ page }) => {
    await login(page, ADMIN);
    await page.goto(`${BASE_URL}/admin/users`);
    await page.waitForLoadState('networkidle');
    
    const guestRow = page.locator('tr:has-text("guest@test.com")').first();
    await guestRow.locator('button:has-text("Desbloquear")').click();
    await page.waitForLoadState('networkidle');
    await page.goto(`${BASE_URL}/admin/users`);
    await page.waitForLoadState('networkidle');
    await expect(page.locator('tr:has-text("guest@test.com") .rounded-full:has-text("Ativo")')).toBeVisible();
  });

  test('administrador exclui usuário (soft delete)', async ({ page }) => {
    await login(page, ADMIN);
    await page.goto(`${BASE_URL}/admin/users`);
    await page.waitForLoadState('networkidle');
    
    const restoreButton = page.locator('tr:has-text("unauthorized@test.com") button:has-text("Restaurar")').first();
    if (await restoreButton.count()) {
      await restoreButton.click();
      await page.locator('.swal2-confirm').click();
      await page.waitForLoadState('networkidle');
      await page.goto(`${BASE_URL}/admin/users`);
    }

    const unauthorizedRow = page.locator('tr:has-text("unauthorized@test.com")').first();
    await expect(unauthorizedRow).toBeVisible();

    await unauthorizedRow.locator('button:has-text("Excluir")').click();
    await page.locator('.swal2-confirm').click();
    await page.waitForLoadState('networkidle');

    await page.goto(`${BASE_URL}/admin/users`);
    await page.waitForLoadState('networkidle');
    const deletedRow = page.locator('tr:has-text("unauthorized@test.com") .rounded-full:has-text("Excluído")');
    await expect(deletedRow).toBeVisible();
  });

  test('usuário excluído não consegue entrar', async ({ page }) => {
    await page.goto(`${BASE_URL}/logout`);
    await page.waitForLoadState('networkidle');
    
    await page.goto(`${BASE_URL}/login`);
    await page.fill('input[name="email"]', 'unauthorized@test.com');
    await page.fill('input[name="password"]', 'password123');
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }).catch(() => null),
      page.click('button[type="submit"]'),
    ]);
    
    await expect(page.locator('text=Sua conta foi excluída')).toBeVisible();
  });

  test('administrador restaura usuário', async ({ page }) => {
    await login(page, ADMIN);
    await page.goto(`${BASE_URL}/admin/users`);
    await page.waitForLoadState('networkidle');

    const activeRow = page.locator('tr:has-text("unauthorized@test.com")').first();
    if (await activeRow.count()) {
      const deleteButton = activeRow.locator('button:has-text("Excluir")');
      if (await deleteButton.count()) {
        await deleteButton.click();
        await page.locator('.swal2-confirm').click();
        await page.waitForLoadState('networkidle');
      }
    }

    await page.goto(`${BASE_URL}/admin/trash?type=users`);
    await page.waitForLoadState('networkidle');
    
    const deletedRow = page.locator('tr:has-text("unauthorized@test.com")').first();
    await expect(deletedRow).toBeVisible();
    
    await deletedRow.locator('button:has-text("Restaurar")').click();
    await page.locator('.swal2-confirm').click();
    await page.waitForLoadState('networkidle');
    await page.goto(`${BASE_URL}/admin/users`);
    await page.waitForLoadState('networkidle');
    await expect(page.locator('tr:has-text("unauthorized@test.com") .rounded-full:has-text("Ativo")')).toBeVisible();
  });

  test('administrador consulta jogos de diferentes organizadores', async ({ page }) => {
    await login(page, ADMIN);

    // Garante que exista um jogo de outro organizador para validar a listagem global
    await page.goto(`${BASE_URL}/games/create`);
    await page.fill('input[name="name"]', 'Jogo do Proprietário');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await page.locator('main form').first().locator('button[type="submit"]').click();
    await page.waitForLoadState('networkidle');

    await page.goto(`${BASE_URL}/admin/games`);
    await page.waitForLoadState('networkidle');

    await expect(page.locator('text=Jogo do Proprietário').first()).toBeVisible();
  });

  test('administrador exclui e restaura jogo', async ({ page }) => {
    await login(page, ADMIN);
    await page.goto(`${BASE_URL}/games/create`);
    await page.fill('input[name="name"]', 'Jogo Admin Teste');
    await page.click('label:has(input[name="mode"][value="in_person"])');
    await page.click('label:has(input[name="card_format"][value="75"])');
    await page.locator('main form').first().locator('button[type="submit"]').click();
    await page.waitForLoadState('networkidle');

    await page.goto(`${BASE_URL}/admin/games`);
    await page.waitForLoadState('networkidle');
    
    const gameRow = page.locator('tr:has-text("Jogo Admin Teste")').first();
    await expect(gameRow).toBeVisible();
    
    await gameRow.locator('button:has-text("Excluir")').click();
    await page.locator('.swal2-confirm').click();
    await page.waitForLoadState('networkidle');
    
    await page.goto(`${BASE_URL}/admin/trash?type=games`);
    await page.waitForLoadState('networkidle');
    
    const deletedGameRow = page.locator('tr:has-text("Jogo Admin Teste")').first();
    await expect(deletedGameRow).toBeVisible();
    
    await deletedGameRow.locator('button:has-text("Restaurar")').click();
    await page.locator('.swal2-confirm').click();
    await page.waitForLoadState('networkidle');
    await page.goto(`${BASE_URL}/admin/games`);
    await page.waitForLoadState('networkidle');
    await expect(page.locator('tr:has-text("Jogo Admin Teste")').first()).toBeVisible();
  });

  test('administrador consulta a lixeira', async ({ page }) => {
    await login(page, ADMIN);
    await page.goto(`${BASE_URL}/admin/trash?type=users`);
    await page.waitForLoadState('networkidle');
    
    await expect(page.locator('text=Lixeira')).toBeVisible();
    await expect(page.locator('a:has-text("Usuários")')).toBeVisible();
    await expect(page.locator('a:has-text("Jogos")')).toBeVisible();
  });
});
