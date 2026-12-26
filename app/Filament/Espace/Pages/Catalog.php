<?php

namespace App\Filament\Espace\Pages;

use App\Enums\EnrollmentStatus;
use App\Filament\Espace\Support\EspacePage;
use App\Models\Formation;
use App\Support\Curriculum;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * « Mes formations » / « Explorer » (comme le tableau de bord élève de systeme.io) : d'un
 * côté les formations suivies avec leur progression et « Continuer », de l'autre celles
 * qu'on peut encore rejoindre. Mêmes règles que l'ancien `Learner\Catalog` : formation
 * gratuite = inscription immédiate (`FormationPolicy@enroll`), payante = page de paiement.
 */
class Catalog extends EspacePage
{
    use AuthorizesRequests;

    protected static ?string $slug = 'catalogue';

    protected static ?string $title = 'Formations';

    protected static ?string $navigationLabel = 'Mes formations';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Formations';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.espace.pages.catalog';

    #[Url(as: 'onglet', except: '')]
    public string $tab = '';

    public function getSubheading(): ?string
    {
        return 'Suivez vos formations à votre rythme. Les formations gratuites s\'ouvrent immédiatement ; les formations payantes, dès que votre paiement est vérifié.';
    }

    public function enrollFree(int $formationId): void
    {
        $formation = Formation::findOrFail($formationId);
        $this->authorize('enroll', $formation);
        abort_unless($formation->isFree(), 403);

        $formation->enrollments()->updateOrCreate(
            ['user_id' => auth()->id()],
            ['status' => EnrollmentStatus::Validee, 'enrolled_at' => now()],
        );

        Notification::make()->title('Bienvenue dans « '.$formation->title.' ». Bon apprentissage !')->success()->send();

        $this->redirect(CoursePlayer::getUrl(['formation' => $formation]), navigate: true);
    }

    public function buy(int $formationId): void
    {
        $formation = Formation::findOrFail($formationId);
        $this->authorize('enroll', $formation);

        $this->redirect(FormationCheckout::getUrl(['formation' => $formation]), navigate: true);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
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

        $mine = $mine->map(function (Formation $f) use ($user) {
            $curriculum = Curriculum::for($f, $user);
            $f->setAttribute('progress', $curriculum->progress());
            $f->setAttribute('resume', $curriculum->resumeLesson());

            return $f;
        })->values();

        $activeTab = in_array($this->tab, ['mes-formations', 'explorer'], true)
            ? $this->tab
            : ($mine->isNotEmpty() ? 'mes-formations' : 'explorer');

        return [
            'activeTab' => $activeTab,
            'mine' => $mine,
            'explore' => $explore->values(),
            'certificates' => $user->certificates()->pluck('code', 'formation_id'),
        ];
    }
}
