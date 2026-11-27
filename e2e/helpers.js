const fs = require('fs');
const path = require('path');
const { expect } = require('@playwright/test');

const BASE_URL = process.env.E2E_BASE_URL || 'http://127.0.0.1:8002';

// Comptes des fixtures (modifiables par variables d'environnement)
const USERS = {
  acheteur: { email: process.env.E2E_ACHETEUR_EMAIL || 'ahmed@acheteur.tn', password: process.env.E2E_ACHETEUR_PASSWORD || 'acheteur123' },
  vendeur: { email: process.env.E2E_VENDEUR_EMAIL || 'carrefour@vendeur.tn', password: process.env.E2E_VENDEUR_PASSWORD || 'vendeur123' },
  admin: { email: process.env.E2E_ADMIN_EMAIL || 'admin@anti-gaspillage.tn', password: process.env.E2E_ADMIN_PASSWORD || 'admin123' },
};

async function login(page, user) {
  await page.goto('/login');
  await page.locator('input[name="_username"]').fill(user.email);
  await page.locator('input[name="_password"]').fill(user.password);
  await page.locator('input[name="_password"]').press('Enter');
  await page.waitForURL((url) => !url.pathname.endsWith('/login'));
}

function dateDans(jours) {
  return new Date(Date.now() + jours * 86400000).toISOString().slice(0, 10);
}

async function creerProduit(page, { nom, description = 'Produit cree par un test automatise', prixNormal = '5', prixReduit = '2', quantite = '12', jours = 3 }) {
  await page.goto('/produit/new');
  await page.locator('input[name="product[nom]"]').fill(nom);
  await page.locator('textarea[name="product[description]"]').fill(description);
  await page.locator('input[name="product[prixNormal]"]').fill(prixNormal);
  await page.locator('input[name="product[prixReduit]"]').fill(prixReduit);
  await page.locator('input[name="product[quantite]"]').fill(quantite);
  await page.locator('input[name="product[dateExpiration]"]').fill(dateDans(jours));
  await page.locator('select[name="product[categorie]"]').selectOption({ index: 1 });
  await page.locator('button[name="product[submit]"]').click();
}

async function creerAnnonce(page, { titre, produitLabel }) {
  await page.goto('/annonce/new');
  await page.locator('input[name="annonce[titre]"]').fill(titre);
  await page.locator('textarea[name="annonce[description]"]').fill('Annonce creee par un test automatise');
  await page.locator('select[name="annonce[product]"]').selectOption({ label: produitLabel });
  await page.locator('button[name="annonce[submit]"]').click();
}

function ecrireResultat(fichier, data) {
  const dossier = path.join(__dirname, 'results');
  fs.mkdirSync(dossier, { recursive: true });
  fs.writeFileSync(path.join(dossier, fichier), JSON.stringify(data, null, 2), 'utf-8');
}

function mediane(valeurs) {
  const t = [...valeurs].sort((a, b) => a - b);
  const m = Math.floor(t.length / 2);
  return t.length % 2 ? t[m] : (t[m - 1] + t[m]) / 2;
}

module.exports = { BASE_URL, USERS, login, creerProduit, creerAnnonce, ecrireResultat, mediane, expect };
