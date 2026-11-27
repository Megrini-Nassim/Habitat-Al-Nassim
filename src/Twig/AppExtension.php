<?php

declare(strict_types=1);

namespace App\Twig;

use App\Repository\FavoriRepository;
use App\Service\LogementFinder;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Ibexa\Core\MVC\Symfony\Security\UserInterface as IbexaSecurityUser;
use Symfony\Component\Security\Core\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class AppExtension extends AbstractExtension
{
    /** @var int[]|null */
    private ?array $favoris = null;
    private ?array $villes = null;

    public function __construct(
        private readonly FavoriRepository $favoriRepository,
        private readonly LogementFinder $finder,
        private readonly Security $security,
        private readonly PermissionResolver $permissionResolver,
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('dh', [$this, 'dh']),
            new TwigFilter('note', static fn (?float $n) => $n === null ? 'Nouveau' : number_format($n, 2, ',', '')),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('app_favoris_ids', [$this, 'favorisIds']),
            new TwigFunction('app_villes', fn () => $this->villes ??= $this->finder->villes()),
            new TwigFunction('app_est_gestionnaire', fn () => $this->security->getUser() instanceof IbexaSecurityUser
                && $this->permissionResolver->hasAccess('content', 'edit') !== false),
            new TwigFunction('app_pluriel', static fn (int $n, string $singulier, ?string $pluriel = null) => $n . ' ' . ($n > 1 ? ($pluriel ?? $singulier . 's') : $singulier)),
        ];
    }

    public function dh(float|int|string|null $montant, int $decimales = 0): string
    {
        return number_format((float) $montant, $decimales, ',', "\u{202F}") . "\u{00A0}DH";
    }

    /** @return int[] */
    public function favorisIds(): array
    {
        if ($this->favoris === null) {
            $user = $this->security->getUser();
            $this->favoris = $user instanceof IbexaSecurityUser
                ? $this->favoriRepository->findLogementIdsForUser($user->getAPIUser()->getUserId())
                : [];
        }

        return $this->favoris;
    }
}
