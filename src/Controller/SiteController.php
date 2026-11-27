<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\AvisRepository;
use App\Service\Catalogue;
use App\Service\LogementFinder;
use App\Service\LogementPresenter;
use App\Service\RechercheCriteres;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\SearchService;
use Ibexa\Contracts\Core\Repository\Values\Content\LocationQuery;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\SortClause;
use Ibexa\Core\MVC\Symfony\View\ContentView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Pages publiques : accueil, villes, recherche, dossiers et blog.
 */
final class SiteController extends AbstractSiteController
{
    public function __construct(
        private readonly LogementFinder $finder,
        private readonly LogementPresenter $presenter,
        private readonly SearchService $searchService,
        private readonly LocationService $locationService,
        private readonly AvisRepository $avisRepository,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function accueil(ContentView $view): ContentView
    {
        $villes = $this->finder->villes();
        $view->addParameters([
            'villes' => $villes,
            'coupsDeCoeur' => $this->finder->coupsDeCoeur(8),
            'articles' => $this->articles(3),
            'types' => Catalogue::TYPES,
            'typesIcones' => Catalogue::TYPES_ICONES,
            'stats' => [
                'logements' => count($this->finder->tous()),
                'villes' => count($villes),
                'avis' => $this->avisRepository->count([]),
            ],
        ]);

        return $view;
    }

    public function ville(ContentView $view): ContentView
    {
        $request = $this->requestStack->getCurrentRequest();
        $criteres = RechercheCriteres::fromRequest($request);
        $criteres->ville = $view->getLocation()->id;

        $view->addParameters([
            'criteres' => $criteres,
            'recherche' => $this->finder->rechercher($criteres),
            'image' => $this->presenter->imageUrl($view->getContent(), 'image', 'hero'),
            'villes' => $this->finder->villes(),
            'catalogue' => $this->catalogue(),
        ]);

        return $view;
    }

    #[Route('/recherche', name: 'app_recherche', methods: ['GET'])]
    public function recherche(Request $request): Response
    {
        $criteres = RechercheCriteres::fromRequest($request);
        $villes = $this->finder->villes();
        $villeNom = null;
        foreach ($villes as $v) {
            if ($v['locationId'] === $criteres->ville) {
                $villeNom = $v['nom'];
            }
        }

        return $this->render('@ibexadesign/search/resultats.html.twig', [
            'criteres' => $criteres,
            'recherche' => $this->finder->rechercher($criteres),
            'villes' => $villes,
            'villeNom' => $villeNom,
            'catalogue' => $this->catalogue(),
        ]);
    }

    public function dossier(ContentView $view): ContentView
    {
        $location = $view->getLocation();
        $remoteId = $location->remoteId;

        if ($remoteId === 'app_dossier_villes') {
            $view->addParameters(['mode' => 'villes', 'villes' => $this->finder->villes()]);
        } elseif ($remoteId === 'app_dossier_blog') {
            $view->addParameters(['mode' => 'blog', 'articles' => $this->articles(50)]);
        } else {
            $enfants = $this->locationService->loadLocationChildren($location, 0, 50)->locations;
            $view->addParameters(['mode' => 'liste', 'enfants' => $enfants]);
        }

        return $view;
    }

    public function article(ContentView $view): ContentView
    {
        $autres = array_values(array_filter(
            $this->articles(4),
            static fn ($a) => $a['contentId'] !== $view->getContent()->id
        ));
        $view->addParameters([
            'image' => $this->presenter->imageUrl($view->getContent(), 'image', 'hero'),
            'autres' => array_slice($autres, 0, 3),
        ]);

        return $view;
    }

    /**
     * @return array<int, array{contentId: int, titre: string, url: string, image: ?string, date: ?\DateTimeInterface}>
     */
    private function articles(int $limit): array
    {
        $query = new LocationQuery([
            'filter' => new Criterion\LogicalAnd([
                new Criterion\ContentTypeIdentifier('actualite'),
                new Criterion\Visibility(Criterion\Visibility::VISIBLE),
            ]),
            'sortClauses' => [new SortClause\DatePublished(LocationQuery::SORT_DESC)],
            'limit' => $limit,
        ]);

        $out = [];
        foreach ($this->searchService->findLocations($query)->searchHits as $hit) {
            $content = $hit->valueObject->getContent();
            $date = $content->getFieldValue('date_de_publication');
            $out[] = [
                'contentId' => $content->id,
                'titre' => (string) $content->getFieldValue('titre'),
                'url' => $this->presenter->url($hit->valueObject->id),
                'image' => $this->presenter->imageUrl($content, 'image', 'card'),
                'date' => $date->date ?? $content->contentInfo->publishedDate,
            ];
        }

        return $out;
    }

    /** @return array<string, array<int|string, string>> */
    private function catalogue(): array
    {
        return [
            'types' => Catalogue::TYPES,
            'typesIcones' => Catalogue::TYPES_ICONES,
            'equipements' => Catalogue::EQUIPEMENTS,
            'equipementsIcones' => Catalogue::EQUIPEMENTS_ICONES,
            'tris' => Catalogue::TRIS,
        ];
    }
}
