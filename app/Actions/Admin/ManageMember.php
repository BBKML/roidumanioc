<?php

namespace App\Actions\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Mail\MemberPasswordResetMail;
use App\Mail\MemberWelcomeMail;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Administration des comptes membres — point d'entrée unique partagé par tous les écrans
 * d'administration (création, rôle, suspension, mot de passe, pénalités, suppression).
 *
 * Gardes anti-verrouillage (CLAUDE.md § Comptes) : jamais d'action sur son propre compte,
 * jamais le dernier administrateur actif rétrogradé/suspendu/supprimé (transaction +
 * `lockForUpdate` sur la cible ET sur tous les admins actifs, cf. User::isLastActiveAdmin),
 * suppression refusée si historique de paiements/commandes (suspendre à la place).
 * `role`/`status` ne sont jamais remplis depuis une requête : `forceFill` explicite.
 *
 * Chaque méthode renvoie un message français prêt à afficher ; `ok` dit si l'action a eu lieu.
 */
final class ManageMember
{
    /**
     * Règles de validation de la création (téléphone normalisé AVANT validation :
     * `unique:` compare la valeur brute soumise, pas la valeur mutée par le modèle).
     */
    public static function creationRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:180', Rule::unique('users', 'email')],
            'role' => ['required', Rule::enum(UserRole::class)],
            'city' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:20', Rule::unique('users', 'phone')],
        ];
    }

    /**
     * `$sendWelcome = false` : l'appelant envoie lui-même un e-mail qui contient l'identifiant
     * et le mot de passe (ex. accès à une formation donné à la main — un seul e-mail plutôt
     * que deux).
     *
     * @return array{user: User, password: string, notified: bool}
     *
     * @throws ValidationException
     */
    public static function create(array $input, bool $sendWelcome = true): array
    {
        $input['email'] = blank($input['email'] ?? null) ? null : $input['email'];
        $input['phone'] = PhoneNumber::normalize($input['phone'] ?? null);

        $data = validator($input, self::creationRules())->validate();

        $password = Str::password(14);

        $user = new User;
        $user->forceFill([
            ...$data,
            'password' => Hash::make($password),
            'password_changed_at' => null,        // le membre devra le changer
            'status' => UserStatus::Actif->value,
            'email_verified_at' => now(),         // v1 : pas de vérification e-mail
            'joined_at' => now(),
        ])->save();

        $notified = $sendWelcome && self::mail($user, fn () => new MemberWelcomeMail($user, $password));

        return ['user' => $user, 'password' => $password, 'notified' => $notified];
    }

    /** @return array{ok: bool, message: string} */
    public static function toggleRole(int $userId, User $admin): array
    {
        if ($userId === $admin->id) {
            return ['ok' => false, 'message' => 'Vous ne pouvez pas modifier votre propre rôle.'];
        }

        // Transaction + lockForUpdate : sans ça, deux admins qui se rétrogradent l'un
        // l'autre au même instant peuvent chacun lire "il reste un autre admin" avant que
        // l'autre transaction n'écrive, et laisser le royaume sans administrateur actif.
        $result = DB::transaction(function () use ($userId) {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $next = $user->isAdmin() ? UserRole::Apprenant : UserRole::Admin;

            if ($next === UserRole::Apprenant && $user->isLastActiveAdmin(lockForUpdate: true)) {
                return null;
            }

            $user->forceFill(['role' => $next])->save();

            return [$user->name, $next];
        });

        if ($result === null) {
            return ['ok' => false, 'message' => 'Impossible : ce serait le dernier administrateur.'];
        }

        [$name, $next] = $result;

        return ['ok' => true, 'message' => "{$name} est maintenant ".$next->label().'.'];
    }

    /** @return array{ok: bool, message: string} */
    public static function toggleSuspend(int $userId, User $admin): array
    {
        if ($userId === $admin->id) {
            return ['ok' => false, 'message' => 'Vous ne pouvez pas suspendre votre propre compte.'];
        }

        $result = DB::transaction(function () use ($userId) {
            $user = User::query()->lockForUpdate()->findOrFail($userId);

            if ($user->isActive() && $user->isLastActiveAdmin(lockForUpdate: true)) {
                return null;
            }

            $wasActive = $user->isActive();
            $user->forceFill([
                'status' => $wasActive ? UserStatus::Suspendu : UserStatus::Actif,
            ])->save();

            return $wasActive;
        });

        if ($result === null) {
            return ['ok' => false, 'message' => 'Impossible : ce serait le dernier administrateur actif.'];
        }

        return ['ok' => true, 'message' => $result ? 'Compte suspendu.' : 'Compte réactivé.'];
    }

    /** @return array{ok: bool, message: string, password: ?string} */
    public static function resetPassword(int $userId, User $admin, bool $sendMail = true): array
    {
        $user = User::findOrFail($userId);

        if ($user->id === $admin->id) {
            return ['ok' => false, 'message' => 'Utilisez « Mon compte » pour votre propre mot de passe.', 'password' => null];
        }

        $password = Str::password(14);
        $user->forceFill([
            'password' => Hash::make($password),
            'password_changed_at' => null,
        ])->save();

        activity('user')->performedOn($user)->causedBy($admin)->log('password_reset_by_admin');

        $notified = $sendMail && self::mail($user, fn () => new MemberPasswordResetMail($user, $password));

        return [
            'ok' => true,
            'message' => $notified ? 'Mot de passe réinitialisé — envoyé par e-mail.' : 'Mot de passe réinitialisé.',
            'password' => $password,
        ];
    }

    /** @return array{ok: bool, message: string} */
    public static function clearDeliveryStrikes(int $userId, User $admin): array
    {
        $user = User::findOrFail($userId);
        $user->update(['delivery_strikes' => 0]);
        activity('user')->performedOn($user)->causedBy($admin)->log('delivery_strikes_cleared');

        return ['ok' => true, 'message' => 'Paiement à la livraison réactivé pour '.$user->name.'.'];
    }

    /** @return array{ok: bool, message: string} */
    public static function delete(int $userId, User $admin): array
    {
        if ($userId === $admin->id) {
            return ['ok' => false, 'message' => 'Vous ne pouvez pas supprimer votre propre compte ici.'];
        }

        $outcome = DB::transaction(function () use ($userId) {
            $user = User::query()->lockForUpdate()->findOrFail($userId);

            if ($user->isLastActiveAdmin(lockForUpdate: true)) {
                return 'last_admin';
            }

            if ($user->payments()->exists() || $user->orders()->exists()) {
                return 'has_history';
            }

            $user->delete();

            return 'deleted';
        });

        return match ($outcome) {
            'last_admin' => ['ok' => false, 'message' => 'Impossible de supprimer le dernier administrateur.'],
            'has_history' => ['ok' => false, 'message' => 'Ce compte a un historique de paiements — suspendez-le plutôt que de le supprimer.'],
            'deleted' => ['ok' => true, 'message' => 'Compte supprimé.'],
        };
    }

    private static function mail(User $user, callable $mailable): bool
    {
        if (blank($user->email)) {
            return false;
        }

        try {
            Mail::to($user->email)->send($mailable());

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
