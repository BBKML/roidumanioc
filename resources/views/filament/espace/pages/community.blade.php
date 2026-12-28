<x-filament-panels::page>
    <x-filament::section>
        <form wire:submit="publish" class="flex flex-col gap-3">
            <x-espace::textarea model="body" label="Votre message" placeholder="Ex : Quel espacement pour la variété Yavo ?" />
            <div class="flex justify-end">
                <x-filament::button type="submit" icon="heroicon-m-paper-airplane">Publier</x-filament::button>
            </div>
        </form>
    </x-filament::section>

    @forelse ($posts as $post)
        <x-filament::section wire:key="post-{{ $post->id }}">
            <div class="flex gap-3">
                <x-filament::avatar :src="\App\Filament\Support\InitialsAvatarProvider::for(\Illuminate\Support\Str::of($post->author_name)->explode(' ')->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode(''))" alt="" class="shrink-0" />
                <div class="min-w-0 flex-1">
                    <p class="text-sm">
                        <span class="font-semibold text-gray-950 dark:text-white">{{ $post->author_name }}</span>
                        <span class="text-gray-500">· {{ $post->created_at?->diffForHumans() }} · {{ $post->replies->count() }} réponse{{ $post->replies->count() > 1 ? 's' : '' }}</span>
                    </p>
                    <p class="mt-1 whitespace-pre-line text-sm text-gray-700 dark:text-gray-200">{{ $post->body }}</p>

                    @foreach ($post->replies as $reply)
                        <div class="mt-3 border-s-2 border-gray-200 ps-4 dark:border-white/10" wire:key="reply-{{ $reply->id }}">
                            <p class="text-sm">
                                <span class="font-semibold text-gray-950 dark:text-white">{{ $reply->author_name }}</span>
                                <span class="text-xs text-gray-500">· {{ $reply->created_at?->diffForHumans() }}</span>
                            </p>
                            <p class="mt-0.5 whitespace-pre-line text-sm text-gray-700 dark:text-gray-200">{{ $reply->body }}</p>
                        </div>
                    @endforeach

                    <div class="mt-3">
                        <x-filament::link tag="button" wire:click="startReply({{ $post->id }})" size="sm" :icon="$replyTo === $post->id ? 'heroicon-m-x-mark' : 'heroicon-m-arrow-uturn-left'">
                            {{ $replyTo === $post->id ? 'Annuler' : 'Répondre' }}
                        </x-filament::link>
                    </div>

                    @if ($replyTo === $post->id)
                        <form wire:submit="sendReply" class="mt-3 flex flex-col gap-2">
                            <x-espace::textarea model="replyBody" rows="2" placeholder="Votre réponse…" />
                            <div class="flex justify-end">
                                <x-filament::button type="submit" size="sm">Envoyer la réponse</x-filament::button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </x-filament::section>
    @empty
        <x-espace::empty icon="heroicon-o-chat-bubble-left-ellipsis" heading="Aucune question pour l'instant" description="Lancez la discussion !" />
    @endforelse
</x-filament-panels::page>
