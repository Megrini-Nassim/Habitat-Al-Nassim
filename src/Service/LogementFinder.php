<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\ReservationRepository;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\SearchService;
use Ibexa\Contracts\Core\Repository\Values\Content\Location;
use Ibexa\Contracts\Core\Repository\Values\Content\LocationQuery;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\SortClause;

/**
 * Recherche des logements et des villes.
 *
 * Ibexa (moteur "legacy") ramène les logements visibles ; les filtres fins (prix,
 * équipements, disponibilités…) sont appliqués en PHP, ce qui reste rapide pour
 * quelques centaines d'annonces. Au-delà, passer sur Solr et des critères Field.
 */
final class LogementFinder
{
    public const PAR_PAGE = 12;

    /** @var array<int, array<string, mixed>>|null Cache de la requête courante. */
    private ?array $tous = null;

    public function __construct(
        private readonly SearchService $searchService,
        private readonly LocationService $locationService,
        private readonly LogementPresenter $presenter,
        private readonly ReservationRepository $reservations,
    ) {
    }

    /**
     * @return Location[]
     */
    public function locations(?int $villeLocationId = null, int $limit = 1000): array
    {
        $criteria = [
            new Criterion\ContentTypeIdentifier('logement'),
            new Criterion\Visibility(Criterion\Visibility::VISIBLE),
        ];
        if ($villeLocationId !== null) {
            $criteria[] = new Criterion\ParentLocationId($villeLocationId);
        }

        $query = new LocationQuery([
            'filter' => new Criterion\LogicalAnd($criteria),
            'sortClauses' => [new SortClause\DatePublished(LocationQuery::SORT_DESC)],
            'limit' => $limit,
        ]);

        return array_map(static fn ($hit) => $hit->valueObject, $this->searchService->findLocations($query)->searchHits);
    }

    /**
     * Tous les logements visibles, présentés (mis en cache pour la requête).
     *
     * @return array<int, array<string, mixed>>
     */
    public function tous(): array
    {
        return $this->tous ??= $this->presenter->presentMany($this->locations());
    }

    /**
     * @return array{resultats: array<int, array<string, mixed>>, total: int, page: int, pages: int, tousPourCarte: array<int, array<string, mixed>>}
     */
    public function rechercher(RechercheCriteres $c): array
    {
        $logements = $c->ville !== null
            ? array_filter($this->tous(), static fn ($l) => $l['villeLocationId'] === $c->ville)
            : $this->tous();

        $indisponibles = $c->hasDates()
            ? array_flip($this->reservations->findLogementsIndisponibles($c->arrivee, $c->depart))
            : [];

        $logements = array_values(array_filter($logements, static function (array $l) use ($c, $indisponibles): bool {
            if (isset($indisponibles[$l['id']])) {
                return false;
            }
            if ($l['capacite'] < $c->voyageurs) {
                return false;
            }
            if ($c->prixMin !== null && $l['prix'] < $c->prixMin) {
                return false;
            }
            if ($c->prixMax !== null && $l['prix'] > $c->prixMax) {
                return false;
            }
            if ($c->chambres > 0 && $l['chambres'] < $c->chambres) {
                return false;
            }
            if ($c->types && !in_array($l['typeIndex'], $c->types, true)) {
                return false;
            }
            foreach ($c->equipements as $e) {
                if (!isset($l['equipements'][$e])) {
                    return false;
                }
            }
            if ($c->instantane && !$l['instantane']) {
                return false;
            }
            if ($c->coupDeCoeur && !$l['coupDeCoeur']) {
                return false;
            }

            return true;
        }));

        usort($logements, static fn (array $a, array $b) => match ($c->tri) {
            'prix_asc' => $a['prix'] <=> $b['prix'],
            'prix_desc' => $b['prix'] <=> $a['prix'],
            'note' => [$b['note'] ?? 0, $b['nbAvis']] <=> [$a['note'] ?? 0, $a['nbAvis']],
            'capacite' => $b['capacite'] <=> $a['capacite'],
            default => [(int) $b['coupDeCoeur'], $b['note'] ?? 0] <=> [(int) $a['coupDeCoeur'], $a['note'] ?? 0],
        });

        $total = count($logements);
        $pages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min($c->page, $pages);

        return [
            'resultats' => array_slice($logements, ($page - 1) * self::PAR_PAGE, self::PAR_PAGE),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'tousPourCarte' => array_values(array_map(static fn (array $l) => [
                'titre' => $l['titre'], 'url' => $l['url'], 'prix' => $l['prix'],
                'lat' => $l['lat'], 'lng' => $l['lng'], 'photo' => $l['photos'][0] ?? null,
                'note' => $l['note'], 'type' => $l['type'], 'ville' => $l['ville'],
            ], array_filter($logements, static fn ($l) => $l['lat'] !== null))),
        ];
    }

    /**
     * Logements "coup de cœur" pour la page d'accueil.
     *
     * @return array<int, array<string, mixed>>
     */
    public function coupsDeCoeur(int $limit = 8): array
    {
        $tous = $this->tous();
        usort($tous, static fn ($a, $b) => [(int) $b['coupDeCoeur'], $b['note'] ?? 0] <=> [(int) $a['coupDeCoeur'], $a['note'] ?? 0]);

        return array_slice($tous, 0, $limit);
    }

    /**
     * Logements similaires : même ville d'abord, puis même type.
     *
     * @return array<int, array<string, mixed>>
     */
    public function similaires(array $logement, int $limit = 4): array
    {
        $candidats = array_filter(
            $this->tous(),
            static fn ($l) => $l['id'] !== $logement['id']
        );
        usort($candidats, static fn ($a, $b) => [
            (int) ($b['villeLocationId'] === $logement['villeLocationId']), (int) ($b['typeIndex'] === $logement['typeIndex']),
        ] <=> [
            (int) ($a['villeLocationId'] === $logement['villeLocationId']), (int) ($a['typeIndex'] === $logement['typeIndex']),
        ]);

        return array_slice(array_values($candidats), 0, $limit);
    }

    /**
     * Un logement par identifiant de contenu, ou null s'il n'existe pas / n'est pas un logement.
     *
     * @return array<string, mixed>|null
     */
    public function parContentId(int $contentId): ?array
    {
        return $this->parIds([$contentId])[0] ?? null;
    }

    /**
     * @param int[] $contentIds
     *
     * @return array<int, array<string, mixed>>
     */
    public function parIds(array $contentIds): array
    {
        if ($contentIds === []) {
            return [];
        }
        $query = new LocationQuery([
            'filter' => new Criterion\LogicalAnd([
                new Criterion\ContentId($contentIds),
                new Criterion\ContentTypeIdentifier('logement'),
                new Criterion\Location\IsMainLocation(Criterion\Location\IsMainLocation::MAIN),
            ]),
            'limit' => count($contentIds),
        ]);
        $locations = array_map(static fn ($h) => $h->valueObject, $this->searchService->findLocations($query)->searchHits);
        $byId = [];
        foreach ($this->presenter->presentMany($locations) as $l) {
            $byId[$l['id']] = $l;
        }

        // Respecte l'ordre demandé.
        return array_values(array_filter(array_map(static fn ($id) => $byId[$id] ?? null, $contentIds)));
    }

    /**
     * Villes avec image et nombre de logements.
     *
     * @return array<int, array{locationId: int, nom: string, accroche: string, url: string, image: ?string, imageHero: ?string, nombre: int, prixMin: ?float}>
     */
    public function villes(): array
    {
        $query = new LocationQuery([
            'filter' => new Criterion\LogicalAnd([
                new Criterion\ContentTypeIdentifier('ville'),
                new Criterion\Visibility(Criterion\Visibility::VISIBLE),
            ]),
            'sortClauses' => [new SortClause\Location\Priority(LocationQuery::SORT_ASC), new SortClause\ContentName()],
            'limit' => 100,
        ]);

        $parVille = [];
        foreach ($this->tous() as $l) {
            $parVille[$l['villeLocationId']][] = $l['prix'];
        }

        $villes = [];
        foreach ($this->searchService->findLocations($query)->searchHits as $hit) {
            /** @var Location $location */
            $location = $hit->valueObject;
            $content = $location->getContent();
            $prix = $parVille[$location->id] ?? [];
            $villes[] = [
                'locationId' => $location->id,
                'nom' => (string) $content->getFieldValue('nom'),
                'accroche' => (string) $content->getFieldValue('accroche'),
                'url' => $this->presenter->url($location->id),
                'image' => $this->presenter->imageUrl($content, 'image', 'card'),
                'imageHero' => $this->presenter->imageUrl($content, 'image', 'hero'),
                'nombre' => count($prix),
                'prixMin' => $prix ? min($prix) : null,
            ];
        }

        return $villes;
    }
}
