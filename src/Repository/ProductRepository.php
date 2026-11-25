<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    public function findWithFilters(?string $categorie, ?string $search, ?float $minPrix, ?float $maxPrix): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.categorie', 'c')
            ->addSelect('c')
            ->where('p.quantite > 0')
            ->andWhere('p.dateExpiration >= :today')
            ->setParameter('today', new \DateTime());

        if ($categorie) {
            $qb->andWhere('c.libelle = :categorie')
               ->setParameter('categorie', $categorie);
        }

        if ($search) {
            $qb->andWhere('p.nom LIKE :search OR p.description LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }

        if ($minPrix !== null) {
            $qb->andWhere('p.prixReduit >= :minPrix')
               ->setParameter('minPrix', $minPrix);
        }

        if ($maxPrix !== null) {
            $qb->andWhere('p.prixReduit <= :maxPrix')
               ->setParameter('maxPrix', $maxPrix);
        }

        return $qb->orderBy('p.dateExpiration', 'ASC')->getQuery()->getResult();
    }

    public function findTopReserved(int $limit = 5): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.annonces', 'a')
            ->leftJoin('a.reservations', 'r')
            ->addSelect('COUNT(r.id) AS HIDDEN reservationCount')
            ->groupBy('p.id')
            ->orderBy('reservationCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
