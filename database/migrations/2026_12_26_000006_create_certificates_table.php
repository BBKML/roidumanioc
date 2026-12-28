<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Certificats de réussite : délivrés une seule fois par (apprenant, formation), avec un code
 * de vérification public. Nom et titre figés à la délivrance (un renommage ultérieur ne
 * modifie pas un certificat déjà émis).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('formation_id')->constrained()->cascadeOnDelete();
            $table->string('code', 24)->unique();
            $table->string('recipient_name', 160);
            $table->string('formation_title', 200);
            $table->timestamp('issued_at');
            $table->timestamps();

            $table->unique(['user_id', 'formation_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
