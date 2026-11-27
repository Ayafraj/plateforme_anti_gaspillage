<?php

namespace App\Tests\Integration;

use App\Entity\Reclamation;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

/**
 * IT-04 à IT-07 : unicité de l'email, cascade SQL, persistance du cycle de vie d'une réclamation.
 */
final class UserEtReclamationIntegrityTest extends DatabaseTestCase
{
    public function testEmailEnDoubleEstRefuseParLaContrainteUniqueSql(): void
    {
        $this->creerUser('ahmed@acheteur.tn', 'ROLE_ACHETEUR');
        $this->em->flush();

        $this->creerUser('ahmed@acheteur.tn', 'ROLE_ACHETEUR'); // doublon
        try {
            $this->em->flush();
            $this->fail('UNIQ_IDENTIFIER_EMAIL aurait dû refuser le doublon.');
        } catch (UniqueConstraintViolationException) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame(1, $this->compter('SELECT COUNT(*) FROM `user` WHERE email = ?', ['ahmed@acheteur.tn']));
    }

    public function testValidateurUniqueEntityDetecteLeDoublonViaLaBase(): void
    {
        $this->creerUser('ahmed@acheteur.tn', 'ROLE_ACHETEUR');
        $this->em->flush();

        $doublon = (new User())
            ->setNom('Autre Ahmed')
            ->setEmail('ahmed@acheteur.tn')
            ->setPassword('x');

        $violations = static::getContainer()->get('validator')->validate($doublon);

        $messages = [];
        foreach ($violations as $violation) {
            $messages[] = $violation->getMessage();
        }
        $this->assertContains('Cet email est déjà utilisé.', $messages);
    }

    public function testSuppressionDuneReservationSupprimeSesReclamationsParCascadeSql(): void
    {
        $vendeur = $this->creerUser('vendeur@test.tn', 'ROLE_VENDEUR');
        $acheteur = $this->creerUser('acheteur@test.tn', 'ROLE_ACHETEUR');
        $annonce = $this->creerAnnonce($this->creerProduit($vendeur, $this->creerCategorie()), $vendeur);

        $reservation = (new Reservation())
            ->setQuantite(2)
            ->setDateReservation(new \DateTime())
            ->setAcheteur($acheteur)
            ->setAnnonce($annonce);
        $this->em->persist($reservation);

        $reclamation = (new Reclamation())
            ->setDescription('Produit non conforme')
            ->setReservation($reservation)
            ->setAuteur($acheteur);
        $this->em->persist($reclamation);
        $this->em->flush();

        $this->assertSame(1, $this->compter('SELECT COUNT(*) FROM reclamation'));

        $this->em->remove($reservation);
        $this->em->flush();

        $this->assertSame(0, $this->compter('SELECT COUNT(*) FROM reservation'));
        $this->assertSame(0, $this->compter('SELECT COUNT(*) FROM reclamation'), 'onDelete CASCADE attendu.');
    }

    public function testStatutDeReclamationEstPersisteApresTransition(): void
    {
        $vendeur = $this->creerUser('vendeur@test.tn', 'ROLE_VENDEUR');
        $acheteur = $this->creerUser('acheteur@test.tn', 'ROLE_ACHETEUR');
        $annonce = $this->creerAnnonce($this->creerProduit($vendeur, $this->creerCategorie()), $vendeur);
        $reservation = (new Reservation())
            ->setQuantite(1)
            ->setDateReservation(new \DateTime())
            ->setAcheteur($acheteur)
            ->setAnnonce($annonce);
        $this->em->persist($reservation);
        $reclamation = (new Reclamation())
            ->setDescription('Retard')
            ->setReservation($reservation)
            ->setAuteur($acheteur);
        $this->em->persist($reclamation);
        $this->em->flush();
        $id = $reclamation->getId();

        $this->assertSame('Nouvelle', $this->em->getConnection()->fetchOne('SELECT statut FROM reclamation WHERE id = ?', [$id]));

        $reclamation->changerStatut(Reclamation::EN_COURS);
        $this->em->flush();
        $this->em->clear();

        $relue = $this->em->find(Reclamation::class, $id);
        $this->assertSame(Reclamation::EN_COURS, $relue->getStatut());
        $this->assertInstanceOf(\DateTimeInterface::class, $relue->getDateCreation());
    }
}
