<?php

namespace App\Livewire\Learner;

use App\Enums\EnrollmentStatus;
use App\Models\Formation;
use App\Support\Curriculum;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * « Mes formations » / « Explorer » (comme le tableau de bord élève de systeme.io) : d'un
 * côté les formations suivies avec leur progression et « Continuer », de l'autre le
 * catalogue de celles qu'on peut encore rejoindre.
 */
#[Layout('components.layouts.learner')]
class Catalog extends Component
{
    use AuthorizesRequests;

    #[Url(as: 'onglet', except: '')]
    public string $tab = '';

    public function enrollFree(int $formationId)
    {
        $formation = Formation::findOrFail($formationId);
        $this->authorize('enroll', $formation);
        abort_unless($formation->isFree(), 403);

        $formation->enrollments()->updateOrCreate(
            ['user_id' => auth()->id()],
            ['status' => EnrollmentStatus::Validee, 'enrolled_at' => now()],
        );

        session()->flash('flash', 'Bienvenue dans « '.$formation->title.' ». Bon apprentissage !');

        return $this->redirectRoute('learner.course', $formation, navigate: true);
    }

    public function buy(int $formationId)
    {
        $formation = Formation::findOrFail($formationId);
        $this->authorize('enroll', $formation);

        return $this->redirectRoute('learner.checkout', $formation, navigate: true);
    }

    public function render()
    {
        $user = auth()->user();

        $enrolledIds = $user->validEnrollments()->pluck('formation_id');
        $pendingIds = $user->enrollments()->where('status', EnrollmentStatus::Paiement)->pluck('formation_id');

        $formations = Formation::published()
            ->withCount(['lessons' => fn ($q) => $q->visible()])
            ->orderBy('position')
            ->get()
            ->each(function (Formation $f) use ($enrolledIds, $pendingIds) {
                $f->setAttribute('is_enrolled', $enrolledIds->contains($f->id));
                $f->setAttribute('is_pending', $pendingIds->contains($f->id));
            });

        [$mine, $explore] = $formations->partition(fn (Formation $f) => $f->is_enrolled);

        // Formation suivie : progression + leçon où reprendre.
        $mine = $mine->map(function (Formation $f) use ($user) {
            $curriculum = Curriculum::for($f, $user);
            $f->setAttribute('progress', $curriculum->progress());
            $f->setAttribute('resume', $curriculum->resumeLesson());

            return $f;
        })->values();

        $activeTab = in_array($this->tab, ['mes-formations', 'explorer'], true)
            ? $this->tab
            : ($mine->isNotEmpty() ? 'mes-formations' : 'explorer');

        return view('livewire.learner.catalog', [
            'activeTab' => $activeTab,
            'mine' => $mine,
            'explore' => $explore->values(),
            'certificates' => $user->certificates()->pluck('code', 'formation_id'),
        ]);
    }
}
