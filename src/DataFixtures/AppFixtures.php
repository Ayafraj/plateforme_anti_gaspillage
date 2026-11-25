<?php

namespace App\DataFixtures;

use App\Entity\Annonce;
use App\Entity\Categorie;
use App\Entity\Notification;
use App\Entity\Product;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher) {}

    public function load(ObjectManager $manager): void
    {
        // ────────────────────────────────────────────
        // 1. UTILISATEURS
        // ────────────────────────────────────────────

        $admin = new User();
        $admin->setNom('Admin Plateforme');
        $admin->setEmail('admin@anti-gaspillage.tn');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        $vendeur1 = new User();
        $vendeur1->setNom('Carrefour Tunis');
        $vendeur1->setEmail('carrefour@vendeur.tn');
        $vendeur1->setRoles(['ROLE_VENDEUR']);
        $vendeur1->setPassword($this->hasher->hashPassword($vendeur1, 'vendeur123'));
        $manager->persist($vendeur1);

        $vendeur2 = new User();
        $vendeur2->setNom('Monoprix Lac');
        $vendeur2->setEmail('monoprix@vendeur.tn');
        $vendeur2->setRoles(['ROLE_VENDEUR']);
        $vendeur2->setPassword($this->hasher->hashPassword($vendeur2, 'vendeur123'));
        $manager->persist($vendeur2);

        $vendeur3 = new User();
        $vendeur3->setNom('Magasin Aziza');
        $vendeur3->setEmail('aziza@vendeur.tn');
        $vendeur3->setRoles(['ROLE_VENDEUR']);
        $vendeur3->setPassword($this->hasher->hashPassword($vendeur3, 'vendeur123'));
        $manager->persist($vendeur3);

        // ✅ Nouveau vendeur vêtements
        $vendeurVetements = new User();
        $vendeurVetements->setNom('Magasin Mode & Style');
        $vendeurVetements->setEmail('mode@vendeur.tn');
        $vendeurVetements->setRoles(['ROLE_VENDEUR']);
        $vendeurVetements->setPassword($this->hasher->hashPassword($vendeurVetements, 'vendeur123'));
        $manager->persist($vendeurVetements);

        $acheteur1 = new User();
        $acheteur1->setNom('Ahmed Ben Ali');
        $acheteur1->setEmail('ahmed@acheteur.tn');
        $acheteur1->setRoles(['ROLE_ACHETEUR']);
        $acheteur1->setPassword($this->hasher->hashPassword($acheteur1, 'acheteur123'));
        $manager->persist($acheteur1);

        $acheteur2 = new User();
        $acheteur2->setNom('Sarra Mansouri');
        $acheteur2->setEmail('sarra@acheteur.tn');
        $acheteur2->setRoles(['ROLE_ACHETEUR']);
        $acheteur2->setPassword($this->hasher->hashPassword($acheteur2, 'acheteur123'));
        $manager->persist($acheteur2);

        $acheteur3 = new User();
        $acheteur3->setNom('Mohamed Trabelsi');
        $acheteur3->setEmail('mohamed@acheteur.tn');
        $acheteur3->setRoles(['ROLE_ACHETEUR']);
        $acheteur3->setPassword($this->hasher->hashPassword($acheteur3, 'acheteur123'));
        $manager->persist($acheteur3);

        // ────────────────────────────────────────────
        // 2. CATÉGORIES
        // ────────────────────────────────────────────

        $catProduitsFrais = new Categorie();
        $catProduitsFrais->setLibelle('Produits Frais');
        $catProduitsFrais->setType('alimentaire');
        $catProduitsFrais->setDescription('Viandes, poissons et produits frais à consommer rapidement.');
        $manager->persist($catProduitsFrais);

        $catLaitages = new Categorie();
        $catLaitages->setLibelle('Laitages & Œufs');
        $catLaitages->setType('alimentaire');
        $catLaitages->setDescription('Yaourts, fromages, beurre, œufs et produits laitiers.');
        $manager->persist($catLaitages);

        $catBoulangerie = new Categorie();
        $catBoulangerie->setLibelle('Boulangerie & Pâtisserie');
        $catBoulangerie->setType('alimentaire');
        $catBoulangerie->setDescription('Pains, viennoiseries et pâtisseries du jour.');
        $manager->persist($catBoulangerie);

        $catEpicerie = new Categorie();
        $catEpicerie->setLibelle('Épicerie');
        $catEpicerie->setType('sec');
        $catEpicerie->setDescription('Pâtes, riz, conserves et produits d\'épicerie sèche.');
        $manager->persist($catEpicerie);

        $catBoissons = new Categorie();
        $catBoissons->setLibelle('Boissons');
        $catBoissons->setType('boisson');
        $catBoissons->setDescription('Jus de fruits, sodas, eaux et boissons diverses.');
        $manager->persist($catBoissons);

        $catSurgelés = new Categorie();
        $catSurgelés->setLibelle('Surgelés');
        $catSurgelés->setType('surgelé');
        $catSurgelés->setDescription('Plats cuisinés, pizzas et légumes surgelés.');
        $manager->persist($catSurgelés);

        // ✅ Nouvelle catégorie vêtements
        $catVetements = new Categorie();
        $catVetements->setLibelle('Vêtements & Mode');
        $catVetements->setType('non-alimentaire');
        $catVetements->setDescription('Articles de mode : t-shirts, jeans, robes, chaussures.');
        $manager->persist($catVetements);

        // ────────────────────────────────────────────
        // 3. PRODUITS Alimentaires + Vêtements
        // ────────────────────────────────────────────

        $p1 = new Product();
        $p1->setNom('Yaourts Nature x6');
        $p1->setDescription('Pack de 6 yaourts nature, texture crémeuse, sans arômes artificiels.');
        $p1->setPrixNormal(3.500);
        $p1->setPrixReduit(1.800);
        $p1->setQuantite(20);
        $p1->setDateExpiration(new \DateTime('+3 days'));
        $p1->setCategorie($catLaitages);
        $p1->setVendeur($vendeur1);
        $p1->setImage('delice.jpg');
        $manager->persist($p1);

        $p2 = new Product();
        $p2->setNom('Pain de Mie Complet');
        $p2->setDescription('Pain de mie complet tranché, idéal pour les sandwichs ou le petit-déjeuner.');
        $p2->setPrixNormal(2.200);
        $p2->setPrixReduit(0.900);
        $p2->setQuantite(15);
        $p2->setDateExpiration(new \DateTime('+2 days'));
        $p2->setCategorie($catBoulangerie);
        $p2->setVendeur($vendeur1);
        $p2->setImage('painmie.jpg');
        $manager->persist($p2);

        $p3 = new Product();
        $p3->setNom('Poulet Fermier Entier 1.5kg');
        $p3->setDescription('Poulet fermier Label Rouge, élevé en plein air, prêt à cuire.');
        $p3->setPrixNormal(12.000);
        $p3->setPrixReduit(7.500);
        $p3->setQuantite(8);
        $p3->setDateExpiration(new \DateTime('+1 day'));
        $p3->setCategorie($catProduitsFrais);
        $p3->setVendeur($vendeur1);
        $p3->setImage('poulet.jpg');
        $manager->persist($p3);

        $p4 = new Product();
        $p4->setNom('Fromage Fondu x8 Portions');
        $p4->setDescription('Portions de fromage fondu crémeux, parfait pour les enfants.');
        $p4->setPrixNormal(4.800);
        $p4->setPrixReduit(2.500);
        $p4->setQuantite(30);
        $p4->setDateExpiration(new \DateTime('+5 days'));
        $p4->setCategorie($catLaitages);
        $p4->setVendeur($vendeur2);
        $p4->setImage('fontfondu.jpg');
        $manager->persist($p4);

        $p5 = new Product();
        $p5->setNom('Jus d\'Orange 1L');
        $p5->setDescription('Jus d\'orange 100% pur jus, sans sucre ajouté, riche en vitamine C.');
        $p5->setPrixNormal(3.200);
        $p5->setPrixReduit(1.500);
        $p5->setQuantite(25);
        $p5->setDateExpiration(new \DateTime('+4 days'));
        $p5->setCategorie($catBoissons);
        $p5->setVendeur($vendeur2);
        $p5->setImage('jusorange.jpg');
        $manager->persist($p5);

        $p6 = new Product();
        $p6->setNom('Pizza Margherita Surgelée');
        $p6->setDescription('Pizza margherita surgelée, base tomate, mozzarella, basilic.');
        $p6->setPrixNormal(6.500);
        $p6->setPrixReduit(3.200);
        $p6->setQuantite(12);
        $p6->setDateExpiration(new \DateTime('+7 days'));
        $p6->setCategorie($catSurgelés);
        $p6->setVendeur($vendeur2);
        $p6->setImage('pizza.jpg');
        $manager->persist($p6);

        $p7 = new Product();
        $p7->setNom('Pâtes Spaghetti 500g');
        $p7->setDescription('Spaghetti de blé dur, cuisson 8 minutes, qualité supérieure.');
        $p7->setPrixNormal(1.800);
        $p7->setPrixReduit(0.900);
        $p7->setQuantite(50);
        $p7->setDateExpiration(new \DateTime('+10 days'));
        $p7->setCategorie($catEpicerie);
        $p7->setVendeur($vendeur1);
        $p7->setImage('spagetti.jpg');
        $manager->persist($p7);

        $p8 = new Product();
        $p8->setNom('Beurre Doux 250g');
        $p8->setDescription('Beurre doux de qualité supérieure, idéal pour la pâtisserie.');
        $p8->setPrixNormal(4.200);
        $p8->setPrixReduit(2.200);
        $p8->setQuantite(18);
        $p8->setDateExpiration(new \DateTime('+6 days'));
        $p8->setCategorie($catLaitages);
        $p8->setVendeur($vendeur1);
        $p8->setImage('beurre.jpg');
        $manager->persist($p8);

        $p9 = new Product();
        $p9->setNom('Lait Entier 1L');
        $p9->setDescription('Lait entier frais pasteurisé, riche en calcium et vitamines.');
        $p9->setPrixNormal(1.500);
        $p9->setPrixReduit(0.800);
        $p9->setQuantite(40);
        $p9->setDateExpiration(new \DateTime('+2 days'));
        $p9->setCategorie($catLaitages);
        $p9->setVendeur($vendeur3);
        $p9->setImage('lait.jpg');
        $manager->persist($p9);

        $p10 = new Product();
        $p10->setNom('Couscous Fin 1kg');
        $p10->setDescription('Couscous fin de qualité supérieure, préparation rapide en 5 minutes.');
        $p10->setPrixNormal(2.800);
        $p10->setPrixReduit(1.400);
        $p10->setQuantite(35);
        $p10->setDateExpiration(new \DateTime('+14 days'));
        $p10->setCategorie($catEpicerie);
        $p10->setVendeur($vendeur3);
        $p10->setImage('couscous.jpg');
        $manager->persist($p10);

        $p11 = new Product();
        $p11->setNom('Eau Minérale 1.5L x6');
        $p11->setDescription('Pack de 6 bouteilles d\'eau minérale naturelle, source tunisienne.');
        $p11->setPrixNormal(3.000);
        $p11->setPrixReduit(1.800);
        $p11->setQuantite(60);
        $p11->setDateExpiration(new \DateTime('+30 days'));
        $p11->setCategorie($catBoissons);
        $p11->setVendeur($vendeur3);
        $p11->setImage('eau.jpg');
        $manager->persist($p11);

        $p12 = new Product();
        $p12->setNom('T-shirt Coton Homme');
        $p12->setDescription('T-shirt en coton bio, coupe classique, disponible en plusieurs tailles.');
        $p12->setPrixNormal(25.000);
        $p12->setPrixReduit(15.000);
        $p12->setQuantite(40);
        $p12->setDateExpiration(new \DateTime('+60 days'));
        $p12->setCategorie($catVetements);
        $p12->setVendeur($vendeurVetements);
        $p12->setImage('t-shirt.jpg');
        $manager->persist($p12);

        $p13 = new Product();
        $p13->setNom('Jean Slim Femme');
        $p13->setDescription('Jean slim en denim stretch, confortable et tendance.');
        $p13->setPrixNormal(120.000);
        $p13->setPrixReduit(75.000);
        $p13->setQuantite(25);
        $p13->setDateExpiration(new \DateTime('+90 days'));
        $p13->setCategorie($catVetements);
        $p13->setVendeur($vendeurVetements);
        $p13->setImage('jean.jpg');
        $manager->persist($p13);

        $p14 = new Product();
        $p14->setNom('Robe d’été Fleurie');
        $p14->setDescription('Robe légère en coton imprimé fleuri, idéale pour la saison estivale.');
        $p14->setPrixNormal(85.000);
        $p14->setPrixReduit(50.000);
        $p14->setQuantite(30);
        $p14->setDateExpiration(new \DateTime('+90 days'));
        $p14->setCategorie($catVetements);
        $p14->setVendeur($vendeurVetements);
        $p14->setImage('robe.jpg');
        $manager->persist($p14);

        $p15 = new Product();
        $p15->setNom('Chaussures de sport');
        $p15->setDescription('Chaussures de sport légères et respirantes, parfaites pour le running.');
        $p15->setPrixNormal(150.000);
        $p15->setPrixReduit(95.000);
        $p15->setQuantite(20);
        $p15->setDateExpiration(new \DateTime('+120 days'));
        $p15->setCategorie($catVetements);
        $p15->setVendeur($vendeurVetements);
        $p15->setImage('chaussures.jpg');
        $manager->persist($p15);


        // ────────────────────────────────────────────
        // 4. ANNONCES Alimentaires
        // ────────────────────────────────────────────
        $a1 = new Annonce();
        $a1->setTitre('🥛 Yaourts nature — DLC proche');
        $a1->setDescription('Pack de 6 yaourts nature à prix réduit. Stock limité !');
        $a1->setDatePublication(new \DateTime('-1 day'));$a1->setProduct($p1);$a1->setVendeur($vendeur1);
        $manager->persist($a1);
        
        $a2 = new Annonce();
        $a2->setTitre('🍞 Pain de mie complet — Offre spéciale');
        $a2->setDescription('Pain de mie complet à prix réduit. Idéal pour congeler.');
        $a2->setDatePublication(new \DateTime('-2 hours'));
        $a2->setProduct($p2);
        $a2->setVendeur($vendeur1);
        $manager->persist($a2);

        $a3 = new Annonce();
        $a3->setTitre('🍗 Poulet fermier — Offre flash');
        $a3->setDescription('Poulet fermier entier à -37%. DLC demain, parfait pour ce soir.');
        $a3->setDatePublication(new \DateTime('-3 hours'));
        $a3->setProduct($p3);
        $a3->setVendeur($vendeur1);
        $manager->persist($a3);
        
        $a4 = new Annonce();
        $a4->setTitre('🧀 Fromage fondu — Promo famille');
        $a4->setDescription('8 portions de fromage fondu pour vos enfants. Prix réduit.');
        $a4->setDatePublication(new \DateTime('-5 hours'));
        $a4->setProduct($p4);
        $a4->setVendeur($vendeur2);
        $manager->persist($a4);
        
        $a5 = new Annonce();
        $a5->setTitre('🍊 Jus d\'orange pur jus — Anti-gaspillage');
        $a5->setDescription('Jus d\'orange 100% pur jus à prix réduit. Vitamines garanties !');
        $a5->setDatePublication(new \DateTime('-1 day'));
        $a5->setProduct($p5);
        $a5->setVendeur($vendeur2);
        $manager->persist($a5);
        
        $a6 = new Annonce();
        $a6->setTitre('🍕 Pizza Margherita surgelée — Stock limité');
        $a6->setDescription('Pizza surgelée à moitié prix. Dépêchez-vous !');
        $a6->setDatePublication(new \DateTime('-6 hours'));
        $a6->setProduct($p6);
        $a6->setVendeur($vendeur2);
        $manager->persist($a6);

        $a7 = new Annonce();
        $a7->setTitre('🍝 Spaghetti — Promo spéciale');
        $a7->setDescription('Spaghetti de qualité supérieure à prix réduit.');
        $a7->setDatePublication(new \DateTime('-4 hours'));
        $a7->setProduct($p7);
        $a7->setVendeur($vendeur1);
        $manager->persist($a7);
        
        $a8 = new Annonce();
        $a8->setTitre('🧈 Beurre doux — Offre pâtisserie');
        $a8->setDescription('Beurre doux de qualité à prix réduit. DLC proche.');
        $a8->setDatePublication(new \DateTime('-2 days'));
        $a8->setProduct($p8);
        $a8->setVendeur($vendeur1);
        $manager->persist($a8);
        
        $a9 = new Annonce();
        $a9->setTitre('🥛 Lait frais — Offre Aziza');
        $a9->setDescription('Lait entier frais à prix réduit. DLC dans 2 jours.');
        $a9->setDatePublication(new \DateTime('-4 hours'));
        $a9->setProduct($p9);
        $a9->setVendeur($vendeur3);
        $manager->persist($a9);
        
        $a10 = new Annonce();
        $a10->setTitre('🌾 Couscous fin — Promo Aziza');
        $a10->setDescription('Couscous fin de qualité à moitié prix.');
        $a10->setDatePublication(new \DateTime('-6 hours'));
        $a10->setProduct($p10);
        $a10->setVendeur($vendeur3);
        $manager->persist($a10);
        
        $a11 = new Annonce();
        $a11->setTitre('💧 Eau minérale — Pack promo');
        $a11->setDescription('Pack de 6 bouteilles d\'eau minérale à prix réduit.');
        $a11->setDatePublication(new \DateTime('-1 day'));
        $a11->setProduct($p11);
        $a11->setVendeur($vendeur3);
        $manager->persist($a11);

        // ────────────────────────────────────────────
        // 4. ANNONCES Vêtements
        // ────────────────────────────────────────────
        
        
        $a12 = new Annonce();
        $a12->setTitre('👕 Promo T-shirt coton bio');
        $a12->setDescription('T-shirt en coton bio à prix réduit, stock limité.');
        $a12->setDatePublication(new \DateTime('-1 day'));
        $a12->setProduct($p12);
        $a12->setVendeur($vendeurVetements);
        $manager->persist($a12);
        
        $a13 = new Annonce();
        $a13->setTitre('👖 Jean slim femme — -40%');
        $a13->setDescription('Jean slim tendance à prix cassé, profitez-en vite.');
        $a13->setDatePublication(new \DateTime('-2 hours'));
        $a13->setProduct($p13);
        $a13->setVendeur($vendeurVetements);
        $manager->persist($a13);
        
        $a14 = new Annonce();
        $a14->setTitre('👗 Robe d’été fleurie — Offre spéciale');
        $a14->setDescription('Robe légère et élégante à moitié prix.');
        $a14->setDatePublication(new \DateTime('-3 hours'));
        $a14->setProduct($p14);
        $a14->setVendeur($vendeurVetements);
        $manager->persist($a14);
        
        $a15 = new Annonce();
        $a15->setTitre('👟 Chaussures de sport — Stock limité');
        $a15->setDescription('Chaussures de sport confortables à prix réduit.');
        $a15->setDatePublication(new \DateTime('-5 hours'));
        $a15->setProduct($p15);
        $a15->setVendeur($vendeurVetements);
        $manager->persist($a15);
        
        // ────────────────────────────────────────────
        // FIN : flush
        // ────────────────────────────────────────────

        $manager->flush();
    }
}



