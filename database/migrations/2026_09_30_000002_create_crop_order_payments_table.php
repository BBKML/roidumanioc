<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Déclaration/confirmation de paiement PAIR-À-PAIR sur CropOrder — même structure que
 * collaboration_payments (§12/§18), réutilise App\Enums\CollaborationPaymentStatus (même
 * vocabulaire déclaré/confirmé/contesté, sans sémantique propre à Collaboration). Side
 * channel : contrairement à CollaborationStatus, ne bloque JAMAIS les transitions de
 * livraison du CropOrder — seulement une trace du règlement, plusieurs déclarations
 * possibles (paiements partiels), cf. CropOrder::amountPaid()/amountRemaining().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crop_order_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crop_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('declared_by')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('amount_declared');
            $table->string('method', 60);
            $table->text('note')->nullable();
            $table->timestamp('declared_at');
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('status', 20)->default('declare');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crop_order_payments');
    }
};
