<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modules d'une formation (façon systeme.io : Formation > Modules > Leçons). Un module
 * désactivé (`is_active` = false) et toutes ses leçons sont masqués aux apprenants.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formation_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formation_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['formation_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formation_modules');
    }
};
