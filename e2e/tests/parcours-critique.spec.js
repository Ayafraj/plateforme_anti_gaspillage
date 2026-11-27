const { test, expect } = require("@playwright/test");
const {
  BASE_URL,
  USERS,
  login,
  creerProduit,
  creerAnnonce,
} = require("../helpers");

test.describe("Parcours critique et scénarios d’interface", () => {
  test("E2E-01 Parcours critique : le vendeur crée un produit et une annonce, l’acheteur réserve @smoke @regression", async ({
    page,
    browser,
  }) => {
    const nom = `E2E Yaourts ${Date.now()}`;
    const titre = `Offre ${nom}`;

    await test.step("Le vendeur se connecte", async () => {
      await login(page, USERS.vendeur);
      await expect(page).toHaveURL(/\/produits/);
    });

    await test.step("Création du produit (stock 12)", async () => {
      await creerProduit(page, { nom, quantite: "12" });
      await expect(page).toHaveURL(/\/produits$/);
      await expect(page.getByText(nom).first()).toBeVisible();
    });

    await test.step("Publication d’une annonce liée au produit", async () => {
      await creerAnnonce(page, { titre, produitLabel: `${nom} (stock : 12)` });
      await expect(page).toHaveURL(/\/annonces$/);
      await expect(page.getByText(titre).first()).toBeVisible();
    });

    const contexteAcheteur = await browser.newContext({
      baseURL: BASE_URL,
      locale: "fr-FR",
    });
    const pageAcheteur = await contexteAcheteur.newPage();

    await test.step("L’acheteur se connecte et voit l’annonce", async () => {
      await login(pageAcheteur, USERS.acheteur);
      await pageAcheteur.goto("/annonces");
      await expect(pageAcheteur.getByText(titre).first()).toBeVisible();
    });

    await test.step("L’acheteur réserve 2 unités", async () => {
      // les annonces sont triées de la plus récente à la plus ancienne : la nôtre est la première
      await pageAcheteur
        .locator('a[href*="/reservation/new/"]')
        .first()
        .click();
      await expect(pageAcheteur).toHaveURL(/\/reservation\/new\/\d+/);
      await pageAcheteur
        .locator('input[name="reservation[quantite]"]')
        .fill("2");
      await pageAcheteur.locator('button[name="reservation[submit]"]').click();
      await expect(pageAcheteur).toHaveURL(/\/mes-reservations/);
      await expect(pageAcheteur.getByText(nom).first()).toBeVisible();
    });

    await test.step("Vérification : le stock est passé de 12 à 10", async () => {
      await page.goto("/annonce/new");
      await expect(
        page.locator('select[name="annonce[product]"] option', {
          hasText: `${nom} (stock : 10)`,
        })
      ).toHaveCount(1);
    });

    await contexteAcheteur.close();
  });

  test("E2E-02 Connexion refusée avec un mauvais mot de passe @smoke @regression", async ({
    page,
  }) => {
    await page.goto("/login");
    await page.locator('input[name="_username"]').fill(USERS.acheteur.email);
    await page.locator('input[name="_password"]').fill("mauvais-mot-de-passe");
    await page.locator('input[name="_password"]').press("Enter");
    await expect(page).toHaveURL(/\/login/);
    await expect(page.locator('input[name="_password"]')).toBeVisible();
    await page.goto("/produits");
    await expect(page).toHaveURL(/\/login/); // toujours non connecté
  });

  test("E2E-03 Formulaire produit : les champs obligatoires sont contrôlés côté serveur @regression", async ({
    page,
  }) => {
    await login(page, USERS.vendeur);
    await page.goto("/produit/new");
    // on désactive la validation HTML5 du navigateur pour atteindre la validation du serveur
    await page
      .locator("form")
      .first()
      .evaluate((f) => {
        f.noValidate = true;
      });
    await page.locator('button[name="product[submit]"]').click();
    await expect(page).toHaveURL(/\/produit\/new/);
    await expect(page.getByText("Le nom est obligatoire.")).toBeVisible();
  });

  test("E2E-04 Formulaire produit : une date d’expiration passée est refusée @regression", async ({
    page,
  }) => {
    await login(page, USERS.vendeur);
    const nom = `E2E Perime ${Date.now()}`;
    await creerProduit(page, { nom, jours: -2 });
    await expect(page).toHaveURL(/\/produit\/new/);
    await expect(
      page.getByText(/date d.expiration doit être/i).first()
    ).toBeVisible();
    await page.goto("/produits");
    await expect(page.getByText(nom)).toHaveCount(0);
  });

  test("E2E-05 Un acheteur ne peut pas ouvrir le formulaire d’ajout de produit (403) @regression", async ({
    page,
  }) => {
    await login(page, USERS.acheteur);
    const reponse = await page.goto("/produit/new");
    expect(reponse.status()).toBe(403);
  });

  test("E2E-06 Déconnexion : la session est bien fermée @regression", async ({
    page,
  }) => {
    await login(page, USERS.acheteur);
    await page.goto("/produits");
    await expect(page).toHaveURL(/\/produits/);
    await page.goto("/logout");
    await page.goto("/produits");
    await expect(page).toHaveURL(/\/login/);
  });
});
