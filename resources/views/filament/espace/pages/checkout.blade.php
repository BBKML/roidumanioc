{{--
  Page de paiement / commande de Mon espace : formulaire à gauche, récapitulatif (+ les
  instructions du moyen de paiement choisi) à droite. `$summary` = ['title', 'subtitle',
  'image', 'lines' => [libellé => valeur], 'total' => [libellé, valeur], 'note'].
--}}
<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-5">
        <div class="lg:col-span-3">
            <form wire:submit="save" class="grid gap-6">
                {{ $this->form }}

                <div class="flex flex-wrap items-center gap-3">
                    <x-filament::button type="submit" size="lg" :icon="$submitIcon ?? 'heroicon-m-check'" wire:target="save,data.proof">
                        {{ $submitLabel }}
                    </x-filament::button>
                    @if ($cancelUrl ?? null)
                        <x-filament::link :href="$cancelUrl" color="gray">Annuler</x-filament::link>
                    @endif
                </div>
            </form>
        </div>

        <div class="grid content-start gap-6 lg:col-span-2">
            <x-filament::section :heading="$summary['title']" :description="$summary['subtitle'] ?? null" icon="heroicon-o-receipt-percent">
                @if ($summary['image'] ?? null)
                    <img src="{{ $summary['image'] }}" alt="" class="mb-4 aspect-video w-full rounded-lg object-cover">
                @endif

                <dl class="grid gap-3 text-sm">
                    @foreach ($summary['lines'] ?? [] as $label => $value)
                        <div class="flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                            <dd class="text-end font-medium text-gray-950 dark:text-white">{{ $value }}</dd>
                        </div>
                    @endforeach

                    @if ($summary['total'] ?? null)
                        <div class="flex justify-between gap-4 border-t border-gray-200 pt-3 text-base dark:border-white/10">
                            <dt class="font-semibold text-gray-950 dark:text-white">{{ $summary['total'][0] }}</dt>
                            <dd class="font-bold text-primary-600 dark:text-primary-400">{{ $summary['total'][1] }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($summary['note'] ?? null)
                    <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">{{ $summary['note'] }}</p>
                @endif
            </x-filament::section>

            @if ($instructions ?? null)
                <x-filament::section heading="Comment payer" icon="heroicon-o-banknotes">
                    <x-espace::pay-instructions :method="$instructions['method']" :amount="$instructions['amount']" :item-label="$instructions['itemLabel']" />
                </x-filament::section>
            @endif

            @if ($asideView ?? null)
                @include($asideView)
            @endif
        </div>
    </div>
</x-filament-panels::page>
