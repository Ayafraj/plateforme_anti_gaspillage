const { test, expect } = require('@playwright/test');
const { USERS, login, creerProduit, ecrireResultat } = require('../helpers');

test.describe('Sécurité', () => {
  test('SEC-01 Connexion sans jeton CSRF refusée @regression', async ({ request }) => {
    const reponse = await request.post('/login', {
      form: { _username: USERS.acheteur.email, _password: USERS.acheteur.password },
      maxRedirects: 0,
    });
    expect(reponse.status()).toBe(302);
    expect(reponse.headers()['location'] || '').toContain('/login');
    const suite = await request.get('/produits', { maxRedirects: 0 });
    expect(suite.status()).toBe(302); // pas de session ouverte
    expect(suite.headers()['location'] || '').toContain('/login');
  });

  test('SEC-02 Le cookie de session est HttpOnly et SameSite @regression', async ({ page, context }) => {
    await login(page, USERS.acheteur);
    const cookies = await context.cookies();
    const session = cookies.find((c) => /sess/i.test(c.name));
    expect(session, 'cookie de session introuvable').toBeTruthy();
    expect(session.httpOnly).toBe(true);
    expect(['Lax', 'Strict']).toContain(session.sameSite);
  });

  test('SEC-03 XSS stocké : un nom de produit piégé est affiché sans être exécuté @regression', async ({ page }) => {
    await login(page, USERS.vendeur);
    const charge = '<img src=x onerror="window.__xss=1">E2E-XSS';
    await creerProduit(page, { nom: charge });
    await page.goto('/produits');
    expect(await page.evaluate(() => window.__xss)).toBeUndefined();
    expect(await page.locator('body').innerText()).toContain('<img src=x onerror');
  });

  test('SEC-04 XSS réfléchi : le paramètre de recherche est échappé @regression', async ({ page }) => {
    await login(page, USERS.vendeur);
    const charge = '<script>window.__xss2=1</script>';
    const reponse = await page.goto('/produits?search=' + encodeURIComponent(charge));
    expect(await reponse.text()).not.toContain(charge);
    expect(await page.evaluate(() => window.__xss2)).toBeUndefined();
  });

  test('SEC-05 Injection SQL dans les filtres : pas d’erreur serveur, pas de fuite SQL @regression', async ({ page }) => {
    await login(page, USERS.vendeur);
    const urls = [
      '/produits?search=' + encodeURIComponent("' OR '1'='1"),
      '/produits?categorie=' + encodeURIComponent('1 OR 1=1'),
      '/produits?minPrix=abc&maxPrix=' + encodeURIComponent("1; DROP TABLE product;--"),
    ];
    for (const url of urls) {
      const reponse = await page.goto(url);
      expect(reponse.status(), url).toBeLessThan(500);
      expect(await reponse.text(), url).not.toContain('SQLSTATE');
    }
    // la table product existe toujours
    const apres = await page.goto('/produits');
    expect(apres.status()).toBe(200);
  });

  test('SEC-06 Téléversement : un fichier non image est refusé @regression', async ({ page }) => {
    await login(page, USERS.vendeur);
    const nom = `E2E Upload ${Date.now()}`;
    await page.goto('/produit/new');
    await page.locator('input[name="product[nom]"]').fill(nom);
    await page.locator('textarea[name="product[description]"]').fill('Test televersement');
    await page.locator('input[name="product[prixNormal]"]').fill('5');
    await page.locator('input[name="product[prixReduit]"]').fill('2');
    await page.locator('input[name="product[quantite]"]').fill('3');
    await page.locator('input[name="product[dateExpiration]"]').fill(new Date(Date.now() + 3 * 86400000).toISOString().slice(0, 10));
    await page.locator('select[name="product[categorie]"]').selectOption({ index: 1 });
    await page.locator('input[name="product[imageFile]"]').setInputFiles({
      name: 'shell.php', mimeType: 'application/x-php', buffer: Buffer.from('<?php echo 1; ?>'),
    });
    await page.locator('button[name="product[submit]"]').click();
    await expect(page).toHaveURL(/\/produit\/new/);
    await expect(page.getByText(/image JPG, PNG ou WEBP/i)).toBeVisible();
    await page.goto('/produits');
    await expect(page.getByText(nom)).toHaveCount(0);
  });

  // Constat (non bloquant) : relevé des en-têtes de sécurité HTTP, à analyser dans le rapport
  test('SEC-07 Relevé des en-têtes de sécurité HTTP (constat) @info', async ({ request }) => {
    const reponse = await request.get('/login');
    const h = reponse.headers();
    const attendus = ['x-content-type-options', 'x-frame-options', 'content-security-policy', 'referrer-policy', 'strict-transport-security', 'permissions-policy'];
    const releve = {};
    for (const nom of attendus) releve[nom] = h[nom] || null;
    releve['server'] = h['server'] || null;
    releve['x-powered-by'] = h['x-powered-by'] || null;
    ecrireResultat('securite-entetes.json', releve);
    console.log('En-têtes de sécurité :', JSON.stringify(releve, null, 2));
    expect(reponse.status()).toBe(200);
  });
});
