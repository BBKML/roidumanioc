@php
    use App\Filament\Espace\Pages\BuyerProfileSettings;
    use App\Filament\Espace\Pages\Catalog;
    use App\Filament\Espace\Pages\ProducerProfileSettings;
    use App\Support\MemberSpaces;

    $spaces = MemberSpaces::for($user);
@endphp
<x-filament-panels::page>
    <div class="grid gap-8">
        {{-- Résumé --}}
        <div class="grid gap-4 sm:grid-cols-3">
            @if ($summary)
                <x-espace::stat label="Formations suivies" :value="$summary['formations']" icon="heroicon-o-academic-cap"
                    :hint="'Membre depuis '.($user->joined_at ?? $user->created_at)->translatedFormat('F Y')" />
                @if ($spaces->showOrders())
                    <x-espace::stat label="Commandes" :value="$summary['orders']" icon="heroicon-o-shopping-bag" color="info" />
                @endif
                <x-espace::stat label="Paiements" :value="$summary['payments']" icon="heroicon-o-banknotes" color="purple" />
            @else
                <x-espace::stat label="Rôle" value="Administrateur" icon="heroicon-o-shield-check"
                    hint="La gestion des autres membres se fait dans l'administration." :href="\Filament\Facades\Filament::getPanel('admin')->getUrl()" />
            @endif
        </div>

        <form wire:submit="saveProfile" class="grid gap-4">
            {{ $this->profileForm }}
            <div class="flex justify-end">
                <x-filament::button type="submit" icon="heroicon-m-check" wire:target="saveProfile">Enregistrer mes informations</x-filament::button>
            </div>
        </form>

        @unless ($user->isAdmin())
            {{-- Les espaces producteur / acheteur s'activent ICI (et depuis le tableau de bord
                 d'un compte tout neuf) — plus jamais en accroche permanente dans le menu. --}}
            <div class="grid gap-6 md:grid-cols-2">
                <x-filament::section heading="Profil producteur" icon="heroicon-o-sparkles">
                    @if ($producerProfile)
                        <p class="text-sm text-gray-600 dark:text-gray-400">Votre profil producteur est actif — <b class="text-gray-950 dark:text-white">{{ $producerProfile->business_name }}</b>.</p>
                        <div class="mt-4"><x-filament::button tag="a" color="gray" :href="ProducerProfileSettings::getUrl()">Modifier mon profil producteur</x-filament::button></div>
                    @else
                        <p class="text-sm text-gray-600 dark:text-gray-400">Vendez vos récoltes, boutures, produits transformés, intrants ou animaux d'élevage sur la marketplace.</p>
                        <div class="mt-4"><x-filament::button tag="a" :href="ProducerProfileSettings::getUrl()" icon="heroicon-m-arrow-right" icon-position="after">Devenir producteur</x-filament::button></div>
                    @endif
                </x-filament::section>

                <x-filament::section heading="Profil acheteur" icon="heroicon-o-shopping-cart">
                    @if ($buyerProfile)
                        <p class="text-sm text-gray-600 dark:text-gray-400">Votre profil acheteur est actif ({{ $buyerProfile->buyer_type->label() }}).</p>
                        <div class="mt-4"><x-filament::button tag="a" color="gray" :href="BuyerProfileSettings::getUrl()">Modifier mon profil acheteur</x-filament::button></div>
                    @else
                        <p class="text-sm text-gray-600 dark:text-gray-400">Trouvez des producteurs et passez vos besoins d'achat sur la marketplace.</p>
                        <div class="mt-4"><x-filament::button tag="a" :href="BuyerProfileSettings::getUrl()" icon="heroicon-m-arrow-right" icon-position="after">Devenir acheteur</x-filament::button></div>
                    @endif
                </x-filament::section>
            </div>

            @unless ($spaces->showFormations())
                <x-filament::section heading="Formations" icon="heroicon-o-academic-cap">
                    <p class="text-sm text-gray-600 dark:text-gray-400">Développez votre activité avec nos formations pratiques : culture, transformation, vente.</p>
                    <div class="mt-4"><x-filament::button tag="a" color="gray" :href="Catalog::getUrl(['onglet' => 'explorer'])" icon="heroicon-m-arrow-right" icon-position="after">Découvrir nos formations</x-filament::button></div>
                </x-filament::section>
            @endunless
        @endunless

        <form wire:submit="savePassword" class="grid gap-4">
            {{ $this->passwordForm }}
            <div class="flex justify-end">
                <x-filament::button type="submit" color="gray" icon="heroicon-m-key" wire:target="savePassword">Changer le mot de passe</x-filament::button>
            </div>
        </form>

        @if ($user->isAdmin())
            {{ $this->twoFactorForm }}
        @endif

        <x-filament::section heading="Supprimer mon compte" icon="heroicon-o-exclamation-triangle" icon-color="danger" aside
            description="Action définitive : vos accès aux formations et votre historique seront perdus.">
            @if ($user->isLastActiveAdmin())
                <p class="text-sm text-gray-500">Vous êtes le dernier administrateur actif — la suppression est bloquée.</p>
            @else
                <x-espace::action :action="$this->deleteAccountAction" />
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
