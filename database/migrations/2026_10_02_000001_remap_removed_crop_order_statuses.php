<?php

use App\Enums\CropOrderStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Simplification radicale du parcours CropOrder (audit produit : plus de validation admin
 * des conditions de livraison, plus de négociation des frais, plus d'aide livraison/mode
 * auto-organisé — voir App\Enums\CropOrderStatus). Les statuts intermédiaires supprimés
 * (`en_attente_validation_admin`, `negociation_livraison`, `accord_final`, `aide_livraison`,
 * `livraison_en_preparation`, `livraison_en_cours`, `livraison_auto_organisee`) n'existent
 * plus dans l'enum PHP — toute ligne encore dans l'un de ces statuts (ou en litige avec
 * `disputed_from_status` pointant vers l'un d'eux) doit être ramenée à son équivalent le plus
 * proche AVANT que les colonnes qui les accompagnaient ne soient supprimées (migration
 * suivante), sous peine de `ValueError` au premier chargement du modèle.
 *
 * `down()` ne restaure pas les statuts d'origine (perte d'information assumée, comme pour
 * toute migration de données — cf. la même doctrine déjà appliquée ailleurs dans ce projet,
 * ex. 2026_09_13_000002_localize_site_content_data) : un rollback de cette simplification
 * repasserait de toute façon par une nouvelle décision produit, pas par un retour en arrière
 * mécanique.
 */
return new class extends Migration
{
    public function up(): void
    {
        // en_attente_validation_admin -> proposition_envoyee (le prix soumis par le
        // producteur devient directement le prix visible de l'acheteur, la validation admin
        // disparaît).
        DB::table('crop_orders')->where('status', 'en_attente_validation_admin')->get()->each(function ($row) {
            DB::table('crop_orders')->where('id', $row->id)->update([
                'status' => CropOrderStatus::PropositionEnvoyee->value,
                'product_price_total' => $row->pending_product_price_total,
                'delivery_fee_agreed' => $row->pending_delivery_fee,
            ]);
        });

        // negociation_livraison / accord_final -> proposition_envoyee (la négociation ligne
        // par ligne disparaît, l'acheteur retrouve un simple prix à accepter/refuser).
        DB::table('crop_orders')
            ->whereIn('status', ['negociation_livraison', 'accord_final'])
            ->update(['status' => CropOrderStatus::PropositionEnvoyee->value]);

        // aide_livraison / livraison_en_preparation / livraison_en_cours /
        // livraison_auto_organisee -> commande_confirmee (la livraison est déjà confirmée à
        // ce stade, seul son SUIVI applicatif disparaît — producteur et acheteur continuent
        // directement entre eux).
        DB::table('crop_orders')
            ->whereIn('status', [
                'aide_livraison', 'livraison_en_preparation', 'livraison_en_cours', 'livraison_auto_organisee',
            ])
            ->update(['status' => CropOrderStatus::CommandeConfirmee->value]);

        // Un litige pointant vers l'un de ces statuts désormais retirés doit pointer vers son
        // équivalent, pour que resolveDispute() ne tente pas de restaurer une valeur invalide.
        $remap = [
            'en_attente_validation_admin' => CropOrderStatus::PropositionEnvoyee->value,
            'negociation_livraison' => CropOrderStatus::PropositionEnvoyee->value,
            'accord_final' => CropOrderStatus::PropositionEnvoyee->value,
            'aide_livraison' => CropOrderStatus::CommandeConfirmee->value,
            'livraison_en_preparation' => CropOrderStatus::CommandeConfirmee->value,
            'livraison_en_cours' => CropOrderStatus::CommandeConfirmee->value,
            'livraison_auto_organisee' => CropOrderStatus::CommandeConfirmee->value,
        ];

        foreach ($remap as $old => $new) {
            DB::table('crop_orders')->where('disputed_from_status', $old)->update(['disputed_from_status' => $new]);
        }
    }

    public function down(): void
    {
        // Volontairement no-op — voir le docblock ci-dessus.
    }
};
