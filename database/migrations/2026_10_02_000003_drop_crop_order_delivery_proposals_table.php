<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Négociation des frais de livraison ligne par ligne, retirée du parcours simplifié (§7) —
 * le producteur soumet désormais un seul prix + des frais de livraison, visibles
 * immédiatement de l'acheteur (App\Models\CropOrder::submitPriceProposal()), sans historique
 * de contre-propositions à conserver.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('crop_order_delivery_proposals');
    }

    public function down(): void
    {
        Schema::create('crop_order_delivery_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crop_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('proposed_by')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->text('note')->nullable();
            $table->string('status', 20)->default('en_attente')->index();
            $table->timestamps();

            $table->index(['crop_order_id', 'status']);
        });
    }
};
