@php
    use App\Filament\Espace\Pages\Account;
    use App\Filament\Espace\Pages\BuyerProfileSettings;
    use App\Filament\Espace\Pages\BuyerRequests;
    use App\Filament\Espace\Pages\Catalog;
    use App\Filament\Espace\Pages\Community;
    use App\Filament\Espace\Pages\CoursePlayer;
    use App\Filament\Espace\Pages\CropOrderDetail;
    use App\Filament\Espace\Pages\Favorites;
    use App\Filament\Espace\Pages\Orders;
    use App\Filament\Espace\Pages\ProducerProfileSettings;
    use App\Filament\Espace\Pages\ProducerRequests;
    use App\Filament\Espace\Pages\ConnectionRequestDetail;
    use App\Filament\Espace\Resources\BuyerNeeds\BuyerNeedResource;
    use App\Filament\Espace\Resources\CropOffers\CropOfferResource;
    use App\Support\Curriculum;
    use App\Support\MemberSpaces;

    $railVisible = $isProducer || $isBuyer;
    $spaces = MemberSpaces::for($user);

    // Bandeau d'accueil selon ce que la personne fait VRAIMENT ici (retour client : un
    // producteur n'a pas à lire « reprenez votre apprentissage »).
    [$heroTitle, $heroButtons] = match (true) {
        $spaces->isNewcomer() => ['Bienvenue ! Par où voulez-vous commencer ?', []],
        $enrolled->isNotEmpty() => ['Reprenez votre apprentissage là où vous vous êtes arrêté.', [['Mes formations', 'heroicon-m-academic-cap', Catalog::getUrl()]]],
        $pending->isNotEmpty() => ['Votre formation s\'ouvrira dès que votre paiement sera vérifié.', [['Mes formations', 'heroicon-m-academic-cap', Catalog::getUrl()]]],
        $isProducer && $isBuyer => ['Vos offres, vos besoins et vos demandes, réunis ici.', [['Mes offres', 'heroicon-m-cube', CropOfferResource::getUrl()], ['Mes besoins', 'heroicon-m-clipboard-document-list', BuyerNeedResource::getUrl()]]],
        $isProducer => ['Publiez vos produits et répondez aux acheteurs.', [['Mes offres', 'heroicon-m-cube', CropOfferResource::getUrl()]]],
        $isBuyer => ['Trouvez les produits dont vous avez besoin, directement auprès des producteurs.', [['Voir les producteurs', 'heroicon-m-magnifying-glass', route('producers.index')]]],
        default => ['Découvrez nos formations pour développer votre activité.', [['Voir les formations', 'heroicon-m-academic-cap', Catalog::getUrl()]]],
    };
    $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');
    $cell = 'px-4 py-3 text-gray-950 dark:text-white';
    $muted = 'px-4 py-3 text-gray-500 dark:text-gray-400';
@endphp

<x-filament-panels::page>
    <div @class(['grid grid-cols-1 gap-6', 'lg:grid-cols-3' => $railVisible])>
        <div @class(['flex flex-col gap-6', 'lg:col-span-2' => $railVisible])>

            {{-- Messages reçus : la toute première chose vue à la connexion (Phase 17). --}}
            @if ($railVisible && $unreadMessages->isNotEmpty())
                <section class="rounded-xl bg-amber-50 p-5 ring-2 ring-amber-400/70 dark:bg-amber-400/10 dark:ring-amber-400/40">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="flex items-center gap-2 text-base font-semibold text-gray-950 dark:text-white">
                            <x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="size-5 text-amber-600" />
                            {{ $unreadMessages->count() }} nouveau{{ $unreadMessages->count() > 1 ? 'x' : '' }} message{{ $unreadMessages->count() > 1 ? 's' : '' }}
                        </h2>
                        <x-filament::button size="sm" color="gray" wire:click="markAllMessagesRead">Tout marquer comme lu</x-filament::button>
                    </div>
                    <ul class="flex flex-col gap-2">
                        @foreach ($unreadMessages as $notification)
                            <li wire:key="msg-{{ $notification->id }}">
                                <button type="button" wire:click="openMessage('{{ $notification->id }}')"
                                        class="flex w-full items-center justify-between gap-4 rounded-lg bg-white px-4 py-3 text-start shadow-sm ring-1 ring-gray-950/5 transition hover:ring-amber-400 dark:bg-gray-900 dark:ring-white/10">
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-gray-950 dark:text-white">{{ $notification->data['message'] ?? $notification->data['title'] ?? 'Nouveau message' }}</span>
                                        <span class="text-xs text-gray-500">{{ $notification->created_at->diffForHumans() }}</span>
                                    </span>
                                    <x-filament::icon icon="heroicon-m-chevron-right" class="size-5 shrink-0 text-gray-400" />
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Bandeau d'accueil --}}
            <section class="relative overflow-hidden rounded-xl bg-gradient-to-br from-primary-600 to-primary-900 p-6 text-white shadow-sm">
                <div class="flex items-center justify-between gap-6">
                    <div class="max-w-xl">
                        <p class="text-lg font-semibold">{{ $heroTitle }}</p>
                        <p class="mt-1 text-sm text-white/80">« Chaque jour est une nouvelle opportunité de progresser ! »</p>
                        @if ($heroButtons)
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($heroButtons as [$label, $icon, $href])
                                    <x-filament::button tag="a" :href="$href" color="gray" :icon="$icon">{{ $label }}</x-filament::button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <img src="{{ $user->avatarUrl() ?? asset('img/producteur-agent.jpg') }}" alt="" class="hidden size-24 shrink-0 rounded-full object-cover ring-4 ring-white/30 sm:block">
                </div>
            </section>

            {{-- Compte tout neuf : trois portes d'entrée claires plutôt qu'un menu chargé. --}}
            @if ($spaces->isNewcomer())
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    @foreach ([
                        ['heroicon-o-academic-cap', 'Me former', 'Des formations pratiques sur la culture, la transformation et la vente.', 'Voir les formations', Catalog::getUrl(['onglet' => 'explorer'])],
                        ['heroicon-o-sparkles', 'Vendre mes produits', 'Activez votre espace producteur pour publier vos offres et recevoir des commandes.', 'Devenir producteur', ProducerProfileSettings::getUrl()],
                        ['heroicon-o-shopping-bag', 'Acheter des produits', 'Activez votre espace acheteur pour publier vos besoins et contacter des producteurs.', 'Devenir acheteur', BuyerProfileSettings::getUrl()],
                    ] as [$icon, $heading, $text, $cta, $href])
                        <div class="flex flex-col gap-3 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                            <span class="flex size-10 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-400/10 dark:text-primary-400">
                                <x-filament::icon :icon="$icon" class="size-6" />
                            </span>
                            <p class="font-semibold text-gray-950 dark:text-white">{{ $heading }}</p>
                            <p class="text-sm text-gray-500">{{ $text }}</p>
                            <x-filament::button tag="a" :href="$href" color="gray" class="mt-auto">{{ $cta }}</x-filament::button>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Formations suivies --}}
            @if ($enrolled->isNotEmpty())
                <x-filament::section heading="Mes formations" icon="heroicon-o-academic-cap">
                    <x-slot name="afterHeader">
                        <x-filament::link :href="Catalog::getUrl()" size="sm">Tout voir</x-filament::link>
                    </x-slot>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach ($enrolled as $enrollment)
                            @php
                                $formation = $enrollment->formation;
                                $curriculum = Curriculum::for($formation, $user);
                                $progress = $curriculum->progress();
                                $resume = $curriculum->resumeLesson();
                            @endphp
                            <div class="flex flex-col gap-3 rounded-lg p-4 ring-1 ring-gray-950/5 dark:ring-white/10" wire:key="enr-{{ $enrollment->id }}">
                                <div class="flex gap-3">
                                    @if ($formation->imageUrl())
                                        <img src="{{ $formation->imageUrl() }}" alt="" class="h-16 w-20 shrink-0 rounded-lg object-cover">
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-semibold text-gray-950 dark:text-white">{{ $formation->title }}</p>
                                        <p class="text-xs text-gray-500">{{ $progress['done'] }}/{{ $progress['total'] }} leçons · {{ $progress['pct'] }} %</p>
                                    </div>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                    <div class="h-full rounded-full bg-primary-600" style="width: {{ $progress['pct'] }}%"></div>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="truncate text-xs text-gray-500">{{ $resume && $progress['pct'] < 100 ? 'Suivant : '.$resume->title : 'Formation terminée 🎉' }}</span>
                                    <x-filament::button size="sm" tag="a" :href="CoursePlayer::getUrl(['formation' => $formation]).($resume ? '?lecon='.$resume->id : '')">
                                        {{ $progress['done'] === 0 ? 'Commencer' : ($progress['pct'] >= 100 ? 'Revoir' : 'Continuer') }}
                                    </x-filament::button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            @endif

            @if ($pending->isNotEmpty())
                <x-filament::section heading="Paiement en cours de vérification" icon="heroicon-o-clock" icon-color="warning"
                    description="Votre accès s'active dès que notre équipe a vérifié le paiement (généralement sous quelques heures).">
                    <ul class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($pending as $enrollment)
                            <li class="flex items-center justify-between gap-3 py-2 text-sm">
                                <span class="text-gray-950 dark:text-white">{{ $enrollment->formation->title }}</span>
                                <x-espace::status :status="$enrollment->status" />
                            </li>
                        @endforeach
                    </ul>
                </x-filament::section>
            @endif

            {{-- Espace producteur --}}
            @if ($isProducer)
                <section class="flex flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-lg font-semibold text-gray-950 dark:text-white">Espace producteur — {{ $producerProfile->business_name }}</h2>
                        <x-filament::button size="sm" color="gray" tag="a" :href="CropOfferResource::getUrl()" icon="heroicon-m-cube">Mes offres</x-filament::button>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <x-espace::stat label="Produits publiés" :value="$producerOffersPublishedCount" :hint="$producerOffersTotalCount.' au total'" icon="heroicon-o-cube" :href="CropOfferResource::getUrl()" />
                        <x-espace::stat label="Demandes reçues" :value="$producerRequestsReceivedCount" :hint="$producerRequestsPendingCount.' en attente'" icon="heroicon-o-link" color="info" :href="ProducerRequests::getUrl()" />
                        <x-espace::stat label="Accords en cours" :value="$producerCollaborationsOngoing" :hint="$producerCollaborationsDone.' terminé(s)'" icon="heroicon-o-hand-raised" color="purple" />
                        <x-espace::stat label="Note moyenne" :value="$producerAverageRating ? number_format((float) $producerAverageRating, 1, ',', ' ').'/5' : '—'" :hint="$producerReviewsCount.' avis'" icon="heroicon-o-star" color="warning" />
                        {{-- Anciennes commandes (avant le parcours en 4 étapes) : seulement s'il en reste. --}}
                        @if ($producerCropOrdersActiveCount > 0)
                            <x-espace::stat label="Anciennes commandes" :value="$producerCropOrdersActiveCount" :hint="$producerCropOrdersPendingCount.' en attente de réponse'" icon="heroicon-o-shopping-cart" color="danger" :href="Orders::getUrl()" />
                        @endif
                    </div>

                    @if ($producerReceivedRequests->isNotEmpty())
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Demandes des acheteurs</h3>
                                <x-filament::link :href="ProducerRequests::getUrl()" size="sm">Toutes les demandes</x-filament::link>
                            </div>
                            <x-espace::table :headers="['Produit', 'Acheteur', 'Statut', 'Date', '']">
                                @foreach ($producerReceivedRequests as $request)
                                    <tr wire:key="dash-received-req-{{ $request->id }}">
                                        <td class="{{ $cell }} font-medium">{{ $request->productLabel() }}</td>
                                        <td class="{{ $muted }}">{{ $request->buyerProfile->company_name ?: 'Acheteur' }}</td>
                                        <td class="px-4 py-3"><x-espace::status :status="$request->status" /></td>
                                        <td class="{{ $muted }}">{{ $request->updated_at->format('d/m/Y') }}</td>
                                        <td class="px-4 py-3 text-end"><x-filament::link :href="ConnectionRequestDetail::getUrl(['connectionRequest' => $request])" size="sm">Voir</x-filament::link></td>
                                    </tr>
                                @endforeach
                            </x-espace::table>
                        </div>
                    @endif

                    @if ($producerCropOrdersActive->isNotEmpty())
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Anciennes commandes en cours</h3>
                                <x-filament::link :href="Orders::getUrl()" size="sm">Toutes les commandes</x-filament::link>
                            </div>
                            <x-espace::table :headers="['Produit', 'Quantité', 'Acheteur', 'Statut', 'Date', '']">
                                @foreach ($producerCropOrdersActive as $order)
                                    <tr wire:key="dash-crop-order-p-{{ $order->id }}">
                                        <td class="{{ $cell }} font-medium">{{ $order->product_name }}</td>
                                        <td class="{{ $muted }}">{{ $qty($order->requested_quantity) }} {{ $order->requested_unit }}</td>
                                        <td class="{{ $muted }}">{{ $order->buyerProfile->company_name ?: 'Acheteur' }}</td>
                                        <td class="px-4 py-3"><x-espace::status :status="$order->status" /></td>
                                        <td class="{{ $muted }}">{{ $order->updated_at->format('d/m/Y') }}</td>
                                        <td class="px-4 py-3 text-end"><x-filament::link :href="CropOrderDetail::getUrl(['cropOrder' => $order])" size="sm">Voir</x-filament::link></td>
                                    </tr>
                                @endforeach
                            </x-espace::table>
                        </div>
                    @endif

                    @if ($producerActiveItems->isNotEmpty())
                        <div class="flex flex-col gap-2">
                            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Mes affaires en cours</h3>
                            <x-espace::table :headers="['Produit', 'Partenaire', 'Statut', '']">
                                @foreach ($producerActiveItems as $item)
                                    <tr wire:key="dash-producer-{{ $item['url'] }}">
                                        <td class="{{ $cell }} font-medium">{{ $item['label'] }}</td>
                                        <td class="{{ $muted }}">{{ $item['otherParty'] }}</td>
                                        <td class="px-4 py-3"><x-espace::status :status="$item['status']" /></td>
                                        <td class="px-4 py-3 text-end"><x-filament::link :href="$item['url']" size="sm">Voir</x-filament::link></td>
                                    </tr>
                                @endforeach
                            </x-espace::table>
                        </div>
                    @endif
                </section>
            @endif

            {{-- Espace acheteur --}}
            @if ($isBuyer)
                <section class="flex flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-lg font-semibold text-gray-950 dark:text-white">Espace acheteur</h2>
                        <div class="flex flex-wrap gap-2">
                            <x-filament::button size="sm" color="gray" tag="a" :href="BuyerNeedResource::getUrl()" icon="heroicon-m-clipboard-document-list">Mes besoins</x-filament::button>
                            <x-filament::button size="sm" color="gray" tag="a" :href="Favorites::getUrl()" icon="heroicon-m-heart">Mes favoris</x-filament::button>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <x-espace::stat label="Besoins publiés" :value="$buyerNeedsOpenCount" :hint="$buyerNeedsTotalCount.' au total'" icon="heroicon-o-clipboard-document-list" :href="BuyerNeedResource::getUrl()" />
                        <x-espace::stat label="Demandes reçues" :value="$buyerRequestsReceivedCount" :hint="$buyerRequestsPendingCount.' en attente'" icon="heroicon-o-link" color="info" :href="BuyerRequests::getUrl()" />
                        <x-espace::stat label="Accords en cours" :value="$buyerCollaborationsOngoing" :hint="$buyerCollaborationsDone.' terminé(s)'" icon="heroicon-o-hand-raised" color="purple" />
                        <x-espace::stat label="Producteurs favoris" :value="$buyerFavoritesCount" icon="heroicon-o-heart" color="warning" :href="Favorites::getUrl()" />
                    </div>

                    @if ($buyerCropOrdersActive->isNotEmpty())
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Mes anciennes commandes en cours</h3>
                                <x-filament::link :href="Orders::getUrl()" size="sm">Toutes mes commandes</x-filament::link>
                            </div>
                            <x-espace::table :headers="['Produit', 'Quantité', 'Producteur', 'Statut', 'Date', '']">
                                @foreach ($buyerCropOrdersActive as $order)
                                    <tr wire:key="dash-crop-order-b-{{ $order->id }}">
                                        <td class="{{ $cell }} font-medium">{{ $order->product_name }}</td>
                                        <td class="{{ $muted }}">{{ $qty($order->requested_quantity) }} {{ $order->requested_unit }}</td>
                                        <td class="{{ $muted }}">{{ $order->producerProfile->business_name }}</td>
                                        <td class="px-4 py-3"><x-espace::status :status="$order->status" /></td>
                                        <td class="{{ $muted }}">{{ $order->updated_at->format('d/m/Y') }}</td>
                                        <td class="px-4 py-3 text-end"><x-filament::link :href="CropOrderDetail::getUrl(['cropOrder' => $order])" size="sm">Voir</x-filament::link></td>
                                    </tr>
                                @endforeach
                            </x-espace::table>
                        </div>
                    @endif

                    @if ($buyerActiveItems->isNotEmpty())
                        <div class="flex flex-col gap-2">
                            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Mes affaires en cours</h3>
                            <x-espace::table :headers="['Produit', 'Partenaire', 'Statut', '']">
                                @foreach ($buyerActiveItems as $item)
                                    <tr wire:key="dash-buyer-{{ $item['url'] }}">
                                        <td class="{{ $cell }} font-medium">{{ $item['label'] }}</td>
                                        <td class="{{ $muted }}">{{ $item['otherParty'] }}</td>
                                        <td class="px-4 py-3"><x-espace::status :status="$item['status']" /></td>
                                        <td class="px-4 py-3 text-end"><x-filament::link :href="$item['url']" size="sm">Voir</x-filament::link></td>
                                    </tr>
                                @endforeach
                            </x-espace::table>
                        </div>
                    @endif

                    @if ($buyerRecentOffers->isNotEmpty())
                        <div class="flex flex-col gap-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Offres récentes des producteurs</h3>
                                <x-filament::link :href="route('products.index')" size="sm">Tout le catalogue</x-filament::link>
                            </div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($buyerRecentOffers as $offer)
                                    <x-espace::offer-card :offer="$offer" wire:key="dash-offer-{{ $offer->id }}" />
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>
            @endif

            @if ($railVisible && $connectUnreadNotificationsCount > $unreadMessages->count())
                <div class="flex items-center gap-3 rounded-xl bg-white px-4 py-3 text-sm text-gray-600 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-300 dark:ring-white/10">
                    <x-filament::icon icon="heroicon-o-bell" class="size-5 text-gray-400" />
                    {{ $connectUnreadNotificationsCount - $unreadMessages->count() }} autre(s) notification(s) non lue(s) — voir la cloche en haut de page.
                </div>
            @endif

            @if ($events->isNotEmpty())
            <x-filament::section heading="Prochains événements" icon="heroicon-o-calendar-days">
                @if ($spaces->showCommunity())
                    <x-slot name="afterHeader">
                        <x-filament::link :href="Community::getUrl()" size="sm">Communauté</x-filament::link>
                    </x-slot>
                @endif
                    <ul class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($events as $event)
                            <li class="flex items-center gap-3 py-2.5">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-400/10 dark:text-primary-400">
                                    <x-filament::icon icon="heroicon-o-calendar" class="size-5" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-gray-950 dark:text-white">{{ $event->title }}</span>
                                    <span class="text-xs text-gray-500">{{ $event->date_label ?: $event->starts_at?->format('d/m/Y') }} · {{ $event->type }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
            </x-filament::section>
            @endif

        </div>

        @if ($railVisible)
            <aside class="flex flex-col gap-4">
                @if ($isProducer)
                    <x-filament::section compact>
                        <div class="flex flex-col gap-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-2 font-semibold text-gray-950 dark:text-white">
                                    <x-filament::icon icon="heroicon-o-sparkles" class="size-5 text-primary-600" /> Votre espace producteur
                                </span>
                                <x-filament::badge color="success">Actif</x-filament::badge>
                            </div>
                            <p class="text-sm text-gray-500">Publiez vos produits, trouvez des acheteurs et développez votre activité.</p>
                            <x-filament::button tag="a" :href="CropOfferResource::getUrl()" class="w-full">Gérer mes offres</x-filament::button>
                        </div>
                    </x-filament::section>
                @endif

                @if ($isBuyer)
                    <x-filament::section compact>
                        <div class="flex flex-col gap-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-2 font-semibold text-gray-950 dark:text-white">
                                    <x-filament::icon icon="heroicon-o-shopping-bag" class="size-5 text-primary-600" /> Votre espace acheteur
                                </span>
                                <x-filament::badge color="success">Actif</x-filament::badge>
                            </div>
                            <p class="text-sm text-gray-500">Trouvez des produits, contactez des producteurs et suivez vos commandes.</p>
                            <x-filament::button tag="a" :href="route('producers.index')" class="w-full">Voir les producteurs</x-filament::button>
                        </div>
                    </x-filament::section>
                @endif

                <x-filament::section compact>
                    <div class="flex flex-col gap-3">
                        <span class="flex items-center gap-2 font-semibold text-gray-950 dark:text-white">
                            <x-filament::icon icon="heroicon-o-chat-bubble-left-ellipsis" class="size-5 text-primary-600" /> Communauté
                        </span>
                        <p class="text-sm text-gray-500">
                            {{ $communityPostsThisWeekCount }} nouvelle{{ $communityPostsThisWeekCount > 1 ? 's' : '' }} publication{{ $communityPostsThisWeekCount > 1 ? 's' : '' }} cette semaine. Échangez, partagez et apprenez ensemble.
                        </p>
                        <x-filament::button color="gray" tag="a" :href="Community::getUrl()" class="w-full">Voir les échanges</x-filament::button>
                    </div>
                </x-filament::section>

                <x-filament::section compact heading="Raccourcis">
                    <div class="grid grid-cols-2 gap-2">
                        @php
                            $shortcuts = array_filter([
                                $isProducer ? ['Publier un produit', 'heroicon-o-plus-circle', CropOfferResource::getUrl('create')] : null,
                                (! $isProducer && $isBuyer) ? ['Publier un besoin', 'heroicon-o-plus-circle', BuyerNeedResource::getUrl('create')] : null,
                                ['Mes commandes', 'heroicon-o-shopping-cart', Orders::getUrl()],
                                ['Mes demandes', 'heroicon-o-chat-bubble-left-right', $isProducer ? ProducerRequests::getUrl() : BuyerRequests::getUrl()],
                                ['Mon compte', 'heroicon-o-user-circle', Account::getUrl()],
                            ]);
                        @endphp
                        @foreach ($shortcuts as [$label, $icon, $href])
                            <a href="{{ $href }}" wire:navigate class="flex flex-col items-center gap-2 rounded-lg p-3 text-center text-xs font-medium text-gray-700 ring-1 ring-gray-950/5 transition hover:bg-gray-50 hover:text-primary-600 dark:text-gray-200 dark:ring-white/10 dark:hover:bg-white/5">
                                <x-filament::icon :icon="$icon" class="size-6 text-primary-600" />
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </x-filament::section>
            </aside>
        @endif
    </div>
</x-filament-panels::page>
