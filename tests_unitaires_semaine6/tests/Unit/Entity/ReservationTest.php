<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Reservation;
use PHPUnit\Framework\TestCase;

final class ReservationTest extends TestCase
{
    public function testStatutParDefautEstEnAttente(): void
    {
        $reservation = new Reservation();

        $this->assertSame('En attente', $reservation->getStatus());
    }

    public function testDateReservationNeGardeQueLaDate(): void
    {
        // Arrange
        $reservation = new Reservation();
        $avecHeure = new \DateTime('2026-11-26 15:42:10');

        // Act
        $reservation->setDateReservation($avecHeure);

        // Assert
        $this->assertSame('2026-11-26', $reservation->getDateReservation()->format('Y-m-d'));
    }
}
