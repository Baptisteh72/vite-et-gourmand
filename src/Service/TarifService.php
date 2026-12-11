<?php

// =========================================================================
// SERVICE MÉTIER : CALCUL DES TARIFS, REMISES ET FRAIS DE LIVRAISON (CGV)
// =========================================================================
class TarifService
{
    // =====================================================================
    // 1. CALCUL COMPLET D'UNE COMMANDE CÔTÉ SERVEUR
    // =====================================================================
    public function calculerCommande(int $nbPersonnes, int $minPersonnes, float $prixParPersonne, string $ville, float $distanceKm): array
    {
        $sousTotal = $nbPersonnes * $prixParPersonne;

        // Remise automatique de 10 % dès +5 convives au-dessus du minimum requis
        $remiseAppliquee = ($nbPersonnes >= ($minPersonnes + 5)) ? 1 : 0;
        $prixMenuTotal = $remiseAppliquee ? ($sousTotal * 0.90) : $sousTotal;

        // Livraison gratuite sur Bordeaux, sinon forfait 5 € + 0,59 €/km
        if (strtolower(trim($ville)) === 'bordeaux') {
            $distanceRetenue = 0.0;
            $prixLivraison = 0.0;
        } else {
            $distanceRetenue = max(0.0, $distanceKm);
            $prixLivraison = 5.0 + ($distanceRetenue * 0.59);
        }

        return [
            'remise_appliquee' => $remiseAppliquee,
            'prix_menu_total' => round($prixMenuTotal, 2),
            'distance_km' => $distanceRetenue,
            'prix_livraison' => round($prixLivraison, 2),
            'total_ttc' => round($prixMenuTotal + $prixLivraison, 2)
        ];
    }
}