<?php

namespace App\Filament\Espace\Pages;

use App\Enums\EnrollmentStatus;
use App\Enums\FormationStatus;
use App\Filament\Espace\Support\EspacePage;
use App\Models\Formation;
use App\Support\Curriculum;
use App\Support\MemberSpaces;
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

    public static function shouldRegisterNavigation(): bool
    {
        return MemberSpaces::current()->showFormations();
    }

    public function getSubheading(): ?string
    {
        return 'Suivez vos formations à votre rythme. Les formations gratuites s\'ouvrent immédiatement ; les formations payantes, dès que votre paiement est vérifié.';
    }

    public function enrollFree(int $formationId): void
    {
        $formation = Formation::findOrFail($formationId);
        $this->authorize('enroll', $formation);
        abort_unless($formation->isFree(), 403);

        $formation->openFreeAccessFor(auth()->user());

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
     * « Mes formations » = tout ce que le membre a acheté ou reçu : accès en cours, paiement en
     * vérification (il doit retrouver ce qu'il vient de payer), accès expiré (à renouveler).
     * Une formation dépubliée reste visible pour qui la suit déjà. « Explorer » = le reste.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = auth()->user();

        $enrollments = $user->enrollments()
            ->whereIn('status', [EnrollmentStatus::Validee, EnrollmentStatus::Paiement])
            ->get()
            ->keyBy('formation_id');

        $formations = Formation::query()
            ->where(fn ($q) => $q->published()->orWhereIn('id', $enrollments->keys()))
            ->withCount(['lessons' => fn ($q) => $q->visible()])
            ->orderBy('position')
            ->get()
            ->each(function (Formation $f) use ($enrollments) {
                $enrollment = $enrollments->get($f->id);
                $f->setAttribute('enrollment', $enrollment);
                $f->setAttribute('is_enrolled', (bool) $enrollment?->isActive());
                $f->setAttribute('is_pending', $enrollment?->status === EnrollmentStatus::Paiement);
                $f->setAttribute('is_expired', (bool) $enrollment?->isExpired());
            });

        [$mine, $explore] = $formations->partition(fn (Formation $f) => $f->enrollment !== null);

        $mine = $mine->map(function (Formation $f) use ($user) {
            $curriculum = Curriculum::for($f, $user);
            $f->setAttribute('progress', $curriculum->progress());
            $f->setAttribute('resume', $f->is_enrolled ? $curriculum->resumeLesson() : null);

            return $f;
        })->values();

        // Une formation dépubliée n'est jamais proposée à qui ne la suit pas.
        $explore = $explore->filter(fn (Formation $f) => $f->status === FormationStatus::Publiee);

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
