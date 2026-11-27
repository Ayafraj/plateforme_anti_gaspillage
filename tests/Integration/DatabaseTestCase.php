<?php

namespace App\Tests\Integration;

use App\Entity\Annonce;
use App\Entity\Categorie;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Base des tests d'intégration : vraie base MySQL/MariaDB (base *_test),
 * schéma recréé AVANT CHAQUE TEST => données 100 % reproductibles.
 */
abstract class DatabaseTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        $this->client->disableReboot(); // même connexion / même EntityManager pendant tout le test
        $this->em = static::getContainer()->get('doctrine')->getManager();

        // GARDE-FOU : on ne détruit jamais la base de développement.
        $base = (string) $this->em->getConnection()->getDatabase();
        if (!str_ends_with($base, '_test')) {
            throw new \RuntimeException(sprintf(
                'Sécurité : la base "%s" n\'est pas une base de test (nom attendu : *_test). Tests annulés.',
                $base
            ));
        }

        $this->reinitialiserSchema();
    }

    private function reinitialiserSchema(): void
    {
        $outil = new SchemaTool($this->em);
        $metadonnees = $this->em->getMetadataFactory()->getAllMetadata();
        $outil->dropDatabase();
        $outil->createSchema($metadonnees);
    }

    // ---------- Fabriques de données (déterministes) ----------

    protected function creerUser(string $email, string $role): User
    {
        $user = (new User())
            ->setNom('Utilisateur ' . $email)
            ->setEmail($email)
            ->setRoles([$role])
            ->setPassword('mot-de-passe-hashe-de-test');
        $this->em->persist($user);

        return $user;
    }

    protected function creerCategorie(string $libelle = 'Produits laitiers'): Categorie
    {
        $categorie = (new Categorie())->setLibelle($libelle)->setType('alimentaire');
        $this->em->persist($categorie);

        return $categorie;
    }

    protected function creerProduit(User $vendeur, Categorie $categorie, int $quantite = 10, string $expiration = '+3 days'): Product
    {
        $produit = (new Product())
            ->setNom('Yaourts nature x6')
            ->setDescription('Lot de 6 yaourts, date courte.')
            ->setPrixNormal(4.5)
            ->setPrixReduit(2.25)
            ->setQuantite($quantite)
            ->setDateExpiration(new \DateTime($expiration))
            ->setVendeur($vendeur)
            ->setCategorie($categorie);
        $this->em->persist($produit);

        return $produit;
    }

    protected function creerAnnonce(Product $produit, User $vendeur): Annonce
    {
        $annonce = (new Annonce())
            ->setTitre('Offre yaourts')
            ->setDescription('Annonce de test')
            ->setDatePublication(new \DateTime())
            ->setProduct($produit)
            ->setVendeur($vendeur);
        $this->em->persist($annonce);

        return $annonce;
    }

    // ---------- Lecture directe en SQL (preuve indépendante de Doctrine) ----------

    protected function compter(string $sql, array $params = []): int
    {
        return (int) $this->em->getConnection()->fetchOne($sql, $params);
    }
}
