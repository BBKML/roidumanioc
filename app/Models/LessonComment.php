<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Commentaire sous une leçon. `parent_id` = réponse (en pratique, celle de l'équipe).
 * Modération : masquage seulement (`hidden_at`), jamais d'édition du texte d'un apprenant.
 */
class LessonComment extends Model
{
    public const MAX_LENGTH = 2000;

    protected $fillable = ['lesson_id', 'user_id', 'parent_id', 'body'];

    protected function casts(): array
    {
        return ['hidden_at' => 'datetime'];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->oldest();
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereNull('hidden_at');
    }

    /** Commentaires d'apprenants, hors réponses, encore sans réponse de l'équipe. */
    public function scopeAwaitingReply(Builder $query): Builder
    {
        return $query->whereNull('parent_id')
            ->whereNull('hidden_at')
            ->whereHas('user', fn (Builder $q) => $q->where('role', '!=', 'admin'))
            ->whereDoesntHave('replies');
    }

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    public function isFromStaff(): bool
    {
        return (bool) $this->user?->isAdmin();
    }

    public function hide(User $admin): bool
    {
        if ($this->isHidden()) {
            return false;
        }

        $this->forceFill(['hidden_at' => now(), 'hidden_by' => $admin->id])->save();

        return true;
    }

    public function unhide(): bool
    {
        if (! $this->isHidden()) {
            return false;
        }

        $this->forceFill(['hidden_at' => null, 'hidden_by' => null])->save();

        return true;
    }
}
