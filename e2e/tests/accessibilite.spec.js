const { test, expect } = require("@playwright/test");
const axeModule = require("@axe-core/playwright");
const AxeBuilder = axeModule.AxeBuilder || axeModule.default;

const { USERS, login, ecrireResultat } = require("../helpers");

// Navigation plus rapide et adaptée aux tests d'accessibilité
async function ouvrirPage(page, url) {
  const response = await page.goto(url, {
    waitUntil: "domcontentloaded",
    timeout: 30000,
  });

  expect(response, `La page ${url} n'a retourné aucune réponse`).not.toBeNull();
  expect(response.status(), `Erreur HTTP sur ${url}`).toBeLessThan(400);
}

async function analyser(page, nom) {
  const analyse = await new AxeBuilder({ page })
    .withTags(["wcag2a", "wcag2aa", "wcag21a", "wcag21aa"])
    .analyze();

  const violations = analyse.violations.map((v) => ({
    id: v.id,
    impact: v.impact,
    aide: v.help,
    occurrences: v.nodes.length,
  }));

  const parImpact = {
    critical: 0,
    serious: 0,
    moderate: 0,
    minor: 0,
  };

  for (const v of violations) {
    if (parImpact[v.impact] !== undefined) {
      parImpact[v.impact] += 1;
    }
  }

  ecrireResultat(`accessibilite-${nom}.json`, {
    page: nom,
    url: page.url(),
    regles_ok: analyse.passes.length,
    violations_par_impact: parImpact,
    violations,
  });

  console.log(`Accessibilité ${nom} :`, JSON.stringify(parImpact));

  const critiques = violations.filter((v) => v.impact === "critical");

  expect(
    critiques,
    `Violations critiques sur ${nom} : ${critiques.map((v) => v.id).join(", ")}`
  ).toEqual([]);
}

test.describe("Accessibilité (axe-core, WCAG 2.0/2.1 A et AA)", () => {
  test("A11Y-01 Page de connexion @nonfunc", async ({ page }) => {
    await ouvrirPage(page, "/login");
    await analyser(page, "login");
  });

  test("A11Y-02 Liste des produits @nonfunc", async ({ page }) => {
    await login(page, USERS.vendeur);
    await ouvrirPage(page, "/produits");
    await analyser(page, "produits");
  });

  test("A11Y-03 Liste des annonces @nonfunc", async ({ page }) => {
    await login(page, USERS.vendeur);
    await ouvrirPage(page, "/annonces");
    await analyser(page, "annonces");
  });

  test("A11Y-04 Formulaire d’ajout de produit @nonfunc", async ({ page }) => {
    await login(page, USERS.vendeur);
    await ouvrirPage(page, "/produit/new");
    await analyser(page, "produit-new");
  });
});
