<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Champs de fiche producteur (reprise fidèle de l'écran Stitch « profil_producteur ») :
 * photo de couverture (bannière du hero, distincte du logo `logo_path`), numéro RCCM
 * (affiché tel quel, jamais vérifié automatiquement — purement déclaratif comme le reste
 * du profil), et `showcase` (JSON) pour les faits mis en avant qui n'ont pas leur propre
 * colonne (certifications listées, gouvernance, corridors logistiques) : contenu
 * strictement DÉCORATIF/informationnel affiché sur la fiche publique, jamais consommé par
 * une règle métier (vérification réelle, paiement, etc.) — même statut que `bio`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('producer_profiles', function (Blueprint $table) {
            $table->string('cover_image_path')->nullable()->after('logo_path');
            $table->string('rccm_number')->nullable()->after('business_name');
            $table->json('showcase')->nullable()->after('capacity_note');
        });
    }

    public function down(): void
    {
        Schema::table('producer_profiles', function (Blueprint $table) {
            $table->dropColumn(['cover_image_path', 'rccm_number', 'showcase']);
        });
    }
};
