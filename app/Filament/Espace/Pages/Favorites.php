<?php

namespace App\Filament\Espace\Pages;

use App\Filament\Espace\Concerns\RequiresBuyerProfile;
use App\Filament\Espace\Support\EspacePage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Producteurs favoris de l'acheteur (§11), mis de côté depuis le catalogue public. Non
 * paginée — un membre en a toujours un nombre borné.
 */
class Favorites extends EspacePage
{
    use RequiresBuyerProfile;

    protected static ?string $slug = 'acheteur/favoris';

    protected static ?string $title = 'Mes favoris';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'Espace acheteur';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.espace.pages.favorites';

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) auth()->user()?->isBuyer();
    }

    public function getSubheading(): ?string
    {
        return 'Les producteurs que vous avez mis de côté depuis le catalogue public.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('browse')
                ->label('Parcourir les producteurs')
                ->icon('heroicon-m-magnifying-glass')
                ->color('gray')
                ->url(route('producers.index')),
        ];
    }

    public function unfavoriteAction(): Action
    {
        return Action::make('unfavorite')
            ->label('Retirer')
            ->icon('heroicon-m-heart')
            ->color('danger')
            ->size('sm')
            ->link()
            ->requiresConfirmation()
            ->modalHeading('Retirer ce producteur de vos favoris ?')
            ->modalSubmitActionLabel('Retirer')
            ->action(function (array $arguments): void {
                Auth::user()->favoriteProducers()->detach((int) ($arguments['producer'] ?? 0));

                Notification::make()->title('Retiré des favoris.')->success()->send();
            });
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'favorites' => Auth::user()->favoriteProducers()
                ->withAvg('receivedReviews as avg_rating', 'rating')
                ->withCount('receivedReviews as reviews_count')
                ->with(['cropOffers' => fn ($q) => $q->published()->latest()->limit(3)])
                ->orderByDesc('favorites.created_at')
                ->get(),
        ];
    }
}
