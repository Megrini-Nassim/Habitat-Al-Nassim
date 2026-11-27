<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Reservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * Vrai si une réservation active chevauche la période [arrivée, départ[.
     */
    public function hasConflict(int $logementId, \DateTimeImmutable $arrivee, \DateTimeImmutable $depart, ?int $ignoreId = null): bool
    {
        $qb = $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.logementId = :logement')
            ->andWhere('r.statut IN (:statuts)')
            ->andWhere('r.dateArrivee < :depart')
            ->andWhere('r.dateDepart > :arrivee')
            ->setParameter('logement', $logementId)
            ->setParameter('statuts', Reservation::STATUTS_BLOQUANTS)
            ->setParameter('arrivee', $arrivee, 'date_immutable')
            ->setParameter('depart', $depart, 'date_immutable');

        if ($ignoreId !== null) {
            $qb->andWhere('r.id != :ignore')->setParameter('ignore', $ignoreId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /**
     * Identifiants des logements indisponibles sur la période.
     *
     * @return int[]
     */
    public function findLogementsIndisponibles(\DateTimeImmutable $arrivee, \DateTimeImmutable $depart): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('DISTINCT r.logementId')
            ->where('r.statut IN (:statuts)')
            ->andWhere('r.dateArrivee < :depart')
            ->andWhere('r.dateDepart > :arrivee')
            ->setParameter('statuts', Reservation::STATUTS_BLOQUANTS)
            ->setParameter('arrivee', $arrivee, 'date_immutable')
            ->setParameter('depart', $depart, 'date_immutable')
            ->getQuery()
            ->getSingleColumnResult();

        return array_map('intval', $rows);
    }

    /**
     * Périodes réservées à venir (pour désactiver les nuits dans le calendrier).
     *
     * @return array<int, array{from: string, to: string}>
     */
    public function findPeriodesReservees(int $logementId): array
    {
        $reservations = $this->createQueryBuilder('r')
            ->where('r.logementId = :logement')
            ->andWhere('r.statut IN (:statuts)')
            ->andWhere('r.dateDepart >= :today')
            ->setParameter('logement', $logementId)
            ->setParameter('statuts', Reservation::STATUTS_BLOQUANTS)
            ->setParameter('today', new \DateTimeImmutable('today'), 'date_immutable')
            ->orderBy('r.dateArrivee', 'ASC')
            ->getQuery()
            ->getResult();

        return array_map(static fn (Reservation $r) => [
            'from' => $r->getDateArrivee()->format('Y-m-d'),
            // Le jour du départ, le logement est libre pour une nouvelle arrivée.
            'to' => $r->getDateDepart()->modify('-1 day')->format('Y-m-d'),
        ], $reservations);
    }

    /** @return Reservation[] */
    public function findForUser(int $userId): array
    {
        return $this->findBy(['userId' => $userId], ['dateArrivee' => 'DESC']);
    }

    public function userHasStayed(int $userId, int $logementId): bool
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.userId = :user AND r.logementId = :logement AND r.statut = :statut')
            ->setParameter('user', $userId)
            ->setParameter('logement', $logementId)
            ->setParameter('statut', Reservation::STATUT_CONFIRMEE)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    /** @return Reservation[] */
    public function findForAdmin(?string $statut = null): array
    {
        $criteria = $statut ? ['statut' => $statut] : [];

        return $this->findBy($criteria, ['createdAt' => 'DESC'], 200);
    }

    /** @return array<string, int> */
    public function countByStatut(): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.statut AS statut, COUNT(r.id) AS n')
            ->groupBy('r.statut')
            ->getQuery()
            ->getArrayResult();

        $out = array_fill_keys(array_keys(Reservation::STATUTS), 0);
        foreach ($rows as $row) {
            $out[$row['statut']] = (int) $row['n'];
        }

        return $out;
    }

    public function chiffreAffairesConfirme(): float
    {
        return (float) $this->createQueryBuilder('r')
            ->select('COALESCE(SUM(r.total), 0)')
            ->where('r.statut = :s')
            ->setParameter('s', Reservation::STATUT_CONFIRMEE)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
