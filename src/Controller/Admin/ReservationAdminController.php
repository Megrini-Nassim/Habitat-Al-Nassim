<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use App\Service\ReservationException;
use App\Service\ReservationManager;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Gestion des réservations dans le back-office Ibexa (/admin/gestion/reservations).
 */
final class ReservationAdminController extends AbstractController
{
    public function __construct(
        private readonly ReservationRepository $reservations,
        private readonly ReservationManager $manager,
        private readonly PermissionResolver $permissionResolver,
    ) {
    }

    #[Route('/gestion/reservations', name: 'app_admin_reservations', methods: ['GET'])]
    public function liste(Request $request): Response
    {
        $this->verifierAcces();
        $statut = $request->query->get('statut');
        $statut = isset(Reservation::STATUTS[$statut]) ? $statut : null;

        return $this->render('@ibexadesign/reservation/admin_liste.html.twig', [
            'reservations' => $this->reservations->findForAdmin($statut),
            'compteurs' => $this->reservations->countByStatut(),
            'chiffreAffaires' => $this->reservations->chiffreAffairesConfirme(),
            'statutActif' => $statut,
            'statuts' => Reservation::STATUTS,
        ]);
    }

    #[Route('/gestion/reservations/{id<\d+>}/statut', name: 'app_admin_reservation_statut', methods: ['POST'])]
    public function changerStatut(Reservation $reservation, Request $request): Response
    {
        $this->verifierAcces();
        if (!$this->isCsrfTokenValid('statut' . $reservation->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide, merci de réessayer.');
        } else {
            try {
                $this->manager->changerStatut($reservation, (string) $request->request->get('statut'));
                $this->addFlash('success', sprintf('Réservation %s : %s.', $reservation->getReference(), mb_strtolower($reservation->getStatutLabel())));
            } catch (ReservationException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_admin_reservations', array_filter(['statut' => $request->query->get('statut')]));
    }

    private function verifierAcces(): void
    {
        // Réservé aux personnes pouvant modifier du contenu (administrateurs, éditeurs).
        if ($this->permissionResolver->hasAccess('content', 'edit') === false) {
            throw $this->createAccessDeniedException('Accès réservé à l\'équipe Al Nassim.');
        }
    }
}
