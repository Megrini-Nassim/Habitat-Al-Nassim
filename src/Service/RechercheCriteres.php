<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\HttpFoundation\Request;

/**
 * Critères de recherche lus depuis la requête (formulaire de recherche et filtres).
 */
final class RechercheCriteres
{
    public ?int $ville = null;
    public ?\DateTimeImmutable $arrivee = null;
    public ?\DateTimeImmutable $depart = null;
    public int $voyageurs = 1;
    public ?float $prixMin = null;
    public ?float $prixMax = null;
    public int $chambres = 0;
    /** @var int[] */
    public array $types = [];
    /** @var int[] */
    public array $equipements = [];
    public bool $instantane = false;
    public bool $coupDeCoeur = false;
    public string $tri = 'pertinence';
    public int $page = 1;

    public static function fromRequest(Request $request): self
    {
        $c = new self();
        $q = $request->query;

        $ville = (int) $q->get('ville', 0);
        $c->ville = $ville > 0 ? $ville : null;
        $c->arrivee = self::date($q->get('arrivee'));
        $c->depart = self::date($q->get('depart'));
        if ($c->arrivee && $c->depart && $c->depart <= $c->arrivee) {
            $c->depart = null;
        }
        if ($c->arrivee && $c->arrivee < new \DateTimeImmutable('today')) {
            $c->arrivee = $c->depart = null;
        }
        $c->voyageurs = max(1, min(30, (int) $q->get('voyageurs', 1)));
        $c->prixMin = is_numeric($q->get('prix_min')) ? max(0.0, (float) $q->get('prix_min')) : null;
        $c->prixMax = is_numeric($q->get('prix_max')) ? max(0.0, (float) $q->get('prix_max')) : null;
        $c->chambres = max(0, min(10, (int) $q->get('chambres', 0)));
        $c->types = self::ints($q->all()['type'] ?? [], array_keys(Catalogue::TYPES));
        $c->equipements = self::ints($q->all()['equipements'] ?? [], array_keys(Catalogue::EQUIPEMENTS));
        $c->instantane = $q->getBoolean('instantane');
        $c->coupDeCoeur = $q->getBoolean('coup_de_coeur');
        $tri = (string) $q->get('tri', 'pertinence');
        $c->tri = isset(Catalogue::TRIS[$tri]) ? $tri : 'pertinence';
        $c->page = max(1, (int) $q->get('page', 1));

        return $c;
    }

    public function hasDates(): bool
    {
        return $this->arrivee !== null && $this->depart !== null;
    }

    public function nuits(): int
    {
        return $this->hasDates() ? (int) $this->arrivee->diff($this->depart)->days : 0;
    }

    public function nombreFiltresActifs(): int
    {
        return ($this->prixMin !== null ? 1 : 0) + ($this->prixMax !== null ? 1 : 0)
            + ($this->chambres > 0 ? 1 : 0) + count($this->types) + count($this->equipements)
            + ($this->instantane ? 1 : 0) + ($this->coupDeCoeur ? 1 : 0);
    }

    /** Paramètres à conserver dans les liens (pagination, tri…). */
    public function toQuery(): array
    {
        return array_filter([
            'ville' => $this->ville,
            'arrivee' => $this->arrivee?->format('Y-m-d'),
            'depart' => $this->depart?->format('Y-m-d'),
            'voyageurs' => $this->voyageurs > 1 ? $this->voyageurs : null,
            'prix_min' => $this->prixMin,
            'prix_max' => $this->prixMax,
            'chambres' => $this->chambres ?: null,
            'type' => $this->types ?: null,
            'equipements' => $this->equipements ?: null,
            'instantane' => $this->instantane ? 1 : null,
            'coup_de_coeur' => $this->coupDeCoeur ? 1 : null,
            'tri' => $this->tri !== 'pertinence' ? $this->tri : null,
        ], static fn ($v) => $v !== null);
    }

    private static function date(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $d ?: null;
    }

    /** @return int[] */
    private static function ints(mixed $values, array $allowed): array
    {
        $values = is_array($values) ? $values : [$values];

        return array_values(array_unique(array_filter(array_map('intval', $values), static fn ($v) => in_array($v, $allowed, true))));
    }
}
