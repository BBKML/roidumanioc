<?php

namespace App\Filament\Espace\Concerns;

use App\Enums\PaymentMethod;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Component;

/**
 * Champs d'une déclaration de paiement manuel (formation, produit de la boutique) : moyen,
 * montant envoyé, n° de transaction, capture du reçu. Mêmes règles que l'ancien espace ;
 * la capture n'est PAS enregistrée par Filament (`storeFiles(false)`) — c'est
 * `DeclarePayment` qui la range sur le disque privé et calcule son empreinte.
 */
trait DeclaresManualPayment
{
    /**
     * @return array<int, Component|Field>
     */
    protected function manualPaymentFields(): array
    {
        return [
            ToggleButtons::make('method')
                ->label('Moyen de paiement')
                ->options(collect(PaymentMethod::cases())->mapWithKeys(fn (PaymentMethod $m) => [$m->value => $m->label()])->all())
                ->in(collect(PaymentMethod::cases())->map->value->all())
                ->inline()
                ->required()
                ->live(),
            TextInput::make('declared_amount')
                ->label('Montant envoyé')
                ->helperText('Le montant réellement envoyé — l\'équipe le compare au montant attendu.')
                ->integer()
                ->minValue(1)
                ->suffix('FCFA')
                ->required(),
            TextInput::make('transaction_id')
                ->label('N° de transaction (facultatif)')
                ->helperText('Visible sur le SMS ou le reçu — accélère la vérification.')
                ->maxLength(60),
            FileUpload::make('proof')
                ->label('Capture du reçu')
                ->helperText('Capture d\'écran ou photo du reçu (JPG, PNG ou WebP, 5 Mo maximum). Elle n\'est visible que par vous et l\'équipe.')
                ->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(5120)
                ->storeFiles(false)
                ->required(),
        ];
    }
}
