<div wire:poll.30s class="flex items-center">
    <x-filament::dropdown placement="bottom-end" width="md" max-height="28rem" teleport>
        <x-slot name="trigger">
            <x-filament::icon-button
                icon="heroicon-o-bell"
                color="gray"
                size="lg"
                label="Notifications"
                :badge="$unreadCount > 0 ? ($unreadCount > 9 ? '9+' : $unreadCount) : null"
                badge-color="danger"
            />
        </x-slot>

        <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-3 dark:border-white/10">
            <p class="text-sm font-semibold text-gray-950 dark:text-white">Notifications</p>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllAsRead" class="text-xs font-semibold text-primary-600 hover:underline dark:text-primary-400">
                    Tout marquer comme lu
                </button>
            @endif
        </div>

        <ul class="divide-y divide-gray-100 dark:divide-white/5">
            @forelse ($recent as $notification)
                <li wire:key="notif-{{ $notification->id }}">
                    <button type="button"
                            wire:click="open('{{ $notification->id }}')"
                            @class([
                                'flex w-full gap-3 px-4 py-3 text-start transition hover:bg-gray-50 dark:hover:bg-white/5',
                                'bg-primary-50/60 dark:bg-primary-400/5' => ! $notification->read_at,
                            ])>
                        <span @class([
                            'mt-1.5 size-2 shrink-0 rounded-full',
                            'bg-primary-600' => ! $notification->read_at,
                            'bg-transparent' => $notification->read_at,
                        ])></span>
                        <span class="flex min-w-0 flex-col gap-0.5">
                            <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ $notification->data['title'] ?? '' }}</span>
                            <span class="text-sm text-gray-600 dark:text-gray-300">{{ $notification->data['message'] ?? '' }}</span>
                            <span class="text-xs text-gray-400">{{ $notification->created_at->diffForHumans() }}</span>
                        </span>
                    </button>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-gray-500">Aucune notification pour le moment.</li>
            @endforelse
        </ul>
    </x-filament::dropdown>
</div>
