<?php

namespace App\Filament\Resources\SiteContents\Pages;

use App\Filament\Resources\SiteContents\SiteContentResource;
use App\Models\SiteContent;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Builder;

/**
 * Liste « Contenu du site » : trois onglets (Accueil / Pages du site / Réglages généraux),
 * « Ajouter un bloc » en haut de page.
 */
class ListSiteContents extends ListRecords
{
    protected static string $resource = SiteContentResource::class;

    public function getTitle(): string
    {
        return 'Contenu du site';
    }

    public function getSubheading(): ?string
    {
        return match ($this->activeTab) {
            'pages' => 'Le bandeau et les textes de chaque page, et les blocs que vous y avez ajoutés. Décochez « Affiché » pour retirer un bloc du site sans le perdre.',
            'general' => 'Ce qui apparaît sur tout le site : référencement Google, en-tête et menu, pied de page et contact, pages d\'erreur.',
            default => 'Les blocs de la page d\'accueil, dans l\'ordre de la page. « Changer l\'ordre » permet de les faire glisser ; décochez « Affiché » pour retirer un bloc du site sans le perdre. Chaque modification met le site à jour immédiatement.',
        };
    }

    public function getTabs(): array
    {
        return collect(SiteContentResource::TABS)
            ->map(fn (array $tab): Tab => Tab::make($tab['label'])
                ->icon($tab['icon'])
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('page', $tab['pages'])))
            ->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addBlock')
                ->label('Ajouter un bloc')
                ->icon('heroicon-m-plus')
                ->modalHeading('Ajouter un bloc')
                ->modalDescription('Un bloc simple dans le style du site : un titre, un texte, une photo et un bouton si vous voulez. Vous le remplirez à l\'étape suivante.')
                ->modalSubmitActionLabel('Créer le bloc')
                ->schema([
                    Select::make('page')->label('Sur quelle page ?')
                        ->options(SiteContentResource::blockPageOptions())
                        ->in(array_keys(SiteContent::BLOCK_PAGES))
                        ->default(fn (): ?string => $this->activeTab === 'pages' ? null : 'home')
                        ->required()->live(),
                    Select::make('placement')->label('À quel endroit de la page ?')
                        ->options(SiteContent::PLACEMENTS)
                        ->in(array_keys(SiteContent::PLACEMENTS))
                        ->default('bottom')->selectablePlaceholder(false)
                        ->visible(fn (Get $get): bool => filled($get('page')) && $get('page') !== 'home'),
                    TextInput::make('title')->label('Titre du bloc')->required()->maxLength(400),
                ])
                ->action(function (array $data): void {
                    $block = SiteContent::createBlock($data['page'], $data['placement'] ?? null, ['fr' => $data['title'], 'en' => '']);

                    $this->redirect(SiteContentResource::getUrl('edit', ['record' => $block]));
                }),
        ];
    }
}
