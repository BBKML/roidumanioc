<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Parcours de mise en relation simplifié (Demande → Discussion → Accord → Reçu) : une
 * collaboration n'a plus que `en_cours` (accord conclu), `terminee` (reçu), `annulee` et
 * `litige`. Les étapes de paiement déclaré/confirmé et de livraison sont retirées — paiement
 * et livraison se règlent directement entre les deux parties.
 *
 * Remappe les valeurs retirées (sans quoi l'enum PHP planterait à la lecture) :
 * paiement_declare / paiement_confirme / livraison_en_cours → en_cours (l'acheteur n'a pas
 * encore confirmé la réception) ; livraison_confirmee → terminee. Les tables
 * `collaboration_payments` / `collaboration_deliveries` sont conservées telles quelles, en
 * archive. `down()` sans retour : l'étape exacte d'avant n'est plus connue.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('collaborations')
            ->whereIn('status', ['paiement_declare', 'paiement_confirme', 'livraison_en_cours'])
            ->update(['status' => 'en_cours']);

        DB::table('collaborations')
            ->where('status', 'livraison_confirmee')
            ->update(['status' => 'terminee', 'completed_at' => DB::raw('COALESCE(completed_at, updated_at)')]);
    }

    public function down(): void
    {
        // Volontairement sans retour (même doctrine que remap_removed_crop_order_statuses).
    }
};
