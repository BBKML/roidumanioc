<?php

namespace App\Filament\Resources\NewsletterSubscribers\Pages;

use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Models\NewsletterSubscriber;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListNewsletterSubscribers extends ListRecords
{
    protected static string $resource = NewsletterSubscriberResource::class;

    public function getTabs(): array
    {
        return [
            'actifs' => Tab::make('Abonnés')
                ->badge(NewsletterSubscriber::active()->count() ?: null)->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->active()),
            'desinscrits' => Tab::make('Désinscrits')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('unsubscribed_at')),
            'tous' => Tab::make('Tous'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Exporter les abonnés (CSV)')->icon('heroicon-m-arrow-down-tray')->color('gray')
                ->url(fn (): string => route('admin.newsletter.export')),
            CreateAction::make()->label('Ajouter un abonné')->icon('heroicon-m-plus')
                ->modalHeading('Ajouter un abonné')
                ->schema([
                    TextInput::make('email')->label('E-mail')->email()->required()->maxLength(180)
                        // Comparé en minuscules : c'est la forme stockée (le `unique:` natif
                        // comparerait la saisie brute, sensible à la casse sous SQLite).
                        ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                            if (NewsletterSubscriber::where('email', mb_strtolower(trim((string) $value)))->exists()) {
                                $fail('Cette adresse est déjà dans la liste.');
                            }
                        }),
                ])
                ->mutateDataUsing(fn (array $data): array => [
                    'email' => mb_strtolower(trim($data['email'])),
                    'source' => 'admin',
                ])
                ->createAnother(false),
        ];
    }
}
