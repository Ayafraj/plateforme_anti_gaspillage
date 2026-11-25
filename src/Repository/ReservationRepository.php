<?php

namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
        
    }

    public function findByVendeur(User $vendeur): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.annonce', 'a')
            ->leftJoin('a.vendeur', 'v')
            ->where('v = :vendeur')
            ->setParameter('vendeur', $vendeur)
            ->orderBy('r.dateReservation', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
