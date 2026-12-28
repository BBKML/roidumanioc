{{-- Tableau simple des écrans sur mesure (même rendu que les tables Filament). --}}
@props(['headers' => []])
<div {{ $attributes->class('overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10') }}>
    <table class="w-full table-auto divide-y divide-gray-200 text-start text-sm dark:divide-white/5">
        @if ($headers)
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr>
                    @foreach ($headers as $header)
                        <th class="px-4 py-3 text-start text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
            {{ $slot }}
        </tbody>
    </table>
</div>
