<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Reclamation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires du cycle de vie d'une réclamation (transitions d'état).
 */
final class ReclamationTest extends TestCase
{
    public function testUneReclamationEstCreeAuStatutNouvelle(): void
    {
        $reclamation = new Reclamation();

        $this->assertSame(Reclamation::NOUVELLE, $reclamation->getStatut());
        $this->assertInstanceOf(\DateTimeInterface::class, $reclamation->getDateCreation());
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function transitionsAutorisees(): array
    {
        return [
            'Nouvelle → En cours' => [Reclamation::NOUVELLE, Reclamation::EN_COURS],
            'Nouvelle → Rejetée' => [Reclamation::NOUVELLE, Reclamation::REJETEE],
            'En cours → Résolue' => [Reclamation::EN_COURS, Reclamation::RESOLUE],
            'En cours → Rejetée' => [Reclamation::EN_COURS, Reclamation::REJETEE],
            'Résolue → Fermée' => [Reclamation::RESOLUE, Reclamation::FERMEE],
            'Rejetée → Fermée' => [Reclamation::REJETEE, Reclamation::FERMEE],
        ];
    }

    #[DataProvider('transitionsAutorisees')]
    public function testTransitionAutorisee(string $depart, string $arrivee): void
    {
        // Arrange
        $reclamation = (new Reclamation())->setStatut($depart);

        // Act
        $reclamation->changerStatut($arrivee);

        // Assert
        $this->assertSame($arrivee, $reclamation->getStatut());
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function transitionsInterdites(): array
    {
        return [
            'Nouvelle → Résolue (saut)' => [Reclamation::NOUVELLE, Reclamation::RESOLUE],
            'Nouvelle → Fermée (saut)' => [Reclamation::NOUVELLE, Reclamation::FERMEE],
            'En cours → Nouvelle (retour)' => [Reclamation::EN_COURS, Reclamation::NOUVELLE],
            'Résolue → En cours (retour)' => [Reclamation::RESOLUE, Reclamation::EN_COURS],
            'Fermée → En cours (réouverture)' => [Reclamation::FERMEE, Reclamation::EN_COURS],
            'Fermée → Nouvelle (réouverture)' => [Reclamation::FERMEE, Reclamation::NOUVELLE],
        ];
    }

    #[DataProvider('transitionsInterdites')]
    public function testTransitionInterditeLeveUneException(string $depart, string $arrivee): void
    {
        $reclamation = (new Reclamation())->setStatut($depart);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Transition interdite');

        $reclamation->changerStatut($arrivee);
    }

    public function testTransitionInterditeNeModifiePasLeStatut(): void
    {
        $reclamation = (new Reclamation())->setStatut(Reclamation::FERMEE);

        try {
            $reclamation->changerStatut(Reclamation::EN_COURS);
            $this->fail('Une DomainException était attendue.');
        } catch (\DomainException) {
            // attendu
        }

        $this->assertSame(Reclamation::FERMEE, $reclamation->getStatut());
    }

    public function testStatutInconnuEstRefuse(): void
    {
        $reclamation = new Reclamation();

        $this->expectException(\InvalidArgumentException::class);

        $reclamation->setStatut('Inexistant');
    }
}
