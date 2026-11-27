<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\AvisRepository;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Contracts\Core\Repository\Values\Content\Location;
use Ibexa\Contracts\Core\Variation\VariationHandler;
use Ibexa\Core\FieldType\Image\Value as ImageValue;
use Ibexa\Core\MVC\Symfony\Routing\UrlAliasRouter;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * Transforme un contenu Ibexa "logement" en tableau simple pour les templates et le JSON.
 */
final class LogementPresenter
{
    public const PHOTO_FIELDS = ['photo_1', 'photo_2', 'photo_3', 'photo_4', 'photo_5'];

    /** @var array<int, array{nom: string, url: string, locationId: int}> */
    private array $villes = [];

    public function __construct(
        private readonly LocationService $locationService,
        private readonly VariationHandler $imageVariationHandler,
        private readonly RouterInterface $router,
        private readonly AvisRepository $avisRepository,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @param Location[] $locations
     *
     * @return array<int, array<string, mixed>>
     */
    public function presentMany(array $locations, bool $full = false): array
    {
        $ids = array_map(static fn (Location $l) => $l->contentId, $locations);
        $stats = $this->avisRepository->statsFor($ids);

        return array_map(fn (Location $l) => $this->present($l, $full, $stats[$l->contentId] ?? null), $locations);
    }

    /**
     * @param array{note: float, nombre: int}|null $stats
     *
     * @return array<string, mixed>
     */
    public function present(Location $location, bool $full = false, ?array $stats = null): array
    {
        $content = $location->getContent();
        if ($stats === null) {
            $stats = $this->avisRepository->statsFor([$content->id])[$content->id] ?? null;
        }

        $typeIndex = $this->selection($content, 'type_logement')[0] ?? 0;
        $annulation = $this->selection($content, 'annulation')[0] ?? 0;
        $equipements = [];
        foreach ($this->selection($content, 'equipements') as $idx) {
            if (isset(Catalogue::EQUIPEMENTS[$idx])) {
                $equipements[$idx] = Catalogue::EQUIPEMENTS[$idx];
            }
        }
        ksort($equipements);

        $position = $content->getFieldValue('position');
        $ville = $this->ville($location->parentLocationId);

        $data = [
            'id' => $content->id,
            'locationId' => $location->id,
            'url' => $this->url($location->id),
            'titre' => (string) $content->getFieldValue('titre'),
            'typeIndex' => $typeIndex,
            'type' => Catalogue::TYPES[$typeIndex] ?? 'Logement',
            'typeIcone' => Catalogue::TYPES_ICONES[$typeIndex] ?? 'bi-house',
            'resume' => (string) $content->getFieldValue('resume'),
            'prix' => (float) ($content->getFieldValue('prix_nuit')->value ?? 0),
            'menage' => (float) ($content->getFieldValue('frais_menage')->value ?? 0),
            'capacite' => (int) ($content->getFieldValue('capacite')->value ?? 1),
            'chambres' => (int) ($content->getFieldValue('chambres')->value ?? 0),
            'lits' => (int) ($content->getFieldValue('lits')->value ?? 0),
            'sdb' => (int) ($content->getFieldValue('salles_de_bain')->value ?? 0),
            'superficie' => (int) ($content->getFieldValue('superficie')->value ?? 0),
            'quartier' => (string) $content->getFieldValue('quartier'),
            'lat' => $position->latitude ?? null,
            'lng' => $position->longitude ?? null,
            'equipements' => $equipements,
            'ville' => $ville['nom'],
            'villeUrl' => $ville['url'],
            'villeLocationId' => $ville['locationId'],
            'hote' => (string) $content->getFieldValue('hote_nom') ?: 'Al Nassim',
            'hoteDepuis' => (int) ($content->getFieldValue('hote_depuis')->value ?? 0),
            'coupDeCoeur' => (bool) ($content->getFieldValue('coup_de_coeur')->bool ?? false),
            'instantane' => (bool) ($content->getFieldValue('reservation_instantanee')->bool ?? false),
            'annulationIndex' => $annulation,
            'annulation' => Catalogue::ANNULATIONS[$annulation] ?? 'Flexible',
            'annulationDetail' => Catalogue::ANNULATIONS_DETAILS[$annulation] ?? '',
            'regles' => (string) $content->getFieldValue('regles'),
            'note' => $stats['note'] ?? null,
            'nbAvis' => $stats['nombre'] ?? 0,
            'photos' => $this->photos($content, 'card'),
        ];

        if ($full) {
            $data['photosGrandes'] = $this->photos($content, 'hero');
        }

        return $data;
    }

    /** @return int[] */
    private function selection(Content $content, string $field): array
    {
        $value = $content->getFieldValue($field);

        return $value !== null && isset($value->selection) ? array_map('intval', $value->selection) : [];
    }

    /** @return string[] */
    private function photos(Content $content, string $alias): array
    {
        $urls = [];
        foreach (self::PHOTO_FIELDS as $identifier) {
            $field = $content->getField($identifier);
            if ($field === null || !$field->value instanceof ImageValue || $field->value->id === null) {
                continue;
            }
            try {
                $urls[] = $this->imageVariationHandler->getVariation($field, $content->getVersionInfo(), $alias)->uri;
            } catch (\Throwable $e) {
                $this->logger->warning('Variation d\'image impossible', ['field' => $identifier, 'content' => $content->id, 'error' => $e->getMessage()]);
            }
        }

        return $urls;
    }

    /** @return array{nom: string, url: string, locationId: int} */
    private function ville(int $parentLocationId): array
    {
        if (!isset($this->villes[$parentLocationId])) {
            try {
                $parent = $this->locationService->loadLocation($parentLocationId);
                $this->villes[$parentLocationId] = [
                    'nom' => $parent->getContentInfo()->name,
                    'url' => $this->url($parentLocationId),
                    'locationId' => $parentLocationId,
                ];
            } catch (\Throwable) {
                $this->villes[$parentLocationId] = ['nom' => '', 'url' => '/', 'locationId' => $parentLocationId];
            }
        }

        return $this->villes[$parentLocationId];
    }

    public function url(int $locationId): string
    {
        return $this->router->generate(UrlAliasRouter::URL_ALIAS_ROUTE_NAME, ['locationId' => $locationId]);
    }

    public function imageUrl(Content $content, string $field, string $alias): ?string
    {
        $f = $content->getField($field);
        if ($f === null || !$f->value instanceof ImageValue || $f->value->id === null) {
            return null;
        }
        try {
            return $this->imageVariationHandler->getVariation($f, $content->getVersionInfo(), $alias)->uri;
        } catch (\Throwable) {
            return null;
        }
    }
}
