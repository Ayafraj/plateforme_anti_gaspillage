<?php

namespace App\Tests\Integration;

use App\Entity\Reservation;

/**
 * IT-08 à IT-11 : logique de réservation (stock, notifications, cas d'échec) de bout en bout :
 * requête HTTP -> contrôleur -> Doctrine -> vraie base. Vérification finale en SQL direct.
 */
final class ReservationFlowTest extends DatabaseTestCase
{
    private int $annonceId;
    private int $produitId;
    private int $vendeurId;

    private function preparerScenario(int $stock = 10, string $expiration = '+3 days'): \App\Entity\User
    {
        $vendeur = $this->creerUser('vendeur@test.tn', 'ROLE_VENDEUR');
        $acheteur = $this->creerUser('acheteur@test.tn', 'ROLE_ACHETEUR');
        $produit = $this->creerProduit($vendeur, $this->creerCategorie(), $stock, $expiration);
        $annonce = $this->creerAnnonce($produit, $vendeur);
        $this->em->flush();

        $this->annonceId = $annonce->getId();
        $this->produitId = $produit->getId();
        $this->vendeurId = $vendeur->getId();

        return $acheteur;
    }

    private function stock(): int
    {
        return $this->compter('SELECT quantite FROM product WHERE id = ?', [$this->produitId]);
    }

    public function testReservationDecrementeLeStockEtNotifieLeVendeur(): void
    {
        $acheteur = $this->preparerScenario(10);
        $this->client->loginUser($acheteur);

        $this->client->request('GET', '/reservation/new/' . $this->annonceId);
        $this->assertResponseIsSuccessful();
        $this->client->submitForm('Confirmer la réservation', ['reservation[quantite]' => 3]);

        $this->assertResponseRedirects('/mes-reservations');
        $this->assertSame(7, $this->stock(), 'Stock attendu : 10 - 3.');
        $this->assertSame(1, $this->compter('SELECT COUNT(*) FROM reservation WHERE quantite = 3 AND status = ?', ['En attente']));
        $this->assertSame(1, $this->compter(
            'SELECT COUNT(*) FROM notification WHERE type = ? AND user_id = ? AND is_read = 0',
            ['reservation', $this->vendeurId]
        ));
    }

    public function testReservationAuDelaDuStockEstRefuseeEtNeChangeRien(): void
    {
        $acheteur = $this->preparerScenario(10);
        $this->client->loginUser($acheteur);

        $this->client->request('GET', '/reservation/new/' . $this->annonceId);
        $this->client->submitForm('Confirmer la réservation', ['reservation[quantite]' => 11]);

        $this->assertSame(10, $this->stock(), 'Le stock ne doit pas bouger.');
        $this->assertSame(0, $this->compter('SELECT COUNT(*) FROM reservation'));
        $this->assertSame(0, $this->compter('SELECT COUNT(*) FROM notification'));
    }

    public function testProduitExpireNePeutPasEtreReserve(): void
    {
        $acheteur = $this->preparerScenario(10, '-1 day');
        $this->client->loginUser($acheteur);

        $this->client->request('GET', '/reservation/new/' . $this->annonceId);

        $this->assertResponseRedirects();
        $this->assertSame(10, $this->stock());
        $this->assertSame(0, $this->compter('SELECT COUNT(*) FROM reservation'));
    }

    public function testAnnulationRestitueLeStockEtNotifieLeVendeur(): void
    {
        $acheteur = $this->preparerScenario(10);

        // Etat de départ : une réservation de 3 unités déjà enregistrée (stock = 7)
        $annonce = $this->em->find(\App\Entity\Annonce::class, $this->annonceId);
        $annonce->getProduct()->setQuantite(7);
        $reservation = (new Reservation())
            ->setQuantite(3)
            ->setDateReservation(new \DateTime())
            ->setAcheteur($acheteur)
            ->setAnnonce($annonce);
        $this->em->persist($reservation);
        $this->em->flush();
        $reservationId = $reservation->getId();
        $this->assertSame(7, $this->stock());

        $this->client->loginUser($acheteur);
        $crawler = $this->client->request('GET', '/mes-reservations');
        $formulaire = $crawler->filter('form[action="/reservation/' . $reservationId . '/annuler"]')->form();
        $this->client->submit($formulaire);

        $this->assertResponseRedirects('/mes-reservations');
        $this->assertSame(10, $this->stock(), 'Stock restitué : 7 + 3.');
        $this->assertSame(1, $this->compter('SELECT COUNT(*) FROM reservation WHERE id = ? AND status = ?', [$reservationId, 'Annulée']));
        $this->assertSame(1, $this->compter(
            'SELECT COUNT(*) FROM notification WHERE type = ? AND user_id = ?',
            ['annulation', $this->vendeurId]
        ));
    }
}
