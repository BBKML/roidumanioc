<?php

namespace App\Livewire\Admin;

use App\Actions\Admin\ManageMember;
use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class Members extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $filter = 'tous';

    /** Colonnes triables (audit architecture) — liste blanche : $sort vient de l'URL, jamais fiable tel quel. */
    private const SORTABLE = ['name', 'city', 'validated_count', 'created_at'];

    #[Url]
    public string $sort = 'created_at';

    #[Url]
    public string $direction = 'desc';

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE, true)) {
            return;
        }

        $this->direction = $this->sort === $field && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $field;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilter(): void
    {
        $this->resetPage();
    }

    /** Recherche/filtre sans résultat (audit UX, Phase 2) : un vrai bouton pour repartir de zéro. */
    public function resetFilters(): void
    {
        $this->reset('search', 'filter');
    }

    public bool $showForm = false;

    public string $name = '';

    public ?string $email = null;

    public string $role = 'apprenant';

    public ?string $city = null;

    public ?string $phone = null;

    /** Mot de passe temporaire à montrer une seule fois après création / réinitialisation. */
    public ?string $tempPassword = null;

    public ?string $tempPasswordFor = null;

    /* ---------------- Création ---------------- */

    public function newMember(): void
    {
        $this->reset('name', 'email', 'city', 'phone', 'tempPassword', 'tempPasswordFor');
        $this->role = 'apprenant';
        $this->resetValidation();
        $this->showForm = true;
    }

    public function createMember(): void
    {
        // Règles, normalisation du téléphone, forceFill role/status, e-mail d'accueil :
        // App\Actions\Admin\ManageMember (partagé avec le back-office Filament).
        $result = ManageMember::create([
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'city' => $this->city,
            'phone' => $this->phone,
        ]);

        $this->showForm = false;
        $this->tempPassword = $result['password'];
        $this->tempPasswordFor = $result['user']->name;

        $this->dispatch('notify', message: $result['notified'] ? 'Compte créé — identifiants envoyés par e-mail.' : 'Compte créé.');
    }

    /* ---------------- Rôle / suspension / mot de passe / suppression ---------------- */
    // Gardes anti-verrouillage : App\Actions\Admin\ManageMember. L'abort 403 sur soi-même est
    // conservé ici (contrat historique de cet écran) ; la règle vit aussi dans l'action.

    public function changeRole(int $userId): void
    {
        abort_if($userId === auth()->id(), 403, 'Vous ne pouvez pas modifier votre propre rôle.');
        $this->dispatch('notify', message: ManageMember::toggleRole($userId, auth()->user())['message']);
    }

    public function toggleSuspend(int $userId): void
    {
        abort_if($userId === auth()->id(), 403, 'Vous ne pouvez pas suspendre votre propre compte.');
        $this->dispatch('notify', message: ManageMember::toggleSuspend($userId, auth()->user())['message']);
    }

    public function resetPassword(int $userId): void
    {
        abort_if($userId === auth()->id(), 403, 'Utilisez « Mon compte » pour votre propre mot de passe.');

        $user = User::findOrFail($userId);
        $result = ManageMember::resetPassword($userId, auth()->user());

        $this->tempPassword = $result['password'];
        $this->tempPasswordFor = $user->name;
        $this->dispatch('notify', message: $result['message']);
    }

    public function clearDeliveryStrikes(int $userId): void
    {
        $this->dispatch('notify', message: ManageMember::clearDeliveryStrikes($userId, auth()->user())['message']);
    }

    public function deleteMember(int $userId): void
    {
        abort_if($userId === auth()->id(), 403, 'Vous ne pouvez pas supprimer votre propre compte ici.');
        $this->dispatch('notify', message: ManageMember::delete($userId, auth()->user())['message']);
    }


    /* ---------------- Rendu ---------------- */

    public function render()
    {
        // $sort/$direction viennent de l'URL (#[Url]) : jamais utilisés tels quels dans la requête.
        $sort = in_array($this->sort, self::SORTABLE, true) ? $this->sort : 'created_at';
        $direction = $this->direction === 'asc' ? 'asc' : 'desc';

        $query = User::query()
            ->withCount(['enrollments as validated_count' => fn ($q) => $q->where('status', EnrollmentStatus::Validee)])
            ->orderBy($sort, $direction);

        if ($this->search !== '') {
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")
                ->orWhere('phone', 'like', "%{$this->search}%")
                ->orWhere('city', 'like', "%{$this->search}%"));
        }

        match ($this->filter) {
            'admin' => $query->where('role', UserRole::Admin),
            'apprenant' => $query->where('role', UserRole::Apprenant),
            'suspendu' => $query->where('status', UserStatus::Suspendu),
            default => null,
        };

        return view('livewire.admin.members', [
            'members' => $query->paginate(25),
            'stats' => [
                'total' => User::count(),
                'active' => User::where('status', UserStatus::Actif)->count(),
                'admins' => User::where('role', UserRole::Admin)->count(),
            ],
        ]);
    }
}
