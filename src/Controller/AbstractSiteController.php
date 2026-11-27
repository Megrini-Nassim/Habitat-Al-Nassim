<?php

declare(strict_types=1);

namespace App\Controller;

use Ibexa\Contracts\Core\Repository\Values\User\User as ApiUser;
use Ibexa\Core\MVC\Symfony\Security\UserInterface as IbexaSecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

abstract class AbstractSiteController extends AbstractController
{
    protected function apiUser(): ?ApiUser
    {
        $user = $this->getUser();

        return $user instanceof IbexaSecurityUser ? $user->getAPIUser() : null;
    }

    protected function userId(): ?int
    {
        return $this->apiUser()?->getUserId();
    }

    /** Redirige vers la connexion puis revient sur la page demandée. */
    protected function redirectToLogin(Request $request, ?string $retour = null): RedirectResponse
    {
        $this->addFlash('info', 'Connectez-vous ou créez un compte pour continuer.');

        return $this->redirectToRoute('login', ['retour' => self::cheminLocal($retour ?? $request->headers->get('referer', '/'))]);
    }

    /** Ne garde que le chemin local d'une URL (évite les redirections vers un autre site). */
    public static function cheminLocal(?string $url): string
    {
        $parts = parse_url((string) $url);
        $path = $parts['path'] ?? '/';
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return '/';
        }

        return $path . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }

    protected function checkCsrf(Request $request, string $id): bool
    {
        return $this->isCsrfTokenValid($id, (string) $request->request->get('_token'));
    }
}
