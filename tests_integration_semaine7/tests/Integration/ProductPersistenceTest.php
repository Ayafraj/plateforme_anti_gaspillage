<?php

namespace App\Tests\Integration;

use App\Entity\Annonce;
use App\Entity\Product;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\NotNullConstraintViolationException;

/**
 * IT-01 à IT-03 : CRUD, persistance et intégrité référentielle de Product (vraie base).
 */
final class ProductPersistenceTest extends DatabaseTestCase
{
    public function testCycleCompletCrudDuProduit(): void
    {
        // CREATE
        $vendeur = $this->creerUser('vendeur@test.tn', 'ROLE_VENDEUR');
        $produit = $this->creerProduit($vendeur, $this->creerCategorie(), 20, '+2 days');
        $this->em->flush();
        $id = $produit->getId();
        $this->assertNotNull($id, 'Un identifiant doit être généré par la base.');
        $this->assertSame(1, $this->compter('SELECT COUNT(*) FROM product WHERE id = ?', [$id]));

        // READ : on vide l'EntityManager pour relire réellement depuis la base
        $this->em->clear();
        $relu = $this->em->find(Product::class, $id);
        $this->assertNotNull($relu);
        $this->assertSame('Yaourts nature x6', $relu->getNom());
        $this->assertSame(20, $relu->getQuantite());
        $this->assertEqualsWithDelta(2.25, $relu->getPrixReduit(), 0.001);
        $this->assertSame((new \DateTime('+2 days'))->format('Y-m-d'), $relu->getDateExpiration()->format('Y-m-d'));
        $this->assertSame('vendeur@test.tn', $relu->getVendeur()->getEmail());

        // UPDATE
        $relu->setQuantite(7)->setPrixReduit(2.0);
        $this->em->flush();
        $this->assertSame(7, $this->compter('SELECT quantite FROM product WHERE id = ?', [$id]));

        // DELETE
        $this->em->remove($relu);
        $this->em->flush();
        $this->assertSame(0, $this->compter('SELECT COUNT(*) FROM product WHERE id = ?', [$id]));
        $this->em->clear();
        $this->assertNull($this->em->find(Product::class, $id));
    }

    public function testProduitSansVendeurEstRefuseParLaBase(): void
    {
        $categorie = $this->creerCategorie();
        $this->em->flush();

        $produit = (new Product())
            ->setNom('Produit orphelin')
            ->setDescription('Pas de vendeur')
            ->setPrixNormal(5.0)
            ->setPrixReduit(3.0)
            ->setQuantite(5)
            ->setDateExpiration(new \DateTime('+1 day'))
            ->setCategorie($categorie); // vendeur volontairement absent
        $this->em->persist($produit);

        try {
            $this->em->flush();
            $this->fail('La base aurait dû refuser un produit sans vendeur (NOT NULL).');
        } catch (NotNullConstraintViolationException) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame(0, $this->compter('SELECT COUNT(*) FROM product'), 'Rien ne doit être enregistré (rollback).');
    }

    public function testSuppressionDunProduitAvecAnnonceEstRefuseeParLaCleEtrangere(): void
    {
        $vendeur = $this->creerUser('vendeur@test.tn', 'ROLE_VENDEUR');
        $produit = $this->creerProduit($vendeur, $this->creerCategorie());
        $this->creerAnnonce($produit, $vendeur);
        $this->em->flush();
        $id = $produit->getId();

        $this->em->remove($produit);
        try {
            $this->em->flush();
            $this->fail('La clé étrangère annonce.product_id aurait dû bloquer la suppression.');
        } catch (ForeignKeyConstraintViolationException) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame(1, $this->compter('SELECT COUNT(*) FROM product WHERE id = ?', [$id]));
        $this->assertSame(1, $this->compter('SELECT COUNT(*) FROM annonce'));
    }
}
