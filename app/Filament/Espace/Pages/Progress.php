<?php

namespace App\Filament\Espace\Pages;

use App\Filament\Espace\Support\EspacePage;
use App\Support\Curriculum;
use App\Support\MemberSpaces;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * « Ma progression » : avancement sur chaque formation suivie (leçons visibles uniquement,
 * cf. `Curriculum`).
 */
class Progress extends EspacePage
{
    protected static ?string $slug = 'progression';

    protected static ?string $title = 'Ma progression';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Formations';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.espace.pages.progress';

    public static function shouldRegisterNavigation(): bool
    {
        return MemberSpaces::current()->showProgress();
    }

    public function getSubheading(): ?string
    {
        return 'Votre avancement sur chaque formation suivie.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = auth()->user();

        return [
            'rows' => $user->validEnrollments()
                ->with('formation')
                ->get()
                ->filter(fn ($enrollment) => $enrollment->formation !== null)
                ->map(fn ($enrollment) => [
                    'formation' => $enrollment->formation,
                    'progress' => Curriculum::for($enrollment->formation, $user)->progress(),
                    'certificate' => $user->certificates()->where('formation_id', $enrollment->formation_id)->value('code'),
                ]),
        ];
    }
}
