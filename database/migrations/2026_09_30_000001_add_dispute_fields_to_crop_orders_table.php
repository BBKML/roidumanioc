<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Litige sur CropOrder (§14/§25), calqué sur CollaborationStatus::Litige — voir
 * App\Models\CropOrder::markDisputed()/resolveDispute(). `disputed_from_status` retient
 * le statut juste avant le litige pour y revenir exactement à la résolution : CropOrder a
 * plusieurs statuts "actifs" possibles (contrairement à Collaboration, qui n'en a qu'un
 * seul — `en_cours` — d'où l'absence d'une colonne équivalente là-bas).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crop_orders', function (Blueprint $table) {
            $table->string('disputed_from_status', 30)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('crop_orders', function (Blueprint $table) {
            $table->dropColumn('disputed_from_status');
        });
    }
};
