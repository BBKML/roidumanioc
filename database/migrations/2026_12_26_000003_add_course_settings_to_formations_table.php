<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Réglages de cours façon systeme.io : page de vente enrichie (sous-titre, objectifs,
 * formateur, FAQ) et options de parcours (titres de modules, accès séquentiel, certificat).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('formations', function (Blueprint $table) {
            $table->string('subtitle', 255)->nullable()->after('title');
            $table->json('learning_outcomes')->nullable()->after('description');
            $table->json('faq')->nullable()->after('learning_outcomes');
            $table->string('instructor_name', 120)->nullable()->after('faq');
            $table->string('instructor_title', 160)->nullable()->after('instructor_name');
            $table->text('instructor_bio')->nullable()->after('instructor_title');
            $table->string('instructor_avatar_path')->nullable()->after('instructor_bio');
            $table->boolean('show_module_titles')->default(true)->after('position');
            $table->boolean('sequential_access')->default(false)->after('show_module_titles');
            $table->boolean('certificate_enabled')->default(false)->after('sequential_access');
        });
    }

    public function down(): void
    {
        Schema::table('formations', function (Blueprint $table) {
            $table->dropColumn([
                'subtitle', 'learning_outcomes', 'faq', 'instructor_name', 'instructor_title',
                'instructor_bio', 'instructor_avatar_path', 'show_module_titles',
                'sequential_access', 'certificate_enabled',
            ]);
        });
    }
};
