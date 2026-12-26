<?php

namespace App\Filament\Widgets;

use App\Models\Enrollment;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

/** Inscriptions validées par mois (6 derniers mois). */
class EnrollmentsChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Inscriptions aux formations';

    protected ?string $description = 'Inscriptions validées, 6 derniers mois';

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $months = collect(range(5, 0))->map(fn (int $back) => Carbon::now()->startOfMonth()->subMonths($back));

        return [
            'datasets' => [[
                'label' => 'Inscriptions',
                'data' => $months->map(fn (Carbon $month) => Enrollment::where('status', 'validee')
                    ->whereBetween('enrolled_at', [$month, (clone $month)->endOfMonth()])
                    ->count())->all(),
                'backgroundColor' => '#2f7a41',
                'borderRadius' => 6,
            ]],
            'labels' => $months->map(fn (Carbon $m) => ucfirst($m->translatedFormat('M Y')))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
