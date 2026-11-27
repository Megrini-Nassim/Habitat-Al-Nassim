<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Avis;
use App\Repository\AvisRepository;
use App\Repository\FavoriRepository;
use App\Repository\ReservationRepository;
use App\Service\Catalogue;
use App\Service\LogementFinder;
use App\Service\LogementPresenter;
use App\Service\ReservationException;
use App\Service\ReservationManager;
use App\Service\TarifCalculator;
use Doctrine\ORM\EntityManagerInterface;
use Ibexa\Core\MVC\Symfony\View\ContentView;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Fiche logement, réservation et avis.
 */
final class LogementController extends AbstractSiteController
{
    public function __construct(
        private readonly LogementPresenter $presenter,
        private readonly LogementFinder $finder,
        private readonly ReservationRepository $reservations,
        private readonly AvisRepository $avisRepository,
        private readonly FavoriRepository $favoris,
        private readonly ReservationManager $manager,
        private readonly EntityManagerInterface $em,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function voir(ContentView $view): ContentView
    {
        $request = $this->requestStack->getCurrentRequest();
        $logement = $this->presenter->present($view->getLocation(), true);
        $userId = $this->userId();

        $avis = $this->avisRepository->findForLogement($logement['id']);
        $repartition = array_fill(1, 5, 0);
        foreach ($avis as $a) {
            ++$repartition[$a->getNote()];
        }

        $view->addParameters([
            'logement' => $logement,
            'avis' => $avis,
            'repartition' => $repartition,
            'periodesReservees' => $this->reservations->findPeriodesReservees($logement['id']),
            'similaires' => $this->finder->similaires($logement, 4),
            'estFavori' => $userId !== null && $this->favoris->count(['userId' => $userId, 'logementId' => $logement['id']]) > 0,
            'peutDonnerAvis' => $userId !== null
                && $this->reservations->userHasStayed($userId, $logement['id'])
                && !$this->avisRepository->userHasReviewed($userId, $logement['id']),
            'equipementsIcones' => Catalogue::EQUIPEMENTS_ICONES,
            'tousEquipements' => Catalogue::EQUIPEMENTS,
            'prefill' => [
                'arrivee' => $request?->query->get('arrivee'),
                'depart' => $request?->query->get('depart'),
                'voyageurs' => max(1, min($logement['capacite'], (int) $request?->query->get('voyageurs', 1))),
            ],
            'bareme' => [
                'service' => TarifCalculator::TAUX_SERVICE,
                'semaine' => TarifCalculator::REDUCTION_SEMAINE,
                'mois' => TarifCalculator::REDUCTION_MOIS,
                'nuitsMax' => TarifCalculator::NUITS_MAX,
            ],
        ]);

        return $view;
    }

    #[Route('/logement/{id<\d+>}/reserver', name: 'app_logement_reserver', methods: ['POST'])]
    public function reserver(int $id, Request $request): RedirectResponse
    {
        $logement = $this->finder->parContentId($id);
        if ($logement === null) {
            throw $this->createNotFoundException('Logement introuvable');
        }

        $user = $this->apiUser();
        $retour = $logement['url'] . '?' . http_build_query([
            'arrivee' => $request->request->get('arrivee'),
            'depart' => $request->request->get('depart'),
            'voyageurs' => $request->request->get('voyageurs'),
        ]) . '#reserver';

        if ($user === null) {
            return $this->redirectToLogin($request, $retour);
        }
        if (!$this->checkCsrf($request, 'reserver' . $id)) {
            $this->addFlash('danger', 'Votre session a expiré, merci de réessayer.');

            return $this->redirect($retour);
        }

        try {
            $reservation = $this->manager->creer(
                $logement,
                $user,
                (string) $request->request->get('arrivee'),
                (string) $request->request->get('depart'),
                (int) $request->request->get('voyageurs', 1),
                trim((string) $request->request->get('telephone')) ?: null,
                (string) $request->request->get('message') ?: null,
            );
        } catch (ReservationException $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirect($retour);
        }

        return $this->redirectToRoute('app_reservation_confirmation', ['reference' => $reservation->getReference()]);
    }

    #[Route('/logement/{id<\d+>}/avis', name: 'app_logement_avis', methods: ['POST'])]
    public function donnerAvis(int $id, Request $request): RedirectResponse
    {
        $logement = $this->finder->parContentId($id);
        if ($logement === null) {
            throw $this->createNotFoundException('Logement introuvable');
        }
        $user = $this->apiUser();
        if ($user === null) {
            return $this->redirectToLogin($request, $logement['url']);
        }

        $note = (int) $request->request->get('note');
        $commentaire = trim((string) $request->request->get('commentaire'));

        if (!$this->checkCsrf($request, 'avis' . $id)) {
            $this->addFlash('danger', 'Votre session a expiré, merci de réessayer.');
        } elseif (!$this->reservations->userHasStayed($user->getUserId(), $id)) {
            $this->addFlash('danger', 'Seuls les voyageurs ayant séjourné dans ce logement peuvent laisser un avis.');
        } elseif ($this->avisRepository->userHasReviewed($user->getUserId(), $id)) {
            $this->addFlash('warning', 'Vous avez déjà laissé un avis pour ce logement.');
        } elseif ($note < 1 || $note > 5 || mb_strlen($commentaire) < 10) {
            $this->addFlash('danger', 'Merci de choisir une note et d\'écrire au moins quelques mots (10 caractères).');
        } else {
            $prenom = (string) ($user->getFieldValue('first_name') ?? '') ?: $user->getContentInfo()->name;
            $this->em->persist(new Avis($id, $prenom, $note, mb_substr($commentaire, 0, 2000), $user->getUserId()));
            $this->em->flush();
            $this->addFlash('success', 'Merci ! Votre avis a été publié.');
        }

        return $this->redirect($logement['url'] . '#avis');
    }
}
