<?php

namespace App\Actions\Admin;

use App\Enums\EnrollmentAccess;
use App\Mail\FormationAccessGrantedMail;
use App\Models\Enrollment;
use App\Models\Formation;
use App\Models\User;
use App\Notifications\FormationAccessGrantedNotification;
use Illuminate\Support\Facades\Mail;

/**
 * Accès à une formation donné (ou modifié, ou renvoyé) à la main par un administrateur —
 * l'« ajouter un élève » de systeme.io : paiement en espèces, partenaire, invitation.
 *
 * Point d'entrée unique de l'écran « Apprenants » d'une formation : journalise chaque geste,
 * prévient l'élève dans sa cloche (toujours — un compte « téléphone seul » n'a pas d'e-mail)
 * et par e-mail s'il en a un. Les modules d'un accès partiel sont toujours filtrés sur ceux
 * de CETTE formation (jamais un identifiant reçu tel quel).
 */
final class GrantFormationAccess
{
    /**
     * @param  list<int|string>|null  $moduleIds
     * @return array{enrollment: Enrollment, mailed: bool}
     */
    public static function grant(
        Formation $formation,
        User $user,
        EnrollmentAccess $access,
        ?array $moduleIds,
        ?\DateTimeInterface $expiresAt,
        User $admin,
        bool $notify = true,
        ?string $password = null,
    ): array {
        $enrollment = Enrollment::firstOrNew(['user_id' => $user->id, 'formation_id' => $formation->id]);
        $wasActive = $enrollment->exists && $enrollment->isActive();

        $enrollment->grantManually($access, self::ownModules($formation, $moduleIds), $expiresAt);

        activity('enrollment')->causedBy($admin)->performedOn($enrollment)
            ->withProperties([
                'formation' => $formation->title,
                'user' => $user->name,
                'access_type' => $access->value,
                'expires_at' => $expiresAt?->format('Y-m-d'),
            ])
            ->log($wasActive ? 'Accès modifié' : 'Accès manuel accordé');

        $mailed = $notify ? self::notify($enrollment, $password) : false;

        return ['enrollment' => $enrollment, 'mailed' => $mailed];
    }

    /** Renvoie l'accès à l'élève (cloche + e-mail), éventuellement avec un nouveau mot de passe. */
    public static function resend(Enrollment $enrollment, User $admin, ?string $password = null): bool
    {
        activity('enrollment')->causedBy($admin)->performedOn($enrollment)
            ->withProperties(['formation' => $enrollment->formation?->title, 'user' => $enrollment->user?->name])
            ->log('Accès renvoyé');

        return self::notify($enrollment, $password);
    }

    /** @return bool l'e-mail est parti */
    private static function notify(Enrollment $enrollment, ?string $password): bool
    {
        $user = $enrollment->user;
        $user->notify(new FormationAccessGrantedNotification($enrollment));

        if (blank($user->email)) {
            return false;
        }

        try {
            Mail::to($user->email)->send(new FormationAccessGrantedMail($enrollment, $password));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /**
     * @param  list<int|string>|null  $moduleIds
     * @return list<int>
     */
    private static function ownModules(Formation $formation, ?array $moduleIds): array
    {
        if (! $moduleIds) {
            return [];
        }

        return $formation->modules()->whereIn('id', array_map('intval', $moduleIds))->pluck('id')->all();
    }
}
