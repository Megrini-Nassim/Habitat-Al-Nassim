<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Ibexa\Contracts\Core\Repository\Values\User\User as ApiUser;

/**
 * Création et cycle de vie des réservations.
 */
final class ReservationManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ReservationRepository $repository,
        private readonly TarifCalculator $tarifs,
    ) {
    }

    /**
     * @param array<string, mixed> $logement Tableau issu de LogementPresenter
     *
     * @throws ReservationException si la demande est invalide ou les dates indisponibles
     */
    public function creer(
        array $logement,
        ApiUser $user,
        string $arrivee,
        string $depart,
        int $voyageurs,
        ?string $telephone,
        ?string $message,
    ): Reservation {
        $dArrivee = \DateTimeImmutable::createFromFormat('!Y-m-d', $arrivee) ?: null;
        $dDepart = \DateTimeImmutable::createFromFormat('!Y-m-d', $depart) ?: null;

        if ($dArrivee === null || $dDepart === null) {
            throw new ReservationException('Choisissez vos dates d\'arrivée et de départ.');
        }
        if ($dArrivee < new \DateTimeImmutable('today')) {
            throw new ReservationException('La date d\'arrivée est déjà passée.');
        }
        if ($dDepart <= $dArrivee) {
            throw new ReservationException('La date de départ doit être après la date d\'arrivée.');
        }
        $nuits = (int) $dArrivee->diff($dDepart)->days;
        if ($nuits > TarifCalculator::NUITS_MAX) {
            throw new ReservationException(sprintf('Un séjour ne peut pas dépasser %d nuits.', TarifCalculator::NUITS_MAX));
        }
        if ($voyageurs < 1 || $voyageurs > $logement['capacite']) {
            throw new ReservationException(sprintf('Ce logement accueille au maximum %d voyageurs.', $logement['capacite']));
        }
        if ($telephone !== null && $telephone !== '' && !preg_match('/^[0-9 +().-]{6,20}$/', $telephone)) {
            throw new ReservationException('Le numéro de téléphone n\'est pas valide.');
        }

        $prix = $this->tarifs->calculer($logement['prix'], $logement['menage'], $nuits);

        return $this->em->wrapInTransaction(function () use ($logement, $user, $dArrivee, $dDepart, $voyageurs, $telephone, $message, $nuits, $prix): Reservation {
            // Verrou sur les réservations du logement pour éviter deux réservations simultanées des mêmes dates.
            $this->em->getConnection()->executeQuery(
                'SELECT id FROM app_reservation WHERE logement_id = ? FOR UPDATE',
                [$logement['id']]
            );
            if ($this->repository->hasConflict($logement['id'], $dArrivee, $dDepart)) {
                throw new ReservationException('Désolé, ces dates ne sont plus disponibles. Choisissez une autre période.');
            }

            $r = (new Reservation())
                ->setLogementId($logement['id'])
                ->setLogementTitre($logement['titre'])
                ->setVille($logement['ville'])
                ->setUserId($user->getUserId())
                ->setVoyageurNom($user->getContentInfo()->name)
                ->setVoyageurEmail($user->email)
                ->setTelephone($telephone ?: null)
                ->setMessage($message ? mb_substr(trim($message), 0, 2000) : null)
                ->setDateArrivee($dArrivee)
                ->setDateDepart($dDepart)
                ->setVoyageurs($voyageurs)
                ->setNuits($nuits)
                ->setPrixNuit($prix['prixNuit'])
                ->setFraisMenage($prix['menage'])
                ->setFraisService($prix['service'])
                ->setTotal($prix['total'])
                ->setStatut($logement['instantane'] ? Reservation::STATUT_CONFIRMEE : Reservation::STATUT_EN_ATTENTE);

            $this->em->persist($r);
            $this->em->flush();

            return $r;
        });
    }

    public function annulerParVoyageur(Reservation $r, int $userId): void
    {
        if ($r->getUserId() !== $userId) {
            throw new ReservationException('Cette réservation ne vous appartient pas.');
        }
        if (!$r->isAnnulable()) {
            throw new ReservationException('Cette réservation ne peut plus être annulée.');
        }
        $r->setStatut(Reservation::STATUT_ANNULEE);
        $this->em->flush();
    }

    public function changerStatut(Reservation $r, string $statut): void
    {
        if (!isset(Reservation::STATUTS[$statut])) {
            throw new ReservationException('Statut inconnu.');
        }
        if ($statut === Reservation::STATUT_CONFIRMEE
            && $this->repository->hasConflict($r->getLogementId(), $r->getDateArrivee(), $r->getDateDepart(), $r->getId())) {
            throw new ReservationException('Impossible de confirmer : une autre réservation occupe déjà ces dates.');
        }
        $r->setStatut($statut);
        $this->em->flush();
    }
}
