<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Leçons : rattachement à un module, activation, diffusion programmée (drip), commentaires
 * et quiz. Les leçons existantes sont rangées dans un module « Contenu de la formation »
 * créé pour chaque formation qui en a — rien ne disparaît côté apprenant.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->foreignId('formation_module_id')->nullable()->after('formation_id')
                ->constrained('formation_modules')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('position');
            // Nombre de jours après l'inscription avant que la leçon s'ouvre (null = tout de suite).
            $table->unsignedSmallInteger('drip_days')->nullable()->after('is_active');
            $table->boolean('comments_enabled')->default(false)->after('drip_days');
            // [{question, explanation?, options: [{text, is_correct}]}]
            $table->json('quiz_questions')->nullable()->after('comments_enabled');
            $table->unsignedTinyInteger('quiz_pass_percent')->default(70)->after('quiz_questions');
        });

        $now = now();
        $formationIds = DB::table('lessons')->distinct()->pluck('formation_id');

        foreach ($formationIds as $formationId) {
            $moduleId = DB::table('formation_modules')->insertGetId([
                'formation_id' => $formationId,
                'title' => 'Contenu de la formation',
                'position' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('lessons')->where('formation_id', $formationId)->update(['formation_module_id' => $moduleId]);
        }
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropConstrainedForeignId('formation_module_id');
            $table->dropColumn(['is_active', 'drip_days', 'comments_enabled', 'quiz_questions', 'quiz_pass_percent']);
        });
    }
};
