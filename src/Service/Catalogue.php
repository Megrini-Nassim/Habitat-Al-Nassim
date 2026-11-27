<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Listes de référence partagées entre les types de contenu, la recherche et les templates.
 * Les index correspondent aux options des champs "selection" d'Ibexa : ne pas les réordonner.
 */
final class Catalogue
{
    public const TYPES = [
        0 => 'Appartement',
        1 => 'Villa',
        2 => 'Riad',
        3 => 'Maison',
        4 => 'Studio',
    ];

    public const TYPES_ICONES = [
        0 => 'bi-building',
        1 => 'bi-house-heart',
        2 => 'bi-flower1',
        3 => 'bi-house-door',
        4 => 'bi-door-open',
    ];

    public const EQUIPEMENTS = [
        0 => 'Wifi',
        1 => 'Climatisation',
        2 => 'Piscine',
        3 => 'Parking gratuit',
        4 => 'Cuisine équipée',
        5 => 'Lave-linge',
        6 => 'Télévision',
        7 => 'Terrasse',
        8 => 'Jardin',
        9 => 'Vue mer',
        10 => 'Petit-déjeuner inclus',
        11 => 'Espace de travail',
        12 => 'Animaux acceptés',
        13 => 'Hammam',
        14 => 'Barbecue',
        15 => 'Ascenseur',
    ];

    public const EQUIPEMENTS_ICONES = [
        0 => 'bi-wifi',
        1 => 'bi-snow',
        2 => 'bi-water',
        3 => 'bi-p-square',
        4 => 'bi-egg-fried',
        5 => 'bi-basket',
        6 => 'bi-tv',
        7 => 'bi-brightness-high',
        8 => 'bi-tree',
        9 => 'bi-tsunami',
        10 => 'bi-cup-hot',
        11 => 'bi-laptop',
        12 => 'bi-heart',
        13 => 'bi-droplet-half',
        14 => 'bi-fire',
        15 => 'bi-arrow-down-up',
    ];

    public const ANNULATIONS = [
        0 => 'Flexible',
        1 => 'Modérée',
        2 => 'Stricte',
    ];

    public const ANNULATIONS_DETAILS = [
        0 => 'Annulation gratuite jusqu\'à 24 h avant l\'arrivée.',
        1 => 'Annulation gratuite jusqu\'à 5 jours avant l\'arrivée.',
        2 => 'Remboursement de 50 % jusqu\'à 7 jours avant l\'arrivée.',
    ];

    public const TRIS = [
        'pertinence' => 'Recommandés',
        'prix_asc' => 'Prix croissant',
        'prix_desc' => 'Prix décroissant',
        'note' => 'Mieux notés',
        'capacite' => 'Plus spacieux',
    ];
}
