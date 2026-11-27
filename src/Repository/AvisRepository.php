<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Avis;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Avis>
 */
class AvisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Avis::class);
    }

    /** @return Avis[] */
    public function findForLogement(int $logementId): array
    {
        return $this->findBy(['logementId' => $logementId], ['createdAt' => 'DESC']);
    }

    /**
     * Moyenne et nombre d'avis par logement.
     *
     * @param int[] $logementIds
     *
     * @return array<int, array{note: float, nombre: int}>
     */
    public function statsFor(array $logementIds): array
    {
        if ($logementIds === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('a')
            ->select('a.logementId AS id, AVG(a.note) AS note, COUNT(a.id) AS nombre')
            ->where('a.logementId IN (:ids)')
            ->setParameter('ids', $logementIds)
            ->groupBy('a.logementId')
            ->getQuery()
            ->getArrayResult();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['id']] = ['note' => round((float) $row['note'], 2), 'nombre' => (int) $row['nombre']];
        }

        return $out;
    }

    public function userHasReviewed(int $userId, int $logementId): bool
    {
        return $this->count(['userId' => $userId, 'logementId' => $logementId]) > 0;
    }
}
