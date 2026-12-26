<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Module d'une formation (Formation > Modules > Leçons, façon systeme.io). Désactiver un
 * module masque toutes ses leçons aux apprenants sans rien supprimer.
 */
class FormationModule extends Model
{
    protected $fillable = ['formation_id', 'title', 'description', 'position', 'is_active'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Passe par chaque modèle Lesson pour que ses fichiers (vidéo, ressources) soient effacés.
        static::deleting(function (FormationModule $module) {
            $module->lessons()->get()->each->delete();
        });
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('position');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
