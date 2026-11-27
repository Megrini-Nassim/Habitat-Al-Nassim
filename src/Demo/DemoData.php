<?php

declare(strict_types=1);

namespace App\Demo;

/**
 * Jeu de données de démonstration (villes, logements, avis).
 * Photos : Unsplash (licence Unsplash, usage libre), téléchargées à l'installation.
 *
 * Index des types : 0 Appartement, 1 Villa, 2 Riad, 3 Maison, 4 Studio
 * Index des équipements : voir App\Service\Catalogue::EQUIPEMENTS
 */
final class DemoData
{
    public const PHOTO_URL = 'https://images.unsplash.com/photo-%s?w=1600&h=1067&q=80&fm=jpg&fit=crop';

    /** Photos d'intérieur utilisées pour compléter les galeries. */
    public const INTERIEURS = [
        '1600210492486-724fe5c67fb0', '1484154218962-a197022b5858', '1540518614846-7eded433c457',
        '1502672260266-1c1ef2d93688', '1505691938895-1758d7feb511', '1582719478250-c89cae4dc85b',
        '1493809842364-78817add7ffb', '1595526114035-0d45ed16cfbf', '1556909114-f6e7ad7d3136',
        '1600607687939-ce8a6c25118c', '1631049307264-da0ec9d70304', '1586023492125-27b2c045efd7',
        '1560448204-e02f11c3d0e2', '1618221195710-dd6b41faaea6', '1590490360182-c33d57733427',
        '1501183638710-841dd1904471', '1503174971373-b1f69850bded', '1555041469-a586c61ea9bc',
        '1522708323590-d24dbb6b0267',
    ];

    public const VILLES = [
        'marrakech' => [
            'nom' => 'Marrakech', 'accroche' => 'La ville ocre, entre riads et palmeraie',
            'photo' => '1597212618440-806262de4f6b', 'lat' => 31.6295, 'lng' => -7.9811,
            'description' => "Marrakech envoûte dès les premiers pas : la place Jemaa el-Fna et ses conteurs, les souks parfumés, les jardins Majorelle et la silhouette de la Koutoubia face à l'Atlas enneigé.\n\nSéjournez dans un riad au cœur de la médina pour l'authenticité, ou dans une villa de la Palmeraie pour le calme et la piscine.",
        ],
        'casablanca' => [
            'nom' => 'Casablanca', 'accroche' => 'Capitale économique ouverte sur l\'Atlantique',
            'photo' => '1577147443647-81856d5151af', 'lat' => 33.5731, 'lng' => -7.5898,
            'description' => "Casablanca vit à un rythme unique : la majestueuse mosquée Hassan II posée sur l'océan, la corniche d'Aïn Diab, l'architecture Art déco du centre et les quartiers animés du Maârif.\n\nIdéale pour un séjour d'affaires ou un week-end en bord de mer.",
        ],
        'agadir' => [
            'nom' => 'Agadir', 'accroche' => 'Soleil toute l\'année et plages infinies',
            'photo' => '1507525428034-b723cf961d3e', 'lat' => 30.4278, 'lng' => -9.5981,
            'description' => "Avec plus de 300 jours de soleil par an, Agadir est la station balnéaire préférée des familles. Sa grande baie, sa marina et ses spots de surf à Taghazout et Tamraght en font une destination idéale toute l'année.",
        ],
        'chefchaouen' => [
            'nom' => 'Chefchaouen', 'accroche' => 'La perle bleue du Rif',
            'photo' => '1569383746724-6f1b882b8f46', 'lat' => 35.1688, 'lng' => -5.2636,
            'description' => "Nichée dans les montagnes du Rif, Chefchaouen séduit par ses ruelles peintes en bleu, son atmosphère paisible et ses randonnées vers la cascade d'Akchour. Un havre de calme pour se ressourcer.",
        ],
        'fes' => [
            'nom' => 'Fès', 'accroche' => 'Capitale spirituelle et plus grande médina du monde',
            'photo' => '1528657249085-c569d3c869e4', 'lat' => 34.0181, 'lng' => -5.0078,
            'description' => "Fès el-Bali, classée au patrimoine mondial de l'UNESCO, est un labyrinthe vivant de 9 000 ruelles : tanneries Chouara, médersas sculptées, artisans du cuivre et du cuir. Dormir dans un riad de la médina est une expérience inoubliable.",
        ],
        'ouarzazate' => [
            'nom' => 'Ouarzazate', 'accroche' => 'La porte du désert et des kasbahs',
            'photo' => '1489749798305-4fea3ae63d43', 'lat' => 30.9189, 'lng' => -6.8934,
            'description' => "Surnommée le « Hollywood de l'Afrique », Ouarzazate est le point de départ idéal vers la vallée du Drâa, les gorges du Dadès et le ksar d'Aït-Ben-Haddou. Paysages grandioses et nuits étoilées garantis.",
        ],
    ];

    public const HOTES = ['Yasmine', 'Karim', 'Salma', 'Omar', 'Nadia', 'Youssef', 'Imane', 'Hicham', 'Leila', 'Mehdi'];

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function logements(): array
    {
        return [
            // ---------------- Marrakech
            ['ville' => 'marrakech', 'titre' => 'Riad Dar Yasmine au cœur de la médina', 'type' => 2, 'prix' => 1200, 'menage' => 200,
                'capacite' => 6, 'chambres' => 3, 'lits' => 4, 'sdb' => 3, 'superficie' => 180, 'quartier' => 'Médina – Bab Doukkala',
                'equipements' => [0, 1, 2, 4, 7, 10, 13], 'photo' => '1539020140153-e479b8c22e70', 'coeur' => true, 'instant' => true, 'annulation' => 1,
                'resume' => 'Riad traditionnel avec patio, bassin et terrasse panoramique, à 5 minutes à pied de Jemaa el-Fna.',
                'description' => [
                    'Poussez la lourde porte en cèdre et laissez le tumulte de la médina derrière vous. Le riad s\'organise autour d\'un patio orné de zellige, d\'un bassin rafraîchissant et d\'orangers.',
                    'Les trois suites, décorées par des artisans locaux, disposent chacune de leur salle de bain en tadelakt. Le petit-déjeuner marocain est servi chaque matin sur la terrasse avec vue sur l\'Atlas.',
                    'Notre équipe peut organiser vos transferts, un dîner traditionnel ou une séance au hammam privé du riad.',
                ]],
            ['ville' => 'marrakech', 'titre' => 'Villa Palmeraie avec piscine privée', 'type' => 1, 'prix' => 3500, 'menage' => 500,
                'capacite' => 10, 'chambres' => 5, 'lits' => 6, 'sdb' => 5, 'superficie' => 450, 'quartier' => 'La Palmeraie',
                'equipements' => [0, 1, 2, 3, 4, 5, 6, 7, 8, 14], 'photo' => '1613490493576-7fde63acd811', 'coeur' => true, 'instant' => false, 'annulation' => 2,
                'resume' => 'Villa contemporaine de 450 m² sur un hectare de jardin, piscine chauffée de 14 m, idéale pour les familles et les groupes.',
                'description' => [
                    'Au calme absolu de la Palmeraie, à 15 minutes de la médina, cette villa d\'architecte offre de vastes volumes baignés de lumière et un jardin luxuriant planté de palmiers et d\'oliviers.',
                    'La piscine chauffée, le pool-house et l\'espace barbecue invitent à la détente. Cuisine entièrement équipée, cinq suites climatisées et un grand salon ouvert sur la terrasse.',
                ]],
            ['ville' => 'marrakech', 'titre' => 'Appartement design à Guéliz', 'type' => 0, 'prix' => 650, 'menage' => 120,
                'capacite' => 4, 'chambres' => 2, 'lits' => 2, 'sdb' => 1, 'superficie' => 85, 'quartier' => 'Guéliz',
                'equipements' => [0, 1, 4, 5, 6, 11, 15], 'photo' => '1600210492486-724fe5c67fb0', 'coeur' => false, 'instant' => true, 'annulation' => 0,
                'resume' => 'Appartement lumineux et moderne au cœur du quartier branché de Guéliz, proche des cafés et des galeries.',
                'description' => [
                    'Situé dans une résidence récente avec ascenseur, l\'appartement allie confort moderne et touches de décoration marocaine.',
                    'Le jardin Majorelle et l\'avenue Mohammed V sont accessibles à pied. Wifi fibre et espace de travail pour les voyageurs en télétravail.',
                ]],
            ['ville' => 'marrakech', 'titre' => 'Studio cosy à l\'Hivernage', 'type' => 4, 'prix' => 420, 'menage' => 80,
                'capacite' => 2, 'chambres' => 1, 'lits' => 1, 'sdb' => 1, 'superficie' => 38, 'quartier' => 'Hivernage',
                'equipements' => [0, 1, 2, 4, 6], 'photo' => '1522708323590-d24dbb6b0267', 'coeur' => false, 'instant' => true, 'annulation' => 0,
                'resume' => 'Studio douillet avec accès à la piscine de la résidence, parfait pour une escapade en amoureux.',
                'description' => [
                    'Dans le quartier chic de l\'Hivernage, ce studio entièrement rénové offre tout le confort pour un séjour à deux.',
                    'La résidence sécurisée dispose d\'une piscine et d\'un jardin. Restaurants et casinos à deux pas.',
                ]],
            // ---------------- Casablanca
            ['ville' => 'casablanca', 'titre' => 'Appartement vue mer à Aïn Diab', 'type' => 0, 'prix' => 950, 'menage' => 150,
                'capacite' => 4, 'chambres' => 2, 'lits' => 3, 'sdb' => 2, 'superficie' => 110, 'quartier' => 'Aïn Diab – Corniche',
                'equipements' => [0, 1, 2, 3, 4, 5, 6, 9, 15], 'photo' => '1584132967334-10e028bd69f7', 'coeur' => true, 'instant' => true, 'annulation' => 1,
                'resume' => 'Grand appartement face à l\'océan avec terrasse, piscine de résidence et accès direct à la corniche.',
                'description' => [
                    'Réveillez-vous face à l\'Atlantique dans cet appartement haut de gamme de la corniche d\'Aïn Diab.',
                    'Plages, restaurants et Morocco Mall sont à quelques minutes. La mosquée Hassan II est à 10 minutes en voiture.',
                ]],
            ['ville' => 'casablanca', 'titre' => 'Loft moderne au Maârif', 'type' => 0, 'prix' => 700, 'menage' => 120,
                'capacite' => 3, 'chambres' => 1, 'lits' => 2, 'sdb' => 1, 'superficie' => 75, 'quartier' => 'Maârif',
                'equipements' => [0, 1, 4, 5, 6, 11, 15], 'photo' => '1600607687939-ce8a6c25118c', 'coeur' => false, 'instant' => true, 'annulation' => 0,
                'resume' => 'Loft au design épuré dans le quartier le plus vivant de Casablanca, idéal pour les voyages d\'affaires.',
                'description' => [
                    'Grand séjour ouvert, cuisine américaine et chambre en mezzanine : ce loft a été pensé pour le confort des voyageurs exigeants.',
                    'Boutiques, restaurants et tramway au pied de l\'immeuble.',
                ]],
            ['ville' => 'casablanca', 'titre' => 'Villa familiale à Anfa', 'type' => 1, 'prix' => 2800, 'menage' => 400,
                'capacite' => 8, 'chambres' => 4, 'lits' => 5, 'sdb' => 4, 'superficie' => 380, 'quartier' => 'Anfa',
                'equipements' => [0, 1, 2, 3, 4, 5, 6, 7, 8, 14], 'photo' => '1580587771525-78b9dba3b914', 'coeur' => false, 'instant' => false, 'annulation' => 2,
                'resume' => 'Villa élégante avec piscine et jardin dans le quartier résidentiel le plus prisé de la ville.',
                'description' => [
                    'Cette villa contemporaine offre quatre suites, un vaste salon et une cuisine équipée ouverte sur le jardin et la piscine.',
                    'Le quartier d\'Anfa, calme et verdoyant, est à 5 minutes de la corniche.',
                ]],
            ['ville' => 'casablanca', 'titre' => 'Studio centre-ville proche Twin Center', 'type' => 4, 'prix' => 380, 'menage' => 70,
                'capacite' => 2, 'chambres' => 1, 'lits' => 1, 'sdb' => 1, 'superficie' => 35, 'quartier' => 'Centre-ville',
                'equipements' => [0, 1, 4, 6, 11, 15], 'photo' => '1586023492125-27b2c045efd7', 'coeur' => false, 'instant' => true, 'annulation' => 0,
                'resume' => 'Studio fonctionnel et lumineux, à deux pas du Twin Center et du tramway.',
                'description' => [
                    'Parfait pour un court séjour professionnel : lit double confortable, bureau, wifi rapide et kitchenette.',
                ]],
            // ---------------- Agadir
            ['ville' => 'agadir', 'titre' => 'Villa face à l\'océan à Taghazout Bay', 'type' => 1, 'prix' => 2600, 'menage' => 400,
                'capacite' => 8, 'chambres' => 4, 'lits' => 5, 'sdb' => 3, 'superficie' => 300, 'quartier' => 'Taghazout Bay',
                'equipements' => [0, 1, 2, 3, 4, 5, 6, 7, 9, 14], 'photo' => '1600596542815-ffad4c1539a9', 'coeur' => true, 'instant' => false, 'annulation' => 1,
                'resume' => 'Villa d\'architecte avec piscine à débordement et vue imprenable sur l\'Atlantique.',
                'description' => [
                    'Les couchers de soleil depuis la terrasse sont inoubliables. La villa offre quatre chambres, une piscine à débordement et un accès rapide aux plages de Taghazout.',
                    'Golf, surf et thalasso à proximité.',
                ]],
            ['ville' => 'agadir', 'titre' => 'Appartement en résidence avec piscine à Founty', 'type' => 0, 'prix' => 600, 'menage' => 100,
                'capacite' => 4, 'chambres' => 2, 'lits' => 3, 'sdb' => 1, 'superficie' => 80, 'quartier' => 'Founty',
                'equipements' => [0, 1, 2, 3, 4, 6, 7], 'photo' => '1551882547-ff40c63fe5fa', 'coeur' => false, 'instant' => true, 'annulation' => 0,
                'resume' => 'Appartement familial dans une résidence sécurisée avec grande piscine, à 300 m de la plage.',
                'description' => [
                    'Idéal pour les vacances en famille : deux chambres, une terrasse ensoleillée et une résidence avec piscine et aire de jeux.',
                    'La plage et la promenade sont accessibles à pied.',
                ]],
            ['ville' => 'agadir', 'titre' => 'Bungalow surf à Tamraght', 'type' => 3, 'prix' => 450, 'menage' => 80,
                'capacite' => 3, 'chambres' => 1, 'lits' => 2, 'sdb' => 1, 'superficie' => 50, 'quartier' => 'Tamraght',
                'equipements' => [0, 4, 7, 9, 12], 'photo' => '1566073771259-6a8506099945', 'coeur' => false, 'instant' => true, 'annulation' => 0,
                'resume' => 'Petit bungalow sur les hauteurs du village, vue mer, à 5 minutes des meilleurs spots de surf.',
                'description' => [
                    'Ambiance détendue et décoration bohème : le bungalow parfait pour les surfeurs et les amoureux de la nature.',
                    'Location de planches et cours de surf possibles sur demande.',
                ]],
            ['ville' => 'agadir', 'titre' => 'Penthouse de la Marina', 'type' => 0, 'prix' => 1100, 'menage' => 180,
                'capacite' => 5, 'chambres' => 2, 'lits' => 3, 'sdb' => 2, 'superficie' => 130, 'quartier' => 'Marina',
                'equipements' => [0, 1, 3, 4, 5, 6, 7, 9, 15], 'photo' => '1503174971373-b1f69850bded', 'coeur' => false, 'instant' => false, 'annulation' => 1,
                'resume' => 'Penthouse avec grande terrasse surplombant la marina et la baie d\'Agadir.',
                'description' => [
                    'Dernier étage, vue panoramique sur les bateaux et la baie : un cadre exceptionnel pour vos vacances.',
                    'Restaurants et plage au pied de la résidence.',
                ]],
            // ---------------- Chefchaouen
            ['ville' => 'chefchaouen', 'titre' => 'Dar Azul, maison bleue de la médina', 'type' => 2, 'prix' => 550, 'menage' => 90,
                'capacite' => 4, 'chambres' => 2, 'lits' => 3, 'sdb' => 2, 'superficie' => 95, 'quartier' => 'Médina',
                'equipements' => [0, 4, 7, 10], 'photo' => '1564507004663-b6dfb3c824d5', 'coeur' => true, 'instant' => true, 'annulation' => 0,
                'resume' => 'Maison traditionnelle entièrement bleue avec terrasse sur les toits et vue sur la montagne.',
                'description' => [
                    'Au détour d\'une ruelle bleue, Dar Azul vous accueille dans un décor typique du Rif : patio fleuri, salons marocains et terrasse panoramique.',
                    'La place Outa el-Hammam et la kasbah sont à 3 minutes à pied.',
                ]],
            ['ville' => 'chefchaouen', 'titre' => 'Maison d\'hôtes vue montagne', 'type' => 3, 'prix' => 480, 'menage' => 80,
                'capacite' => 5, 'chambres' => 2, 'lits' => 3, 'sdb' => 1, 'superficie' => 90, 'quartier' => 'Ras El Ma',
                'equipements' => [0, 3, 4, 7, 8, 10, 12], 'photo' => '1505691938895-1758d7feb511', 'coeur' => false, 'instant' => false, 'annulation' => 1,
                'resume' => 'Maison chaleureuse avec jardin au bord de la rivière, point de départ idéal pour les randonnées.',
                'description' => [
                    'Au calme près de la source Ras El Ma, la maison offre un grand jardin et une vue dégagée sur les montagnes.',
                    'Nous vous conseillerons volontiers pour la randonnée vers le pont de Dieu et les cascades d\'Akchour.',
                ]],
            ['ville' => 'chefchaouen', 'titre' => 'Studio romantique près de la Kasbah', 'type' => 4, 'prix' => 300, 'menage' => 50,
                'capacite' => 2, 'chambres' => 1, 'lits' => 1, 'sdb' => 1, 'superficie' => 32, 'quartier' => 'Médina – Kasbah',
                'equipements' => [0, 4, 7], 'photo' => '1595526114035-0d45ed16cfbf', 'coeur' => false, 'instant' => true, 'annulation' => 0,
                'resume' => 'Petit nid douillet pour deux avec terrasse privée, au cœur de la ville bleue.',
                'description' => [
                    'Un studio charmant décoré avec soin, idéal pour une escapade romantique dans la ville bleue.',
                ]],
            // ---------------- Fès
            ['ville' => 'fes', 'titre' => 'Riad Fès el-Bali avec patio andalou', 'type' => 2, 'prix' => 900, 'menage' => 150,
                'capacite' => 6, 'chambres' => 3, 'lits' => 4, 'sdb' => 3, 'superficie' => 200, 'quartier' => 'Fès el-Bali',
                'equipements' => [0, 1, 4, 7, 10, 13], 'photo' => '1590490360182-c33d57733427', 'coeur' => true, 'instant' => false, 'annulation' => 1,
                'resume' => 'Riad du XVIIIe siècle restauré, plafonds en cèdre sculpté, patio andalou et terrasse sur la médina.',
                'description' => [
                    'Ce riad historique a été restauré par des maîtres artisans fassis : zellige, stuc ciselé et bois de cèdre peint.',
                    'Les tanneries Chouara et la médersa Bou Inania sont à quelques minutes. Guide officiel disponible sur demande.',
                ]],
            ['ville' => 'fes', 'titre' => 'Appartement lumineux en Ville Nouvelle', 'type' => 0, 'prix' => 450, 'menage' => 80,
                'capacite' => 4, 'chambres' => 2, 'lits' => 2, 'sdb' => 1, 'superficie' => 90, 'quartier' => 'Ville Nouvelle',
                'equipements' => [0, 1, 3, 4, 5, 6, 15], 'photo' => '1560448204-e02f11c3d0e2', 'coeur' => false, 'instant' => true, 'annulation' => 0,
                'resume' => 'Appartement spacieux et moderne près de l\'avenue Hassan II, gare et commerces à pied.',
                'description' => [
                    'Spacieux, calme et bien équipé : une base idéale pour découvrir Fès en toute autonomie.',
                ]],
            ['ville' => 'fes', 'titre' => 'Villa avec jardin route d\'Imouzzer', 'type' => 1, 'prix' => 1800, 'menage' => 300,
                'capacite' => 8, 'chambres' => 4, 'lits' => 5, 'sdb' => 3, 'superficie' => 320, 'quartier' => 'Route d\'Imouzzer',
                'equipements' => [0, 1, 2, 3, 4, 5, 6, 8, 14], 'photo' => '1600585154340-be6161a56a0c', 'coeur' => false, 'instant' => false, 'annulation' => 2,
                'resume' => 'Villa moderne avec piscine et grand jardin, au calme à 10 minutes du centre.',
                'description' => [
                    'Grand jardin arboré, piscine et barbecue : la villa idéale pour les réunions de famille.',
                ]],
            // ---------------- Ouarzazate
            ['ville' => 'ouarzazate', 'titre' => 'Kasbah familiale avec piscine', 'type' => 3, 'prix' => 1300, 'menage' => 200,
                'capacite' => 8, 'chambres' => 4, 'lits' => 6, 'sdb' => 3, 'superficie' => 260, 'quartier' => 'Tabount',
                'equipements' => [0, 1, 2, 3, 4, 7, 8, 10], 'photo' => '1542314831-068cd1dbfeeb', 'coeur' => true, 'instant' => true, 'annulation' => 1,
                'resume' => 'Kasbah en pisé restaurée avec piscine, terrasse et vue sur les montagnes de l\'Atlas.',
                'description' => [
                    'Construite selon les techniques traditionnelles en terre crue, la kasbah reste fraîche en été et chaleureuse en hiver.',
                    'Départ idéal pour Aït-Ben-Haddou (30 min) et la vallée du Drâa.',
                ]],
            ['ville' => 'ouarzazate', 'titre' => 'Lodge de l\'oasis de Skoura', 'type' => 3, 'prix' => 950, 'menage' => 150,
                'capacite' => 4, 'chambres' => 2, 'lits' => 2, 'sdb' => 2, 'superficie' => 140, 'quartier' => 'Skoura',
                'equipements' => [0, 2, 3, 7, 8, 10, 14], 'photo' => '1564013799919-ab600027ffc6', 'coeur' => false, 'instant' => false, 'annulation' => 1,
                'resume' => 'Lodge écologique au milieu de la palmeraie, piscine et nuits étoilées.',
                'description' => [
                    'Au cœur de l\'oasis de Skoura, le lodge offre une parenthèse de calme absolu entre palmiers et kasbahs.',
                ]],
            ['ville' => 'ouarzazate', 'titre' => 'Appartement proche des studios Atlas', 'type' => 0, 'prix' => 400, 'menage' => 70,
                'capacite' => 4, 'chambres' => 2, 'lits' => 3, 'sdb' => 1, 'superficie' => 70, 'quartier' => 'Centre',
                'equipements' => [0, 1, 3, 4, 6], 'photo' => '1618221195710-dd6b41faaea6', 'coeur' => false, 'instant' => true, 'annulation' => 0,
                'resume' => 'Appartement confortable et climatisé, idéal pour visiter les studios de cinéma et la kasbah Taourirt.',
                'description' => [
                    'Pratique et bien situé, l\'appartement est à 5 minutes des studios Atlas et de la kasbah Taourirt.',
                ]],
        ];
    }

    /** @return array<int, array{0: string, 1: int, 2: string}> [auteur, note, commentaire] */
    public static function avis(): array
    {
        return [
            ['Sophie', 5, 'Séjour parfait ! Le logement est encore plus beau qu\'en photo et l\'hôte est aux petits soins.'],
            ['Mehdi', 5, 'Emplacement idéal, propreté irréprochable. Nous reviendrons sans hésiter.'],
            ['Laura', 4, 'Très bel endroit, calme et bien équipé. Petit bémol sur le wifi un peu lent le soir.'],
            ['Hamza', 5, 'Accueil chaleureux, conseils précieux pour visiter la ville. Je recommande à 100 %.'],
            ['Thomas', 4, 'Logement confortable et conforme à l\'annonce. Check-in simple et rapide.'],
            ['Amina', 5, 'Un vrai coup de cœur ! La décoration est magnifique et le petit-déjeuner délicieux.'],
            ['Julien', 5, 'Superbe expérience en famille, les enfants ont adoré la piscine.'],
            ['Sara', 4, 'Très bon rapport qualité-prix, quartier agréable avec tout à proximité.'],
            ['Rachid', 5, 'Hôte très réactif, logement impeccable. Merci pour tout !'],
            ['Emma', 3, 'Bien situé mais un peu bruyant le week-end. Le reste était très bien.'],
            ['Khadija', 5, 'Magnifique vue et literie très confortable. On s\'y sent comme à la maison.'],
            ['Lucas', 4, 'Endroit charmant, conforme à la description. Parking pratique.'],
        ];
    }
}
