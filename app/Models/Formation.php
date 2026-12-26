<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Enums\FormationAccess;
use App\Enums\FormationStatus;
use App\Models\Concerns\HasResolvableImagePath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Formation extends Model
{
    use HasResolvableImagePath, SoftDeletes;

    protected $fillable = [
        'title', 'subtitle', 'slug', 'category', 'description',
        'price', 'access', 'status', 'image_path', 'duration_label', 'position',
        'learning_outcomes', 'faq', 'instructor_name', 'instructor_title', 'instructor_bio',
        'instructor_avatar_path', 'show_module_titles', 'sequential_access', 'certificate_enabled',
        'access_days',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'position' => 'integer',
            'access' => FormationAccess::class,
            'status' => FormationStatus::class,
            'learning_outcomes' => 'array',
            'faq' => 'array',
            'show_module_titles' => 'boolean',
            'sequential_access' => 'boolean',
            'certificate_enabled' => 'boolean',
            'access_days' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Formation $formation) {
            if (blank($formation->slug)) {
                $formation->slug = Str::slug($formation->title).'-'.Str::random(5);
            }
            $formation->access = $formation->price > 0 ? FormationAccess::Premium : FormationAccess::Gratuit;
        });
    }

    /* ---------------- Relations ---------------- */

    public function modules(): HasMany
    {
        return $this->hasMany(FormationModule::class)->orderBy('position');
    }

    /**
     * Toutes les leçons, dans l'ordre du programme : ordre des modules PUIS ordre de la leçon
     * dans son module (`lessons.position` est une position relative au module).
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)
            ->orderBy(FormationModule::select('position')->whereColumn('formation_modules.id', 'lessons.formation_module_id'))
            ->orderBy('lessons.position');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /* ---------------- Scopes ---------------- */

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', FormationStatus::Publiee);
    }

    /* ---------------- Helpers ---------------- */

    public function isPublished(): bool
    {
        return $this->status === FormationStatus::Publiee;
    }

    public function instructorAvatarUrl(): ?string
    {
        return static::resolveImageUrl($this->instructor_avatar_path);
    }

    /**
     * Fin d'accès d'un accès ouvert à `$start` : `access_days` jours plus tard, ou null
     * (accès à vie) si la formation n'a pas de durée d'accès. Une formation gratuite n'expire
     * jamais (n'importe qui peut s'y réinscrire, une échéance n'aurait aucun sens).
     */
    public function accessExpiry(\DateTimeInterface $start): ?Carbon
    {
        return $this->access_days && ! $this->isFree()
            ? Carbon::instance($start)->addDays($this->access_days)
            : null;
    }

    /**
     * Au moins une leçon active dans un module actif — condition pour publier : un acheteur ne
     * doit jamais payer une formation vide.
     */
    public function hasVisibleLessons(): bool
    {
        return $this->exists && $this->lessons()->visible()->exists();
    }

    /**
     * Ouvre (ou rouvre) l'accès d'un membre à une formation GRATUITE — un seul endroit, utilisé
     * par le catalogue et par le lecteur de cours (ouvrir une formation gratuite = s'y inscrire).
     */
    public function openFreeAccessFor(User $user): Enrollment
    {
        $enrollment = $this->enrollments()->firstOrCreate(
            ['user_id' => $user->id],
            ['status' => EnrollmentStatus::Validee, 'enrolled_at' => now()],
        );

        if (! $enrollment->isActive()) {
            $enrollment->forceFill([
                'status' => EnrollmentStatus::Validee,
                'enrolled_at' => $enrollment->enrolled_at ?? now(),
                'expires_at' => null,
            ])->save();
        }

        return $enrollment;
    }

    public function isFree(): bool
    {
        return $this->price === 0;
    }

    public function enrolledCount(): int
    {
        return $this->enrollments()->where('status', EnrollmentStatus::Validee)->count();
    }

    /**
     * Avancement d'un apprenant : ['done' => int, 'total' => int, 'pct' => int].
     */
    public function progressFor(User $user): array
    {
        // Seules les leçons visibles comptent : une leçon désactivée ne bloque jamais le 100 %.
        $lessonIds = $this->lessons()->visible()->pluck('lessons.id');
        $total = $lessonIds->count();
        $done = $total
            ? LessonProgress::where('user_id', $user->id)->whereIn('lesson_id', $lessonIds)->count()
            : 0;

        return [
            'done' => $done,
            'total' => $total,
            'pct' => $total ? (int) round($done / $total * 100) : 0,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
