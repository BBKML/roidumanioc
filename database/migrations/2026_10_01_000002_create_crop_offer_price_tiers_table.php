<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Grille tarifaire dégressive (reprise fidèle des écrans Stitch « détail_produit » /
 * « profil_producteur » — paliers "10-49 sacs / 50-199 / 200+" à prix décroissant).
 * Table enfant plutôt que des colonnes répétées à nombre fixe — même raisonnement que
 * crop_offer_photos : le nombre de paliers n'est pas garanti à 3 partout, et une table
 * évite de coder en dur "tier2_min_qty/tier2_price/tier3_..." sur CropOffer lui-même.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crop_offer_price_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crop_offer_id')->constrained()->cascadeOnDelete();
            $table->decimal('min_quantity', 10, 2);
            $table->unsignedInteger('price');
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();

            $table->index(['crop_offer_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crop_offer_price_tiers');
    }
};
