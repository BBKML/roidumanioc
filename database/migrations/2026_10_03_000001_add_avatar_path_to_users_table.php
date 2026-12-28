<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Photo de profil facultative, éditable depuis « Mon compte » (App\Livewire\Account\
 * Settings) — remplace la photo générique du bandeau d'accueil du tableau de bord
 * (resources/views/livewire/learner/dashboard.blade.php) quand elle est renseignée.
 * Même convention d'upload que ProducerProfile::logo_path (disque public).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable()->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar_path');
        });
    }
};
