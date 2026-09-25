<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Bootstrap du tout premier compte admin en production. `UserSeeder` crée des comptes de
 * démo à mot de passe devinable ("admin"/"demo") — utile en local, jamais acceptable sur un
 * site public — donc désormais réservé à local/testing (voir DatabaseSeeder). Cette commande
 * est le seul point d'entrée légitime pour créer un admin hors de ces environnements, sur le
 * même modèle que Admin\Members::createMember (role/status jamais dans $fillable, forceFill
 * uniquement).
 */
class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = "Crée (ou promeut) un compte administrateur — à utiliser une fois, à la mise en production";

    public function handle(): int
    {
        $name = $this->ask('Nom complet');
        $email = $this->ask('E-mail');
        $phone = $this->ask('Téléphone (facultatif, format local ex. 07 00 00 00 00)');

        $validator = Validator::make(compact('name', 'email'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $normalizedPhone = filled($phone) ? PhoneNumber::normalize($phone) : null;

        $existing = User::where('email', $email)
            ->orWhere(fn ($q) => $normalizedPhone ? $q->where('phone', $normalizedPhone) : $q->whereRaw('1=0'))
            ->first();

        if ($existing) {
            if (! $this->confirm("Un compte existe déjà pour {$existing->email} ({$existing->name}). Le promouvoir admin et réactiver son accès ?")) {
                return self::FAILURE;
            }

            $existing->forceFill([
                'role' => UserRole::Admin->value,
                'status' => UserStatus::Actif->value,
            ])->save();

            $this->info("{$existing->email} est maintenant administrateur actif.");

            return self::SUCCESS;
        }

        $password = $this->secret('Mot de passe');
        $passwordConfirm = $this->secret('Confirmer le mot de passe');

        if ($password !== $passwordConfirm) {
            $this->error('Les deux mots de passe ne correspondent pas.');

            return self::FAILURE;
        }

        $passwordValidator = Validator::make(['password' => $password], [
            'password' => ['required', Password::defaults()],
        ]);

        if ($passwordValidator->fails()) {
            $this->error($passwordValidator->errors()->first());

            return self::FAILURE;
        }

        $user = new User();
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'phone' => $normalizedPhone,
            'password' => Hash::make($password),
            'password_changed_at' => now(),
            'role' => UserRole::Admin->value,
            'status' => UserStatus::Actif->value,
            'email_verified_at' => now(),
            'joined_at' => now(),
        ])->save();

        $this->info("Compte administrateur créé : {$user->email}");

        return self::SUCCESS;
    }
}
