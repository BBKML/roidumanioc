<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Champs de fiche produit (reprise fidèle des écrans Stitch « catalogue_produits_b2b » /
 * « détail_produit ») : grade qualité affiché en badge, quantité minimale de commande
 * (MOQ). Purement informationnel — n'affecte aucune règle métier existante (CreateCropOrder
 * continue de valider la quantité demandée indépendamment de ce seuil affiché).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crop_offers', function (Blueprint $table) {
            $table->string('quality_grade')->nullable()->after('variety');
            $table->decimal('min_order_quantity', 10, 2)->nullable()->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('crop_offers', function (Blueprint $table) {
            $table->dropColumn(['quality_grade', 'min_order_quantity']);
        });
    }
};
