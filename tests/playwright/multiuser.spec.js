import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const PASSWORD = 'password123';
const OWNER = 'owner@test.com';
const GUEST = 'guest@test.com';
const STRANGER = 'unauthorized@test.com';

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

async function createGame(page, name) {
  await page.goto(`${BASE_URL}/games/create`);
  await page.fill('input[name="name"]', name);
  await page.click('label:has(input[name="mode"][value="in_person"])');
  await page.click('label:has(input[name="card_format"][value="75"])');
  await page.locator('main form').first().locator('button[type="submit"]').click();
  await page.waitForLoadState('networkidle');
  await expect(page).toHaveURL(/\/games\/\d+$/);
  return page.url().match(/\/games\/(\d+)/)[1];
}

async function shareGame(page, gameId, email, role = 'viewer') {
  await page.goto(`${BASE_URL}/games/${gameId}/shares`);
  const option = page.locator('select[name="user_id"] option', { hasText: email }).first();
  await expect(option).toBeAttached({ timeout: 10000 });
  const value = await option.getAttribute('value');
  await page.selectOption('select[name="user_id"]', value);
  await page.selectOption('select[name="role"]', role);
  await page.locator('button:has-text("Enviar Convite")').click();
  await page.waitForLoadState('networkidle');
}

test.describe('Sistema Multiusuário', () => {
  test('proprietário cria um jogo e é identificado como owner', async ({ page }) => {
    await login(page, OWNER);
    const id = await createGame(page, 'Jogo do Proprietário');
    await expect(page).toHaveURL(new RegExp(`/games/${id}$`));
    await expect(page.locator('text=Jogo do Proprietário').first()).toBeVisible();
  });

  test('convidado e estranho não visualizam jogo alheio (403)', async ({ page }) => {
    await login(page, OWNER);
    const id = await createGame(page, 'Jogo Privado');
    await login(page, GUEST);
    expect((await page.goto(`${BASE_URL}/games/${id}`)).status()).toBe(403);
    await login(page, STRANGER);
    expect((await page.goto(`${BASE_URL}/games/${id}`)).status()).toBe(403);
  });

  test('compartilhamento pendente não concede acesso; após aceite concede', async ({ page }) => {
    await login(page, OWNER);
    const id = await createGame(page, 'Jogo para Compartilhar');
    await shareGame(page, id, GUEST, 'viewer');

    await login(page, GUEST);
    expect((await page.goto(`${BASE_URL}/games/${id}`)).status()).toBe(403);

    await page.goto(`${BASE_URL}/`);
    await page.click('button:has-text("Aceitar Convite")');
    await page.waitForURL(new RegExp(`/games/${id}$`), { timeout: 15000 });

    expect((await page.goto(`${BASE_URL}/games/${id}`)).status()).toBe(200);
    await expect(page.locator('text=Jogo para Compartilhar').first()).toBeVisible();
  });

  test('convidado não consegue editar o jogo do proprietário', async ({ page }) => {
    await login(page, OWNER);
    const id = await createGame(page, 'Jogo Protegido');
    await shareGame(page, id, GUEST, 'viewer');

    await login(page, GUEST);
    await page.goto(`${BASE_URL}/`);
    await page.click('button:has-text("Aceitar Convite")');
    await page.waitForLoadState('networkidle');

    expect((await page.goto(`${BASE_URL}/games/${id}/edit`)).status()).toBe(403);
  });

  test('manipulação de ID na URL e API direta retornam 403', async ({ page }) => {
    await login(page, OWNER);
    const id = await createGame(page, 'Jogo Secreto');
    await login(page, GUEST);
    for (const path of [`/games/${id}`, `/games/${id}/cards`, `/games/${id}/report`]) {
      expect((await page.goto(`${BASE_URL}${path}`)).status()).toBe(403);
    }
  });

  test('proprietário revoga acesso e convidado perde autorização imediatamente', async ({ page }) => {
    await login(page, OWNER);
    const id = await createGame(page, 'Jogo Revogavel');
    await shareGame(page, id, GUEST, 'viewer');

    await login(page, GUEST);
    await page.goto(`${BASE_URL}/`);
    await page.click('button:has-text("Aceitar Convite")');
    await page.waitForLoadState('networkidle');
    expect((await page.goto(`${BASE_URL}/games/${id}`)).status()).toBe(200);

    await login(page, OWNER);
    await page.goto(`${BASE_URL}/games/${id}/shares`);
    await page.click('button:has-text("Revogar")');
    await page.locator('.swal2-confirm').click();
    await page.waitForLoadState('networkidle');

    await login(page, GUEST);
    expect((await page.goto(`${BASE_URL}/games/${id}`)).status()).toBe(403);
  });

  test('jogos permanecem isolados na listagem', async ({ page }) => {
    await login(page, OWNER);
    await createGame(page, 'Jogo Isolado Owner');
    await login(page, GUEST);
    await page.goto(`${BASE_URL}/`);
    await expect(page.locator('text=Jogo Isolado Owner')).toHaveCount(0);
  });

  test('jogo compartilhado aceito aparece na listagem do convidado', async ({ page }) => {
    await login(page, OWNER);
    const id = await createGame(page, 'Jogo Visivel Convidado');
    await shareGame(page, id, GUEST, 'viewer');

    await login(page, GUEST);
    await page.goto(`${BASE_URL}/`);
    await page.click('button:has-text("Aceitar Convite")');
    await page.waitForLoadState('networkidle');

    await page.goto(`${BASE_URL}/`);
    await expect(page.locator('text=Jogo Visivel Convidado').first()).toBeVisible();
    await expect(page.locator('text=Compartilhado').first()).toBeVisible();
  });
});
