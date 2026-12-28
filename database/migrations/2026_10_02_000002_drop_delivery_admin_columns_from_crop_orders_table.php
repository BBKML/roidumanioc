<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Colonnes retirées avec la validation admin des conditions de livraison et le mode
 * auto-organisé (voir App\Models\CropOrder — simplification du parcours, §7) : plus aucun
 * appelant en code (vérifié par recherche exhaustive avant suppression, cf. session).
 * `disputed_from_status` est volontairement CONSERVÉE (toujours utile à resolveDispute()) ;
 * les valeurs qui pointaient vers un statut retiré ont été remappées par la migration
 * précédente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crop_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('self_arranged_by');
            $table->dropColumn([
                'pending_product_price_total', 'pending_delivery_fee', 'admin_review_note',
                'self_arranged_mode', 'self_arranged_at', 'delivery_assist_requested_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('crop_orders', function (Blueprint $table) {
            $table->unsignedInteger('pending_product_price_total')->nullable()->after('delivery_conditions_note');
            $table->unsignedInteger('pending_delivery_fee')->nullable()->after('pending_product_price_total');
            $table->text('admin_review_note')->nullable()->after('pending_delivery_fee');
            $table->string('self_arranged_mode', 20)->nullable()->after('admin_review_note');
            $table->foreignId('self_arranged_by')->nullable()->after('self_arranged_mode')->constrained('users')->nullOnDelete();
            $table->timestamp('self_arranged_at')->nullable()->after('self_arranged_by');
            $table->timestamp('delivery_assist_requested_at')->nullable()->after('confirmed_at');
        });
    }
};
