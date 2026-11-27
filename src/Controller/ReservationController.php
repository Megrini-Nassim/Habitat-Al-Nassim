<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use App\Service\LogementFinder;
use App\Service\ReservationException;
use App\Service\ReservationManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Espace voyageur : confirmation, liste et annulation des réservations.
 */
final class ReservationController extends AbstractSiteController
{
    public function __construct(
        private readonly ReservationRepository $reservations,
        private readonly ReservationManager $manager,
        private readonly LogementFinder $finder,
    ) {
    }

    #[Route('/reservation/{reference}', name: 'app_reservation_confirmation', methods: ['GET'])]
    public function confirmation(string $reference, Request $request): Response
    {
        $reservation = $this->reservationDuVoyageur($reference);
        if ($reservation === null) {
            return $this->userId() === null ? $this->redirectToLogin($request, $request->getRequestUri()) : throw $this->createNotFoundException();
        }

        return $this->render('@ibexadesign/reservation/confirmation.html.twig', [
            'reservation' => $reservation,
            'logement' => $this->finder->parContentId($reservation->getLogementId()),
        ]);
    }

    #[Route('/mes-reservations', name: 'app_mes_reservations', methods: ['GET'])]
    public function mesReservations(Request $request): Response
    {
        $userId = $this->userId();
        if ($userId === null) {
            return $this->redirectToLogin($request, $request->getRequestUri());
        }

        $reservations = $this->reservations->findForUser($userId);
        $logements = [];
        foreach ($this->finder->parIds(array_values(array_unique(array_map(static fn (Reservation $r) => $r->getLogementId(), $reservations)))) as $l) {
            $logements[$l['id']] = $l;
        }

        $aVenir = array_filter($reservations, static fn (Reservation $r) => !$r->isTerminee() && in_array($r->getStatut(), Reservation::STATUTS_BLOQUANTS, true));
        $autres = array_filter($reservations, static fn (Reservation $r) => !in_array($r, $aVenir, true));

        return $this->render('@ibexadesign/reservation/mes_reservations.html.twig', [
            'aVenir' => array_reverse($aVenir),
            'passees' => $autres,
            'logements' => $logements,
        ]);
    }

    #[Route('/reservation/{reference}/annuler', name: 'app_reservation_annuler', methods: ['POST'])]
    public function annuler(string $reference, Request $request): Response
    {
        $reservation = $this->reservationDuVoyageur($reference);
        if ($reservation === null) {
            throw $this->createNotFoundException();
        }
        if (!$this->checkCsrf($request, 'annuler' . $reference)) {
            $this->addFlash('danger', 'Votre session a expiré, merci de réessayer.');
        } else {
            try {
                $this->manager->annulerParVoyageur($reservation, (int) $this->userId());
                $this->addFlash('success', sprintf('La réservation %s a été annulée.', $reference));
            } catch (ReservationException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_mes_reservations');
    }

    private function reservationDuVoyageur(string $reference): ?Reservation
    {
        $userId = $this->userId();
        if ($userId === null) {
            return null;
        }
        $reservation = $this->reservations->findOneBy(['reference' => $reference]);

        return $reservation !== null && $reservation->getUserId() === $userId ? $reservation : null;
    }
}
