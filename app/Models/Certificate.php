<?php

namespace App\Models;

use App\Support\Curriculum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Certificat de réussite. Délivré automatiquement quand un apprenant termine 100 % d'une
 * formation dont le certificat est activé — une seule fois (unique user+formation). Le
 * code permet à un tiers (employeur, partenaire) de vérifier l'authenticité en ligne.
 */
class Certificate extends Model
{
    protected $fillable = ['user_id', 'formation_id', 'code', 'recipient_name', 'formation_title', 'issued_at'];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class)->withTrashed();
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function verificationUrl(): string
    {
        return route('certificates.show', $this);
    }

    /** Délivre le certificat s'il est mérité ; renvoie l'existant s'il a déjà été délivré. */
    public static function issueIfEligible(User $user, Formation $formation): ?self
    {
        if (! $formation->certificate_enabled) {
            return null;
        }

        $existing = self::where('user_id', $user->id)->where('formation_id', $formation->id)->first();
        if ($existing) {
            return $existing;
        }

        if (! Curriculum::for($formation, $user)->isComplete()) {
            return null;
        }

        return self::firstOrCreate(
            ['user_id' => $user->id, 'formation_id' => $formation->id],
            [
                'code' => self::newCode(),
                'recipient_name' => $user->name,
                'formation_title' => $formation->title,
                'issued_at' => now(),
            ],
        );
    }

    /** Code lisible sans caractères ambigus (0/O, 1/I) : RDM-7KQ2-M9XA — 32^8 ≈ 10^12 possibilités, non devinable. */
    public static function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $chunk = fn () => collect(range(1, 4))->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])->implode('');
            $code = 'RDM-'.$chunk().'-'.$chunk();
        } while (self::where('code', $code)->exists());

        return $code;
    }
}
