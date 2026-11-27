<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Calcul du prix d'un séjour. Le même barème est reproduit côté navigateur
 * (public/js/app.js) pour l'aperçu instantané ; le serveur reste la référence.
 */
final class TarifCalculator
{
    public const TAUX_SERVICE = 0.10;
    public const REDUCTION_SEMAINE = 0.10; // à partir de 7 nuits
    public const REDUCTION_MOIS = 0.20;    // à partir de 28 nuits
    public const NUITS_MAX = 60;

    /**
     * @return array{nuits: int, prixNuit: float, sousTotal: float, reduction: float, tauxReduction: float, menage: float, service: float, total: float}
     */
    public function calculer(float $prixNuit, float $fraisMenage, int $nuits): array
    {
        $sousTotal = $prixNuit * $nuits;
        $taux = $nuits >= 28 ? self::REDUCTION_MOIS : ($nuits >= 7 ? self::REDUCTION_SEMAINE : 0.0);
        $reduction = round($sousTotal * $taux, 2);
        $service = round(($sousTotal - $reduction) * self::TAUX_SERVICE, 2);
        $total = round($sousTotal - $reduction + $fraisMenage + $service, 2);

        return [
            'nuits' => $nuits,
            'prixNuit' => $prixNuit,
            'sousTotal' => $sousTotal,
            'reduction' => $reduction,
            'tauxReduction' => $taux,
            'menage' => $fraisMenage,
            'service' => $service,
            'total' => $total,
        ];
    }
}
