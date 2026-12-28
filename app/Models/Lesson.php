<?php

namespace App\Models;

use App\Enums\LessonType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Lesson extends Model
{
    protected $fillable = [
        'formation_id', 'formation_module_id', 'title', 'type', 'duration_label',
        'video_provider', 'video_url', 'video_disk', 'video_path',
        'content', 'position', 'is_active', 'drip_days', 'comments_enabled',
        'quiz_questions', 'quiz_pass_percent',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'type' => LessonType::class,
            'is_active' => 'boolean',
            'drip_days' => 'integer',
            'comments_enabled' => 'boolean',
            'quiz_questions' => 'array',
            'quiz_pass_percent' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Toute leçon appartient à un module : une leçon créée sans module (ancien écran
        // d'administration, import…) rejoint le dernier module de sa formation.
        static::creating(function (Lesson $lesson) {
            if ($lesson->formation_module_id === null && $lesson->formation_id) {
                $lesson->formation_module_id = FormationModule::where('formation_id', $lesson->formation_id)
                    ->orderByDesc('position')->value('id')
                    ?? FormationModule::create([
                        'formation_id' => $lesson->formation_id,
                        'title' => 'Contenu de la formation',
                        'position' => 1,
                    ])->id;
            }
        });

        // La vidéo téléversée remplacée (ou abandonnée pour une autre source) est effacée du disque.
        static::saving(function (Lesson $lesson) {
            if ($lesson->video_provider !== 'upload') {
                $lesson->video_path = null;
                $lesson->video_disk = null;
            } elseif (filled($lesson->video_path) && blank($lesson->video_disk)) {
                $lesson->video_disk = config('media.video_disk');
            }
        });

        // Effacée APRÈS l'écriture en base : un enregistrement raté ne perd jamais le fichier.
        static::saved(function (Lesson $lesson) {
            $oldPath = $lesson->getOriginal('video_path');
            if ($lesson->wasChanged('video_path') && filled($oldPath)) {
                Storage::disk($lesson->getOriginal('video_disk') ?: 'local')->delete($oldPath);
            }
        });

        static::deleting(function (Lesson $lesson) {
            if (filled($lesson->video_path)) {
                Storage::disk($lesson->video_disk ?: 'local')->delete($lesson->video_path);
            }
            $lesson->attachments()->get()->each->delete();
        });
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(FormationModule::class, 'formation_module_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(LessonComment::class);
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /** Visible des apprenants : leçon active dans un module actif. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('lessons.is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('formation_module_id')
                ->orWhereHas('module', fn (Builder $m) => $m->where('is_active', true)));
    }

    public function isVisible(): bool
    {
        return $this->is_active && ($this->module === null || $this->module->is_active);
    }

    /* ---------------- Quiz ---------------- */

    public function isQuiz(): bool
    {
        return $this->type === LessonType::Quiz;
    }

    /**
     * Questions exploitables (énoncé + au moins 2 réponses dont une correcte).
     *
     * @return array<int, array{question: string, explanation: ?string, options: array<int, array{text: string, is_correct: bool}>}>
     */
    public function quizQuestions(): array
    {
        return collect($this->quiz_questions ?? [])
            ->map(fn ($q) => [
                'question' => trim((string) ($q['question'] ?? '')),
                'explanation' => filled($q['explanation'] ?? null) ? trim($q['explanation']) : null,
                'options' => collect($q['options'] ?? [])
                    ->map(fn ($o) => ['text' => trim((string) ($o['text'] ?? '')), 'is_correct' => (bool) ($o['is_correct'] ?? false)])
                    ->filter(fn ($o) => $o['text'] !== '')
                    ->values()->all(),
            ])
            ->filter(fn ($q) => $q['question'] !== '' && count($q['options']) >= 2 && collect($q['options'])->contains('is_correct', true))
            ->values()->all();
    }

    /**
     * Corrige un quiz. `$answers` = [index de question => index de réponse choisie].
     *
     * @return array{score: int, passed: bool, correct: array<int, bool>}
     */
    public function gradeQuiz(array $answers): array
    {
        $questions = $this->quizQuestions();
        $correct = [];

        foreach ($questions as $i => $question) {
            $chosen = $answers[$i] ?? null;
            $correct[$i] = $chosen !== null
                && is_numeric($chosen)
                && (bool) ($question['options'][(int) $chosen]['is_correct'] ?? false);
        }

        $score = $questions ? (int) round(collect($correct)->filter()->count() / count($questions) * 100) : 0;

        return ['score' => $score, 'passed' => $questions && $score >= $this->quiz_pass_percent, 'correct' => $correct];
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(LessonAttachment::class)->orderBy('position');
    }

    public function completedBy(User $user): bool
    {
        return LessonProgress::where('user_id', $user->id)
            ->where('lesson_id', $this->id)
            ->exists();
    }

    /* ---------------- Vidéo ---------------- */

    /**
     * Nature du média principal : 'embed' (iframe), 'file' (balise <video>),
     * 'document' (PDF joint affiché en ligne) ou 'none'.
     */
    public function mediaKind(): string
    {
        if ($this->type === LessonType::Document) {
            return $this->primaryDocument() ? 'document' : 'none';
        }

        return match ($this->video_provider) {
            'upload' => filled($this->video_path) ? 'file' : 'none',
            'link', 'bunny' => $this->embedUrl() ? 'embed' : 'none',
            default => 'none',
        };
    }

    /** URL de la balise <video> pour une vidéo téléversée (route gardée). */
    public function videoStreamUrl(): ?string
    {
        return $this->video_provider === 'upload' && filled($this->video_path)
            ? route('lessons.video', $this)
            : null;
    }

    /** Première ressource PDF — contenu principal d'une leçon de type « document ». */
    public function primaryDocument(): ?LessonAttachment
    {
        return $this->attachments->first(fn (LessonAttachment $a) => $a->isPdf());
    }

    /**
     * URL d'intégration (iframe) pour les sources « link » et « bunny ».
     *
     * - Bunny Stream : GUID nu OU URL iframe.mediadelivery.net → embed signé
     *   (non partageable quand `services.bunny.token_key` est défini).
     * - YouTube / Vimeo : converti en URL d'intégration « nocookie ».
     */
    public function embedUrl(): ?string
    {
        $url = trim((string) $this->video_url);

        if ($url === '' || ! in_array($this->video_provider, ['link', 'bunny'], true)) {
            return null;
        }

        $library = config('services.bunny.library_id');
        $guid = null;
        if (preg_match('~iframe\.mediadelivery\.net/(?:embed|play)/\d+/([0-9a-f-]{36})~i', $url, $m)) {
            $guid = $m[1];
        } elseif (preg_match('~^[0-9a-f-]{36}$~i', $url)) {
            $guid = $url;
        }

        if ($guid && $library) {
            return $this->bunnyEmbed($library, $guid);
        }

        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([\w-]{11})~', $url, $m)) {
            return "https://www.youtube-nocookie.com/embed/{$m[1]}?rel=0";
        }

        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return "https://player.vimeo.com/video/{$m[1]}";
        }

        return null;
    }

    private function bunnyEmbed(string $library, string $guid): string
    {
        $base = "https://iframe.mediadelivery.net/embed/{$library}/{$guid}";
        $tokenKey = config('services.bunny.token_key');

        if (blank($tokenKey)) {
            return $base;
        }

        // Jeton d'intégration Bunny : SHA256(tokenKey + guid + expiration).
        $expires = now()->addSeconds((int) config('services.bunny.token_ttl', 14400))->timestamp;
        $token = hash('sha256', $tokenKey.$guid.$expires);

        return "{$base}?token={$token}&expires={$expires}";
    }
}
