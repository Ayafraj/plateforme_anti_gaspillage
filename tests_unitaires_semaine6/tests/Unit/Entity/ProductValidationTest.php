<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Tests unitaires des règles de validation de Product (sans base de données).
 */
final class ProductValidationTest extends TestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }

    private function produitValide(): Product
    {
        return (new Product())
            ->setNom('Pain complet')
            ->setDescription('Pain frais du jour, à consommer rapidement.')
            ->setPrixNormal(5.0)
            ->setPrixReduit(2.5)
            ->setQuantite(10)
            ->setDateExpiration(new \DateTime('+2 days'));
    }

    /**
     * Valide UNE propriété (isole la contrainte testée).
     *
     * @return string[] messages d'erreur
     */
    private function erreurs(Product $p, string $propriete): array
    {
        $messages = [];
        foreach ($this->validator->validateProperty($p, $propriete) as $violation) {
            $messages[] = $violation->getMessage();
        }

        return $messages;
    }

    public function testProduitValideEstAccepte(): void
    {
        // Arrange
        $produit = $this->produitValide();

        // Act : validation de chaque propriété simple
        $erreurs = [];
        foreach (['nom', 'description', 'prixNormal', 'prixReduit', 'quantite', 'dateExpiration'] as $p) {
            $erreurs = array_merge($erreurs, $this->erreurs($produit, $p));
        }

        // Assert
        $this->assertCount(0, $erreurs);
    }

    public function testNomVideEstRefuse(): void
    {
        $produit = $this->produitValide()->setNom('');

        $erreurs = $this->erreurs($produit, 'nom');

        $this->assertContains('Le nom du produit est obligatoire.', $erreurs);
    }

    public function testNomDe150CaracteresEstAccepteEt151EstRefuse(): void
    {
        $limite = $this->produitValide()->setNom(str_repeat('a', 150));
        $depasse = $this->produitValide()->setNom(str_repeat('a', 151));

        $this->assertCount(0, $this->erreurs($limite, 'nom'));
        $this->assertContains('Le nom ne doit pas dépasser 150 caractères.', $this->erreurs($depasse, 'nom'));
    }

    /** @return array<string, array{0: int, 1: bool}> */
    public static function quantites(): array
    {
        return [
            'négative (-1)' => [-1, false],
            'zéro (limite)' => [0, false],
            'un (limite)' => [1, true],
            'normale (10)' => [10, true],
        ];
    }

    #[DataProvider('quantites')]
    public function testValidationDeLaQuantite(int $quantite, bool $attenduValide): void
    {
        $produit = $this->produitValide()->setQuantite($quantite);

        $erreurs = $this->erreurs($produit, 'quantite');

        $this->assertSame($attenduValide, 0 === count($erreurs));
    }

    /** @return array<string, array{0: float, 1: bool}> */
    public static function prixUnitaires(): array
    {
        return [
            'prix positif (5.0)' => [5.0, true],
            'prix minimal (0.01)' => [0.01, true],
            'prix = 0 (limite)' => [0.0, false],
            'prix négatif' => [-1.0, false],
        ];
    }

    #[DataProvider('prixUnitaires')]
    public function testValidationDuPrixReduit(float $prix, bool $attenduValide): void
    {
        $produit = $this->produitValide()->setPrixReduit($prix);

        $erreurs = $this->erreurs($produit, 'prixReduit');

        $this->assertSame($attenduValide, 0 === count($erreurs));
    }

    /**
     * Règle métier : prix réduit <= prix normal (contrainte de classe Assert\Expression).
     * Valide l'objet entier : permet de vérifier que la règle est réellement évaluable.
     */
    public function testPrixReduitSuperieurAuPrixNormalEstRefuse(): void
    {
        $produit = $this->produitValide()->setPrixNormal(10.0)->setPrixReduit(12.0);

        $violations = $this->validator->validate($produit);

        $messages = array_map(static fn ($v) => $v->getMessage(), iterator_to_array($violations));
        $this->assertContains('Le prix réduit doit être inférieur ou égal au prix normal.', $messages);
    }

    public function testPrixReduitEgalAuPrixNormalEstAccepte(): void
    {
        $produit = $this->produitValide()->setPrixNormal(10.0)->setPrixReduit(10.0);

        $violations = $this->validator->validate($produit);

        $this->assertCount(0, $violations);
    }

    public function testDateExpirationHierEstRefusee(): void
    {
        $produit = $this->produitValide()->setDateExpiration(new \DateTime('yesterday'));

        $erreurs = $this->erreurs($produit, 'dateExpiration');

        $this->assertContains('La date d’expiration doit être aujourd’hui ou une date future.', $erreurs);
    }

    public function testDateExpirationAujourdhuiEstAcceptee(): void
    {
        $produit = $this->produitValide()->setDateExpiration(new \DateTime('today'));

        $erreurs = $this->erreurs($produit, 'dateExpiration');

        $this->assertCount(0, $erreurs);
    }
}
