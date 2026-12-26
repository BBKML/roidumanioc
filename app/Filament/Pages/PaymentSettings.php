<?php

namespace App\Filament\Pages;

use App\Models\PaymentSetting;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Comptes de paiement affichés aux clients au moment de payer (Mobile Money, banque, lien
 * international) + frais de livraison de la boutique. Une seule ligne en base
 * (`PaymentSetting::current()`).
 */
class PaymentSettings extends Page
{
    protected string $view = 'filament.pages.payment-settings';

    protected static ?string $slug = 'parametres';

    protected static ?string $title = 'Paramètres de paiement';

    protected static ?string $navigationLabel = 'Paramètres de paiement';

    protected static string|UnitEnum|null $navigationGroup = 'Gestion';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 4;

    /** @var array<string, mixed> */
    public ?array $data = [];

    private const FIELDS = [
        'whatsapp', 'wave', 'orange', 'mtn', 'moov', 'bank_name', 'rib', 'intl_link',
        'delivery_fee', 'delivery_note',
    ];

    public function mount(): void
    {
        $this->form->fill(PaymentSetting::current()->only(self::FIELDS));
    }

    public function getSubheading(): ?string
    {
        return 'Visibles par le client au moment de payer. Le nom, les textes et les images du site se gèrent dans « Contenu du site ».';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Comptes Mobile Money')->columns(2)->schema([
                    TextInput::make('whatsapp')->label('Numéro WhatsApp (réception des preuves)')->maxLength(30)
                        ->placeholder('2250700000000')->helperText('Format international, sans « + » ni espaces.'),
                    TextInput::make('wave')->label('Wave — n° marchand')->maxLength(60),
                    TextInput::make('orange')->label('Orange Money — n° marchand')->maxLength(60),
                    TextInput::make('mtn')->label('MTN MoMo — n° marchand')->maxLength(60),
                    TextInput::make('moov')->label('Moov Money — n° marchand')->maxLength(60),
                ]),
                Section::make('Banque & international')->columns(2)->schema([
                    TextInput::make('bank_name')->label('Banque')->maxLength(120),
                    TextInput::make('rib')->label('RIB / IBAN')->maxLength(120),
                    TextInput::make('intl_link')->label('Lien de paiement carte / international (Flutterwave, PayPal…)')
                        ->url()->maxLength(255)->columnSpanFull(),
                ]),
                Section::make('Livraison (boutique)')->columns(2)->schema([
                    TextInput::make('delivery_fee')->label('Frais de livraison')->numeric()->integer()
                        ->minValue(0)->maxValue(1_000_000)->suffix('FCFA'),
                    TextInput::make('delivery_note')->label('Note de livraison (affichée au client)')->maxLength(255),
                ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        // Champs vidés = null (comme l'ancien écran), jamais une chaîne vide en base.
        $data = array_map(fn ($value) => $value === '' ? null : $value, $data);

        PaymentSetting::current()->update($data);

        Notification::make()->success()->title('Paramètres de paiement enregistrés')->send();
    }
}
