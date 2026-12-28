@php
    $stars = fn (int $n) => str_repeat('★', $n).str_repeat('☆', 5 - $n);
@endphp
<div class="grid gap-6">
    @if ($myReview)
        <x-filament::section heading="Votre évaluation" icon="heroicon-o-star">
            <p class="text-xl font-bold text-warning-500">{{ $stars($myReview->rating) }} <span class="text-sm font-medium text-gray-500">({{ $myReview->rating }}/5)</span></p>
            <dl class="mt-3 grid gap-1.5 text-sm">
                @foreach ($criteriaLabels as $key => $label)
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                        <dd class="font-semibold text-gray-950 dark:text-white">{{ $myReview->criteria[$key] ?? '—' }}/5</dd>
                    </div>
                @endforeach
            </dl>
            @if ($myReview->comment)
                <p class="mt-3 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $myReview->comment }}</p>
            @endif
        </x-filament::section>
    @elseif ($canReview)
        <x-filament::section heading="Laisser une évaluation" description="Votre avis aide toute la communauté. Il ne pourra plus être modifié une fois envoyé." icon="heroicon-o-star">
            <form wire:submit="submit" class="grid gap-6">
                {{ $this->form }}
                <div>
                    <x-filament::button type="submit" icon="heroicon-m-paper-airplane" wire:target="submit">Envoyer mon évaluation</x-filament::button>
                </div>
            </form>
        </x-filament::section>
    @endif

    @if ($theirReview)
        <x-filament::section heading="Évaluation reçue" icon="heroicon-o-chat-bubble-bottom-center-text">
            <p class="text-xl font-bold text-warning-500">{{ $stars($theirReview->rating) }} <span class="text-sm font-medium text-gray-500">({{ $theirReview->rating }}/5)</span></p>
            @if ($theirReview->comment)
                <p class="mt-3 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $theirReview->comment }}</p>
            @endif
        </x-filament::section>
    @endif
</div>
