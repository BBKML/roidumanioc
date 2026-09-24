<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Étend les évaluations (§16/§21) au parcours de commande directe CropOrder, en plus de
 * Collaboration (négociation/devis) — voir App\Models\Review::booted(). Exactement l'une
 * des deux FK doit être renseignée (même garde que ConnectionRequest pour crop_offer_id/
 * buyer_need_id) : `collaboration_id` devient donc nullable symétriquement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('collaboration_id')->nullable()->change();
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('crop_order_id')->nullable()->after('collaboration_id')->constrained()->cascadeOnDelete();
            $table->unique(['crop_order_id', 'rater_id']);
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropUnique(['reviews_crop_order_id_rater_id_unique']);
            $table->dropConstrainedForeignId('crop_order_id');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('collaboration_id')->nullable(false)->change();
        });
    }
};
