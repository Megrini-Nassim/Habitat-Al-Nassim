<?php

declare(strict_types=1);

namespace App\Controller;

use App\Command\InstallLocationCommand;
use Ibexa\Contracts\Core\Repository\ContentService;
use Ibexa\Contracts\Core\Repository\Exceptions\ContentFieldValidationException;
use Ibexa\Contracts\Core\Repository\Repository;
use Ibexa\Contracts\Core\Repository\UserService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Création de compte voyageur (la connexion passe par le formulaire Ibexa /login).
 */
final class CompteController extends AbstractSiteController
{
    public function __construct(
        private readonly Repository $repository,
        private readonly UserService $userService,
        private readonly ContentService $contentService,
    ) {
    }

    #[Route('/inscription', name: 'app_inscription', methods: ['GET', 'POST'])]
    public function inscription(Request $request): Response
    {
        if ($this->userId() !== null) {
            return $this->redirect('/');
        }

        $data = [
            'prenom' => trim((string) $request->request->get('prenom')),
            'nom' => trim((string) $request->request->get('nom')),
            'email' => mb_strtolower(trim((string) $request->request->get('email'))),
        ];
        $retour = self::cheminLocal($request->query->get('retour', '/'));
        $erreurs = [];

        if ($request->isMethod('POST')) {
            $motDePasse = (string) $request->request->get('mot_de_passe');

            if (!$this->checkCsrf($request, 'inscription')) {
                $erreurs[] = 'Votre session a expiré, merci de réessayer.';
            }
            if ($data['prenom'] === '' || $data['nom'] === '') {
                $erreurs[] = 'Indiquez votre prénom et votre nom.';
            }
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $erreurs[] = 'L\'adresse e-mail n\'est pas valide.';
            }
            if (strlen($motDePasse) < 10 || !preg_match('/[A-Z]/', $motDePasse) || !preg_match('/[a-z]/', $motDePasse) || !preg_match('/\d/', $motDePasse)) {
                $erreurs[] = 'Le mot de passe doit contenir au moins 10 caractères, dont une majuscule, une minuscule et un chiffre.';
            }
            if (!$request->request->getBoolean('cgu')) {
                $erreurs[] = 'Merci d\'accepter les conditions d\'utilisation.';
            }

            if ($erreurs === []) {
                try {
                    $this->repository->sudo(function () use ($data, $motDePasse): void {
                        if ($this->userService->loadUsersByEmail($data['email']) !== []) {
                            throw new \DomainException('Un compte existe déjà avec cette adresse e-mail. Connectez-vous.');
                        }
                        $groupe = $this->userService->loadUserGroup(
                            $this->contentService->loadContentInfoByRemoteId(InstallLocationCommand::GROUPE_VOYAGEURS_REMOTE_ID)->id
                        );
                        $struct = $this->userService->newUserCreateStruct($this->genererLogin($data['email']), $data['email'], $motDePasse, 'eng-GB');
                        $struct->setField('first_name', $data['prenom']);
                        $struct->setField('last_name', $data['nom']);
                        $struct->enabled = true;
                        $this->userService->createUser($struct, [$groupe]);
                    });

                    $this->addFlash('success', sprintf('Bienvenue %s ! Votre compte est créé, connectez-vous avec votre e-mail.', $data['prenom']));

                    return $this->redirectToRoute('login', ['retour' => $retour, 'email' => $data['email']]);
                } catch (\DomainException $e) {
                    $erreurs[] = $e->getMessage();
                } catch (ContentFieldValidationException $e) {
                    $erreurs[] = 'Les informations saisies ne sont pas valides (vérifiez le mot de passe).';
                }
            }
        }

        return $this->render('@ibexadesign/account/inscription.html.twig', [
            'data' => $data,
            'erreurs' => $erreurs,
            'retour' => $retour,
        ]);
    }

    /** Identifiant technique unique dérivé de l'e-mail (Ibexa n'accepte pas « @ » dans l'identifiant). */
    private function genererLogin(string $email): string
    {
        $base = substr((string) (new AsciiSlugger())->slug(strstr($email, '@', true) ?: 'voyageur')->lower(), 0, 30) ?: 'voyageur';
        $login = $base;
        while ($this->loginExiste($login)) {
            $login = $base . random_int(100, 9999);
        }

        return $login;
    }

    private function loginExiste(string $login): bool
    {
        try {
            $this->userService->loadUserByLogin($login);

            return true;
        } catch (\Ibexa\Contracts\Core\Repository\Exceptions\NotFoundException) {
            return false;
        }
    }
}
