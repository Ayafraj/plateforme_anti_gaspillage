const { test, expect } = require("@playwright/test");
const { USERS, login, ecrireResultat, mediane } = require("../helpers");

const ECHANTILLONS = 5;
const BUDGET_CHARGEMENT_MS = Number(process.env.PERF_BUDGET_LOAD_MS || 3000); // médiane du chargement complet
const BUDGET_TTFB_MS = Number(process.env.PERF_BUDGET_TTFB_MS || 1500); // médiane du premier octet
const BUDGET_API_MS = Number(process.env.PERF_BUDGET_API_MS || 2000); // médiane connexion API

test.describe("Performance", () => {
  test("PERF-01 Temps de chargement des pages clés (5 mesures, médiane) @nonfunc", async ({
    page,
  }) => {
    test.setTimeout(180_000);
    await login(page, USERS.vendeur);
    const pages = ["/produits", "/annonces", "/produit/new", "/annonce/new"];
    const resultats = [];

    for (const chemin of pages) {
      await page.goto(chemin); // échauffement, non compté
      const ttfb = [];
      const dcl = [];
      const load = [];
      for (let i = 0; i < ECHANTILLONS; i++) {
        await page.goto(chemin, { waitUntil: "load" });
        await page.waitForLoadState("networkidle");
        const t = await page.evaluate(() => {
          const n = performance.getEntriesByType("navigation")[0];
          return {
            ttfb: n.responseStart - n.startTime,
            dcl: n.domContentLoadedEventEnd - n.startTime,
            load: n.loadEventEnd - n.startTime,
          };
        });
        ttfb.push(t.ttfb);
        dcl.push(t.dcl);
        load.push(t.load);
      }
      resultats.push({
        page: chemin,
        ttfb_median_ms: Math.round(mediane(ttfb)),
        dom_content_loaded_median_ms: Math.round(mediane(dcl)),
        load_median_ms: Math.round(mediane(load)),
        load_max_ms: Math.round(Math.max(...load)),
      });
    }
    ecrireResultat("performance-pages.json", {
      echantillons: ECHANTILLONS,
      budgets: { load_ms: BUDGET_CHARGEMENT_MS, ttfb_ms: BUDGET_TTFB_MS },
      resultats,
    });
    console.table(resultats);

    for (const r of resultats) {
      expect
        .soft(r.load_median_ms, `${r.page} : chargement (médiane)`)
        .toBeLessThan(BUDGET_CHARGEMENT_MS);
      expect
        .soft(r.ttfb_median_ms, `${r.page} : premier octet (médiane)`)
        .toBeLessThan(BUDGET_TTFB_MS);
    }
  });

  test("PERF-02 Temps de réponse de la connexion API JWT (5 mesures) @nonfunc", async ({
    request,
  }) => {
    await request.post("/api/login_check", {
      data: {
        username: USERS.acheteur.email,
        password: USERS.acheteur.password,
      },
    }); // échauffement
    const durees = [];
    for (let i = 0; i < ECHANTILLONS; i++) {
      const debut = Date.now();
      const reponse = await request.post("/api/login_check", {
        data: {
          username: USERS.acheteur.email,
          password: USERS.acheteur.password,
        },
      });
      durees.push(Date.now() - debut);
      expect(reponse.status()).toBe(200);
    }
    const resume = {
      echantillons: durees,
      mediane_ms: mediane(durees),
      max_ms: Math.max(...durees),
      budget_ms: BUDGET_API_MS,
    };
    ecrireResultat("performance-api.json", resume);
    console.log("API login_check :", JSON.stringify(resume));
    expect(resume.mediane_ms).toBeLessThan(BUDGET_API_MS);
  });
});
