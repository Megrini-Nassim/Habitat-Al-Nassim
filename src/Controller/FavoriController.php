<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Favori;
use App\Repository\FavoriRepository;
use App\Service\LogementFinder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Liste de favoris (cœur sur les annonces).
 */
final class FavoriController extends AbstractSiteController
{
    public function __construct(
        private readonly FavoriRepository $favoris,
        private readonly LogementFinder $finder,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('/favoris/{id<\d+>}', name: 'app_favori_basculer', methods: ['POST'])]
    public function basculer(int $id, Request $request): JsonResponse
    {
        $userId = $this->userId();
        if ($userId === null) {
            return new JsonResponse([
                'erreur' => 'connexion',
                'url' => $this->generateUrl('login', ['retour' => self::cheminLocal($request->headers->get('referer', '/'))]),
            ], Response::HTTP_UNAUTHORIZED);
        }
        if (!$this->isCsrfTokenValid('favori', (string) $request->headers->get('X-CSRF-Token'))) {
            return new JsonResponse(['erreur' => 'csrf'], Response::HTTP_FORBIDDEN);
        }
        if ($this->finder->parContentId($id) === null) {
            return new JsonResponse(['erreur' => 'introuvable'], Response::HTTP_NOT_FOUND);
        }

        $favori = $this->favoris->findOneBy(['userId' => $userId, 'logementId' => $id]);
        if ($favori !== null) {
            $this->em->remove($favori);
            $etat = false;
        } else {
            $this->em->persist(new Favori($userId, $id));
            $etat = true;
        }
        $this->em->flush();

        return new JsonResponse(['favori' => $etat, 'total' => $this->favoris->count(['userId' => $userId])]);
    }

    #[Route('/favoris', name: 'app_favoris', methods: ['GET'])]
    public function liste(Request $request): Response
    {
        $userId = $this->userId();
        if ($userId === null) {
            return $this->redirectToLogin($request, $request->getRequestUri());
        }

        return $this->render('@ibexadesign/favoris/liste.html.twig', [
            'logements' => $this->finder->parIds($this->favoris->findLogementIdsForUser($userId)),
        ]);
    }
}
