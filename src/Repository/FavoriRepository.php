<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Favori;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Favori>
 */
class FavoriRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Favori::class);
    }

    /** @return int[] */
    public function findLogementIdsForUser(int $userId): array
    {
        $rows = $this->createQueryBuilder('f')
            ->select('f.logementId')
            ->where('f.userId = :u')
            ->setParameter('u', $userId)
            ->orderBy('f.createdAt', 'DESC')
            ->getQuery()
            ->getSingleColumnResult();

        return array_map('intval', $rows);
    }
}
