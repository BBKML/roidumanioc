@php use App\Filament\Espace\Pages\CoursePlayer; use App\Filament\Espace\Pages\Catalog; @endphp
<x-filament-panels::page>
    @if ($rows->isEmpty())
        <x-espace::empty icon="heroicon-o-chart-bar" heading="Aucune formation suivie pour l'instant."
            description="Inscrivez-vous à une formation pour suivre votre progression.">
            <x-filament::button tag="a" :href="Catalog::getUrl(['onglet' => 'explorer'])">Voir le catalogue</x-filament::button>
        </x-espace::empty>
    @else
        <x-espace::table :headers="['Formation', 'Progression', 'Statut', '']">
            @foreach ($rows as $row)
                @php $pr = $row['progress']; @endphp
                <tr wire:key="prog-{{ $row['formation']->id }}">
                    <td class="px-4 py-3 font-semibold text-gray-950 dark:text-white">{{ $row['formation']->title }}</td>
                    <td class="px-4 py-3">
                        <div class="flex min-w-48 items-center gap-3">
                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                <div class="h-full rounded-full bg-primary-600" style="width: {{ $pr['pct'] }}%"></div>
                            </div>
                            <span class="text-xs font-medium text-gray-600 dark:text-gray-300">{{ $pr['pct'] }} % · {{ $pr['done'] }}/{{ $pr['total'] }}</span>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        @if ($pr['pct'] >= 100)
                            <x-filament::badge color="success">Terminée</x-filament::badge>
                        @else
                            <x-filament::badge color="warning">En cours</x-filament::badge>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-end whitespace-nowrap">
                        @if ($row['certificate'])
                            <x-filament::link :href="route('certificates.show', $row['certificate'])" target="_blank" size="sm" icon="heroicon-m-trophy">Certificat</x-filament::link>
                            <span class="mx-2 text-gray-300">·</span>
                        @endif
                        <x-filament::link :href="CoursePlayer::getUrl(['formation' => $row['formation']])" size="sm">Ouvrir</x-filament::link>
                    </td>
                </tr>
            @endforeach
        </x-espace::table>
    @endif
</x-filament-panels::page>
