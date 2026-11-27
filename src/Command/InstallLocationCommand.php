<?php

declare(strict_types=1);

namespace App\Command;

use App\Demo\DemoData;
use App\Entity\Avis;
use App\Entity\Reservation;
use App\Service\Catalogue;
use App\Service\TarifCalculator;
use Doctrine\ORM\EntityManagerInterface;
use Ibexa\Contracts\Core\Repository\ContentService;
use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\Exceptions\NotFoundException;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Ibexa\Contracts\Core\Repository\RoleService;
use Ibexa\Contracts\Core\Repository\SearchService;
use Ibexa\Contracts\Core\Repository\TrashService;
use Ibexa\Contracts\Core\Repository\UserService;
use Ibexa\Contracts\Core\Repository\Values\Content\Location;
use Ibexa\Contracts\Core\Repository\Values\Content\LocationQuery;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Contracts\Core\Repository\Values\User\UserGroup;
use Ibexa\Core\FieldType\Checkbox\Value as CheckboxValue;
use Ibexa\Core\FieldType\Image\Value as ImageValue;
use Ibexa\Core\FieldType\MapLocation\Value as MapValue;
use Ibexa\Core\FieldType\Selection\Value as SelectionValue;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:location:install', description: 'Installe la plateforme de location : types de contenu, villes, logements de démonstration, groupe Voyageurs.')]
final class InstallLocationCommand extends Command
{
    private const LANG = 'eng-GB';
    private const ROOT_LOCATION = 2;
    private const USERS_LOCATION = 5;
    public const GROUPE_VOYAGEURS_REMOTE_ID = 'app_groupe_voyageurs';
    public const DEMO_LOGIN = 'voyageur';
    public const DEMO_PASSWORD = 'Voyageur2026!';

    private SymfonyStyle $io;
    private string $photoDir;

    public function __construct(
        private readonly ContentTypeService $contentTypeService,
        private readonly ContentService $contentService,
        private readonly LocationService $locationService,
        private readonly SearchService $searchService,
        private readonly TrashService $trashService,
        private readonly UserService $userService,
        private readonly RoleService $roleService,
        private readonly PermissionResolver $permissionResolver,
        private readonly EntityManagerInterface $em,
        private readonly TarifCalculator $tarifs,
        string $projectDir = '',
    ) {
        parent::__construct();
        $this->photoDir = ($projectDir ?: dirname(__DIR__, 2)) . '/var/demo-photos';
    }

    protected function configure(): void
    {
        $this->addOption('sans-demo', null, InputOption::VALUE_NONE, 'Crée uniquement les types de contenu et le groupe Voyageurs, sans contenu de démonstration.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->io = new SymfonyStyle($input, $output);
        $this->permissionResolver->setCurrentUserReference($this->userService->loadUserByLogin('admin'));

        $this->io->title('Al Nassim — installation de la plateforme de location');

        $this->io->section('Types de contenu');
        $villeType = $this->creerTypeVille();
        $logementType = $this->creerTypeLogement();

        $this->io->section('Comptes voyageurs');
        $groupe = $this->creerGroupeVoyageurs();

        if ($input->getOption('sans-demo')) {
            $this->io->success('Types de contenu et groupe Voyageurs prêts.');

            return Command::SUCCESS;
        }

        if ($this->chercher('ville') !== []) {
            $this->io->warning('Des villes existent déjà : le contenu de démonstration n\'est pas recréé.');

            return Command::SUCCESS;
        }

        $this->io->section('Arborescence');
        $this->ranger();

        $this->io->section('Villes et logements');
        $logements = $this->creerVillesEtLogements($villeType, $logementType);

        $this->io->section('Blog');
        $this->creerArticles();

        $this->io->section('Avis et réservations de démonstration');
        $demoUser = $this->creerVoyageurDemo($groupe);
        $this->creerAvisEtReservations($logements, $demoUser->getUserId(), $demoUser->getContentInfo()->name, $demoUser->email);

        $this->io->success([
            sprintf('%d logements créés dans %d villes.', count($logements), count(DemoData::VILLES)),
            sprintf('Compte voyageur de démo : %s / %s', self::DEMO_LOGIN, self::DEMO_PASSWORD),
        ]);

        return Command::SUCCESS;
    }

    // ------------------------------------------------------------------ Types

    private function creerTypeVille(): ContentType
    {
        return $this->creerType('ville', 'Ville', '<nom>', true, [
            ['nom', 'ezstring', 'Nom', true, true],
            ['accroche', 'ezstring', 'Accroche', false, true],
            ['description', 'eztext', 'Description', false, true],
            ['image', 'ezimage', 'Image', false, false],
            ['position', 'ezgmaplocation', 'Position sur la carte', false, false],
        ]);
    }

    private function creerTypeLogement(): ContentType
    {
        $selection = static fn (array $options, bool $multiple = false) => [
            'isMultiple' => $multiple,
            'options' => $options,
            'multilingualOptions' => [self::LANG => $options],
        ];

        return $this->creerType('logement', 'Logement', '<titre>', false, [
            ['titre', 'ezstring', 'Titre de l\'annonce', true, true],
            ['type_logement', 'ezselection', 'Type de logement', true, true, $selection(Catalogue::TYPES)],
            ['resume', 'eztext', 'Résumé (cartes et référencement)', false, true],
            ['description', 'ezrichtext', 'Description', false, true],
            ['prix_nuit', 'ezfloat', 'Prix par nuit (DH)', true, true],
            ['frais_menage', 'ezfloat', 'Frais de ménage (DH)', false, false],
            ['capacite', 'ezinteger', 'Voyageurs maximum', true, true],
            ['chambres', 'ezinteger', 'Chambres', false, true],
            ['lits', 'ezinteger', 'Lits', false, false],
            ['salles_de_bain', 'ezinteger', 'Salles de bain', false, false],
            ['superficie', 'ezinteger', 'Superficie (m²)', false, false],
            ['quartier', 'ezstring', 'Quartier', false, true],
            ['position', 'ezgmaplocation', 'Position sur la carte', false, false],
            ['equipements', 'ezselection', 'Équipements', false, true, $selection(Catalogue::EQUIPEMENTS, true)],
            ['photo_1', 'ezimage', 'Photo principale', false, false],
            ['photo_2', 'ezimage', 'Photo 2', false, false],
            ['photo_3', 'ezimage', 'Photo 3', false, false],
            ['photo_4', 'ezimage', 'Photo 4', false, false],
            ['photo_5', 'ezimage', 'Photo 5', false, false],
            ['hote_nom', 'ezstring', 'Prénom de l\'hôte', false, false],
            ['hote_depuis', 'ezinteger', 'Hôte depuis (année)', false, false],
            ['coup_de_coeur', 'ezboolean', 'Coup de cœur (mis en avant)', false, false],
            ['reservation_instantanee', 'ezboolean', 'Réservation instantanée (sinon validation manuelle)', false, false],
            ['annulation', 'ezselection', 'Conditions d\'annulation', false, false, $selection(Catalogue::ANNULATIONS)],
            ['regles', 'eztext', 'Règlement intérieur', false, false],
        ]);
    }

    /**
     * @param array<int, array{0: string, 1: string, 2: string, 3: bool, 4: bool, 5?: array}> $fields
     */
    private function creerType(string $identifier, string $nom, string $nameSchema, bool $container, array $fields): ContentType
    {
        try {
            $type = $this->contentTypeService->loadContentTypeByIdentifier($identifier);
            $this->io->writeln(sprintf(' • Type « %s » déjà présent', $nom));

            return $type;
        } catch (NotFoundException) {
        }

        $struct = $this->contentTypeService->newContentTypeCreateStruct($identifier);
        $struct->mainLanguageCode = self::LANG;
        $struct->names = [self::LANG => $nom];
        $struct->nameSchema = $nameSchema;
        $struct->urlAliasSchema = $nameSchema;
        $struct->isContainer = $container;
        $struct->defaultAlwaysAvailable = true;

        foreach ($fields as $position => $f) {
            $def = $this->contentTypeService->newFieldDefinitionCreateStruct($f[0], $f[1]);
            $def->names = [self::LANG => $f[2]];
            $def->isRequired = $f[3];
            $def->isSearchable = $f[4];
            $def->isTranslatable = true;
            $def->fieldGroup = 'content';
            $def->position = ($position + 1) * 10;
            if (isset($f[5])) {
                $def->fieldSettings = $f[5];
            }
            $struct->addFieldDefinition($def);
        }

        $group = $this->contentTypeService->loadContentTypeGroupByIdentifier('Content');
        $draft = $this->contentTypeService->createContentType($struct, [$group]);
        $this->contentTypeService->publishContentTypeDraft($draft);
        $this->io->writeln(sprintf(' • Type « %s » créé', $nom));

        return $this->contentTypeService->loadContentTypeByIdentifier($identifier);
    }

    // ------------------------------------------------------------ Arborescence

    private function ranger(): void
    {
        foreach (['programme_immobilier', 'region'] as $ancien) {
            foreach ($this->chercher($ancien) as $location) {
                $this->trashService->trash($location);
                $this->io->writeln(sprintf(' • « %s » placé dans la corbeille (récupérable depuis l\'admin)', $location->getContentInfo()->name));
            }
        }

        $blog = $this->dossier('Blog', 'app_dossier_blog', 20);
        foreach ($this->chercher('actualite') as $location) {
            if ($location->parentLocationId !== $blog->id) {
                $this->locationService->moveSubtree($location, $blog);
                $this->io->writeln(sprintf(' • Article « %s » déplacé dans Blog', $location->getContentInfo()->name));
            }
        }
    }

    private function dossier(string $nom, string $remoteId, int $priorite): Location
    {
        try {
            return $this->locationService->loadLocationByRemoteId($remoteId);
        } catch (NotFoundException) {
        }

        $struct = $this->contentService->newContentCreateStruct($this->contentTypeService->loadContentTypeByIdentifier('folder'), self::LANG);
        $struct->setField('name', $nom);
        $locationStruct = $this->locationService->newLocationCreateStruct(self::ROOT_LOCATION);
        $locationStruct->remoteId = $remoteId;
        $locationStruct->priority = $priorite;
        $draft = $this->contentService->createContent($struct, [$locationStruct]);
        $content = $this->contentService->publishVersion($draft->getVersionInfo());
        $this->io->writeln(sprintf(' • Dossier « %s » créé', $nom));

        return $this->locationService->loadLocation($content->contentInfo->mainLocationId);
    }

    // ---------------------------------------------------------------- Contenu

    /**
     * @return array<int, array{id: int, titre: string, ville: string, prix: float, menage: float, capacite: int, instant: bool}>
     */
    private function creerVillesEtLogements(ContentType $villeType, ContentType $logementType): array
    {
        $villes = $this->dossier('Villes', 'app_dossier_villes', 10);
        $villeLocations = [];
        $priorite = 0;

        foreach (DemoData::VILLES as $cle => $v) {
            $struct = $this->contentService->newContentCreateStruct($villeType, self::LANG);
            $struct->setField('nom', $v['nom']);
            $struct->setField('accroche', $v['accroche']);
            $struct->setField('description', $v['description']);
            $struct->setField('image', $this->image($v['photo'], $v['nom']));
            $struct->setField('position', new MapValue(['latitude' => $v['lat'], 'longitude' => $v['lng'], 'address' => $v['nom'] . ', Maroc']));
            $ls = $this->locationService->newLocationCreateStruct($villes->id);
            $ls->priority = $priorite += 10;
            $content = $this->contentService->publishVersion($this->contentService->createContent($struct, [$ls])->getVersionInfo());
            $villeLocations[$cle] = $content->contentInfo->mainLocationId;
            $this->io->writeln(sprintf(' • Ville %s', $v['nom']));
        }

        $crees = [];
        $interieurs = DemoData::INTERIEURS;
        $i = 0;
        foreach (DemoData::logements() as $l) {
            $ville = DemoData::VILLES[$l['ville']];
            // Coordonnées légèrement décalées autour du centre-ville (déterministe).
            $lat = $ville['lat'] + (((($i * 37) % 21) - 10) / 600);
            $lng = $ville['lng'] + (((($i * 53) % 21) - 10) / 600);

            $struct = $this->contentService->newContentCreateStruct($logementType, self::LANG);
            $struct->setField('titre', $l['titre']);
            $struct->setField('type_logement', new SelectionValue([$l['type']]));
            $struct->setField('resume', $l['resume']);
            $struct->setField('description', $this->richText($l['description']));
            $struct->setField('prix_nuit', (float) $l['prix']);
            $struct->setField('frais_menage', (float) $l['menage']);
            $struct->setField('capacite', $l['capacite']);
            $struct->setField('chambres', $l['chambres']);
            $struct->setField('lits', $l['lits']);
            $struct->setField('salles_de_bain', $l['sdb']);
            $struct->setField('superficie', $l['superficie']);
            $struct->setField('quartier', $l['quartier']);
            $struct->setField('position', new MapValue(['latitude' => $lat, 'longitude' => $lng, 'address' => $l['quartier'] . ', ' . $ville['nom']]));
            $struct->setField('equipements', new SelectionValue($l['equipements']));
            $struct->setField('photo_1', $this->image($l['photo'], $l['titre']));
            for ($p = 2; $p <= 5; ++$p) {
                $struct->setField('photo_' . $p, $this->image($interieurs[($i * 4 + $p) % count($interieurs)], $l['titre'] . ' – photo ' . $p));
            }
            $struct->setField('hote_nom', DemoData::HOTES[$i % count(DemoData::HOTES)]);
            $struct->setField('hote_depuis', 2016 + ($i % 9));
            $struct->setField('coup_de_coeur', new CheckboxValue($l['coeur']));
            $struct->setField('reservation_instantanee', new CheckboxValue($l['instant']));
            $struct->setField('annulation', new SelectionValue([$l['annulation']]));
            $struct->setField('regles', "Arrivée à partir de 15h00, départ avant 11h00.\nNon-fumeur à l'intérieur.\nPas de fêtes ni d'événements.\nMerci de respecter le calme du voisinage après 22h00.");

            $ls = $this->locationService->newLocationCreateStruct($villeLocations[$l['ville']]);
            $content = $this->contentService->publishVersion($this->contentService->createContent($struct, [$ls])->getVersionInfo());

            $crees[] = [
                'id' => $content->id, 'titre' => $l['titre'], 'ville' => $ville['nom'], 'prix' => (float) $l['prix'],
                'menage' => (float) $l['menage'], 'capacite' => $l['capacite'], 'instant' => $l['instant'],
            ];
            $this->io->writeln(sprintf('   – %s', $l['titre']));
            ++$i;
        }

        return $crees;
    }

    private function creerArticles(): void
    {
        $blog = $this->locationService->loadLocationByRemoteId('app_dossier_blog');
        $type = $this->contentTypeService->loadContentTypeByIdentifier('actualite');
        $articles = [
            ['Week-end à Marrakech : notre guide en 48 heures', '1597212618440-806262de4f6b', [
                'Jour 1 : flânez dans les souks le matin, déjeunez sur une terrasse face à la Koutoubia puis visitez le palais Bahia. Le soir, laissez-vous emporter par l\'ambiance de Jemaa el-Fna.',
                'Jour 2 : promenade matinale au jardin Majorelle, après-midi détente au hammam, et dîner dans un restaurant de Guéliz.',
                'Où dormir ? Un riad dans la médina pour l\'authenticité, ou une villa dans la Palmeraie pour le calme et la piscine.',
            ]],
            ['Chefchaouen, la ville bleue : quand partir et que faire ?', '1569383746724-6f1b882b8f46', [
                'Le printemps (mars à mai) et l\'automne sont les meilleures saisons : températures douces et lumière idéale pour les photos.',
                'Ne manquez pas la mosquée espagnole au coucher du soleil, la randonnée vers les cascades d\'Akchour et les ateliers de tissage de la médina.',
            ]],
            ['Surf et soleil : 5 raisons de choisir Agadir cet hiver', '1507525428034-b723cf961d3e', [
                'Plus de 300 jours de soleil par an, des températures douces même en janvier, et des vagues de classe mondiale à Taghazout et Anchor Point.',
                'Agadir, c\'est aussi la marina, le souk El Had, la kasbah et de superbes villas avec piscine à des prix accessibles hors saison.',
            ]],
        ];

        $jour = 3;
        foreach ($articles as [$titre, $photo, $paragraphes]) {
            $struct = $this->contentService->newContentCreateStruct($type, self::LANG);
            $struct->setField('titre', $titre);
            $struct->setField('contenu', $this->richText($paragraphes));
            $struct->setField('image', $this->image($photo, $titre));
            $struct->setField('date_de_publication', new \DateTime(sprintf('-%d days', $jour)));
            $this->contentService->publishVersion(
                $this->contentService->createContent($struct, [$this->locationService->newLocationCreateStruct($blog->id)])->getVersionInfo()
            );
            $jour += 6;
            $this->io->writeln(sprintf(' • Article « %s »', $titre));
        }
    }

    // ------------------------------------------------------------ Utilisateurs

    private function creerGroupeVoyageurs(): UserGroup
    {
        try {
            $content = $this->contentService->loadContentByRemoteId(self::GROUPE_VOYAGEURS_REMOTE_ID);
            $this->io->writeln(' • Groupe « Voyageurs » déjà présent');

            return $this->userService->loadUserGroup($content->id);
        } catch (NotFoundException) {
        }

        $parent = $this->userService->loadUserGroup($this->locationService->loadLocation(self::USERS_LOCATION)->contentId);
        $struct = $this->userService->newUserGroupCreateStruct(self::LANG);
        $struct->setField('name', 'Voyageurs');
        $struct->setField('description', 'Comptes créés depuis le site public (réservations, favoris, avis).');
        $struct->remoteId = self::GROUPE_VOYAGEURS_REMOTE_ID;
        $groupe = $this->userService->createUserGroup($struct, $parent);

        // Le rôle « Anonymous » donne la lecture du contenu et la connexion au site public, sans accès à l'admin.
        $this->roleService->assignRoleToUserGroup($this->roleService->loadRoleByIdentifier('Anonymous'), $groupe);
        $this->io->writeln(' • Groupe « Voyageurs » créé (rôle Anonymous : lecture + connexion au site)');

        return $groupe;
    }

    private function creerVoyageurDemo(UserGroup $groupe): \Ibexa\Contracts\Core\Repository\Values\User\User
    {
        try {
            return $this->userService->loadUserByLogin(self::DEMO_LOGIN);
        } catch (NotFoundException) {
        }

        $struct = $this->userService->newUserCreateStruct(self::DEMO_LOGIN, 'voyageur@alnassim.test', self::DEMO_PASSWORD, self::LANG);
        $struct->setField('first_name', 'Nour');
        $struct->setField('last_name', 'Démo');
        $struct->enabled = true;
        $user = $this->userService->createUser($struct, [$groupe]);
        $this->io->writeln(sprintf(' • Voyageur de démo : %s / %s', self::DEMO_LOGIN, self::DEMO_PASSWORD));

        return $user;
    }

    /**
     * @param array<int, array{id: int, titre: string, ville: string, prix: float, menage: float, capacite: int, instant: bool}> $logements
     */
    private function creerAvisEtReservations(array $logements, int $userId, string $nom, string $email): void
    {
        $pool = DemoData::avis();
        $nbAvis = 0;
        foreach ($logements as $i => $l) {
            $combien = 2 + ($i * 7) % 5;
            for ($k = 0; $k < $combien; ++$k) {
                [$auteur, $note, $texte] = $pool[($i * 3 + $k * 5) % count($pool)];
                $date = new \DateTimeImmutable(sprintf('-%d days', 10 + ($i * 11 + $k * 23) % 300));
                $this->em->persist(new Avis($l['id'], $auteur, $note, $texte, null, $date));
                ++$nbAvis;
            }
        }

        // Quelques réservations pour illustrer le calendrier et l'écran d'administration.
        $plans = [
            [0, '+12 days', 4, 2, Reservation::STATUT_CONFIRMEE],
            [4, '+20 days', 3, 2, Reservation::STATUT_EN_ATTENTE],
            [1, '+35 days', 7, 6, Reservation::STATUT_EN_ATTENTE],
            [12, '-40 days', 3, 2, Reservation::STATUT_CONFIRMEE],
            [8, '+5 days', 5, 4, Reservation::STATUT_ANNULEE],
        ];
        foreach ($plans as [$idx, $debut, $nuits, $voyageurs, $statut]) {
            $l = $logements[$idx];
            $arrivee = new \DateTimeImmutable($debut . ' midnight');
            $prix = $this->tarifs->calculer($l['prix'], $l['menage'], $nuits);
            $r = (new Reservation())
                ->setLogementId($l['id'])->setLogementTitre($l['titre'])->setVille($l['ville'])
                ->setUserId($userId)->setVoyageurNom($nom)->setVoyageurEmail($email)->setTelephone('06 00 00 00 00')
                ->setDateArrivee($arrivee)->setDateDepart($arrivee->modify(sprintf('+%d days', $nuits)))
                ->setVoyageurs($voyageurs)->setNuits($nuits)
                ->setPrixNuit($prix['prixNuit'])->setFraisMenage($prix['menage'])->setFraisService($prix['service'])->setTotal($prix['total'])
                ->setStatut($statut);
            $this->em->persist($r);
        }
        $this->em->flush();
        $this->io->writeln(sprintf(' • %d avis et %d réservations créés', $nbAvis, count($plans)));
    }

    // ---------------------------------------------------------------- Outils

    /** @return Location[] */
    private function chercher(string $typeIdentifier): array
    {
        $query = new LocationQuery(['filter' => new Criterion\ContentTypeIdentifier($typeIdentifier), 'limit' => 500]);

        return array_map(static fn ($h) => $h->valueObject, $this->searchService->findLocations($query)->searchHits);
    }

    private function image(string $photoId, string $alt): ImageValue
    {
        if (!is_dir($this->photoDir)) {
            mkdir($this->photoDir, 0775, true);
        }
        $path = $this->photoDir . '/' . $photoId . '.jpg';
        if (!is_file($path) || filesize($path) < 1000) {
            $data = @file_get_contents(sprintf(DemoData::PHOTO_URL, $photoId));
            if ($data === false) {
                throw new \RuntimeException(sprintf('Téléchargement impossible de la photo %s (connexion internet requise).', $photoId));
            }
            file_put_contents($path, $data);
        }

        return new ImageValue([
            'inputUri' => $path,
            'fileName' => $photoId . '.jpg',
            'fileSize' => filesize($path),
            'alternativeText' => $alt,
        ]);
    }

    /** @param string[] $paragraphes */
    private function richText(array $paragraphes): string
    {
        $paras = implode('', array_map(
            static fn (string $p) => '<para>' . htmlspecialchars($p, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</para>',
            $paragraphes
        ));

        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<section xmlns="http://docbook.org/ns/docbook" xmlns:xlink="http://www.w3.org/1999/xlink"'
            . ' xmlns:ezxhtml="http://ibexa.co/xmlns/dxp/docbook/xhtml" xmlns:ezcustom="http://ibexa.co/xmlns/dxp/docbook/custom"'
            . ' version="5.0-variant ezpublish-1.0">' . $paras . '</section>';
    }
}
