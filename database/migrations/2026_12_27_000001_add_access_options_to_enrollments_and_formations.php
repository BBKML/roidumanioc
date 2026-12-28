<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Accès aux formations façon systeme.io :
 * - type d'accès par inscription : progressif (le programme de la formation, avec ses
 *   ouvertures programmées), complet (tout ouvert tout de suite) ou partiel (seulement
 *   certains modules — `module_ids`) ;
 * - durée d'accès : `formations.access_days` (vide = à vie) fixe `enrollments.expires_at`
 *   à l'ouverture de l'accès ; l'admin peut l'ajuster inscription par inscription.
 * Les inscriptions existantes restent en « progressif » sans expiration : rien ne change
 * pour elles.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->string('access_type', 20)->default('progressif')->after('status');
            $table->json('module_ids')->nullable()->after('access_type');
            $table->dateTime('expires_at')->nullable()->after('enrolled_at');
        });

        Schema::table('formations', function (Blueprint $table) {
            $table->unsignedSmallInteger('access_days')->nullable()->after('sequential_access');
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn(['access_type', 'module_ids', 'expires_at']);
        });

        Schema::table('formations', function (Blueprint $table) {
            $table->dropColumn('access_days');
        });
    }
};
