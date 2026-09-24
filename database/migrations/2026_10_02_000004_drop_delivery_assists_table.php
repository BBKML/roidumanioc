<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * « Aide livraison » retirée du parcours (§7 — audit produit : la livraison est organisée
 * directement entre producteur et acheteur, aucun suivi applicatif ni checklist admin). Seul
 * pouvoir admin restant sur App\Models\CropOrder : markDisputed()/resolveDispute() (litige).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('delivery_assists');
    }

    public function down(): void
    {
        Schema::create('delivery_assists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crop_order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->string('status', 30)->default('demande_aide')->index();
            $table->string('courier_name')->nullable();
            $table->string('courier_contact')->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('requested_at');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });
    }
};
