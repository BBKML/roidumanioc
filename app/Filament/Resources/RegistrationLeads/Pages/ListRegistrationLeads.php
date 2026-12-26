<?php

namespace App\Filament\Resources\RegistrationLeads\Pages;

use App\Actions\ImportRegistrationLeads;
use App\Enums\RegistrationLeadStatus;
use App\Filament\Resources\RegistrationLeads\RegistrationLeadResource;
use App\Models\RegistrationForm;
use App\Models\RegistrationLead;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ListRegistrationLeads extends ListRecords
{
    protected static string $resource = RegistrationLeadResource::class;

    public function getTabs(): array
    {
        $tabs = [];

        foreach (RegistrationLeadStatus::cases() as $status) {
            $count = RegistrationLead::where('status', $status)->count();
            $tabs[$status->value] = Tab::make($status->label())
                ->badge($count ?: null)
                ->badgeColor($status === RegistrationLeadStatus::Nouveau ? 'warning' : 'gray')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tabs + ['tous' => Tab::make('Tous')];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return RegistrationLeadStatus::Nouveau->value;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')->label('Importer un fichier')->icon('heroicon-m-arrow-up-tray')
                ->modalHeading('Importer des prospects')
                ->modalDescription(new HtmlString('Fichier CSV (séparateur « ; » ou « , »). Les doublons (même e-mail ou même téléphone dans la campagne) sont ignorés. <a class="text-primary-600 underline" href="'.e(route('admin.registration-leads.template')).'">Télécharger le modèle</a>'))
                ->modalSubmitActionLabel('Importer')
                ->schema([
                    Select::make('registration_form_id')->label('Campagne')->required()
                        ->options(fn () => RegistrationForm::orderBy('title')->pluck('title', 'id'))
                        ->default(fn () => $this->tableFilters['registration_form_id']['value'] ?? null),
                    FileUpload::make('file')->label('Fichier CSV')->required()
                        ->storeFiles(false)
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                        ->maxSize(5120),
                ])
                ->action(function (array $data, ImportRegistrationLeads $importer): void {
                    $form = RegistrationForm::findOrFail($data['registration_form_id']);
                    $file = $data['file'];
                    if (is_array($file)) {
                        $file = reset($file);
                    }

                    if (! $file instanceof TemporaryUploadedFile) {
                        Notification::make()->danger()->title('Fichier introuvable, réessayez.')->send();

                        return;
                    }

                    $result = $importer->handle($form, $file);

                    $body = "{$result['duplicates']} doublon(s) ignoré(s).";
                    if ($result['errors']) {
                        $body .= ' '.count($result['errors']).' ligne(s) en erreur : '.implode(' · ', array_slice($result['errors'], 0, 5));
                    }

                    Notification::make()
                        ->title("{$result['created']} prospect(s) importé(s)")
                        ->body($body)
                        ->status($result['errors'] ? 'warning' : 'success')
                        ->persistent($result['errors'] !== [])
                        ->send();
                }),
            ActionGroup::make([
                Action::make('export')->label('Exporter la liste affichée (CSV)')->icon('heroicon-m-arrow-down-tray')
                    ->url(fn (): string => route('admin.registration-leads.export', array_filter([
                        'status' => $this->activeTab,
                        'form' => $this->tableFilters['registration_form_id']['value'] ?? null,
                        'search' => $this->tableSearch ?: null,
                    ]))),
                Action::make('template')->label('Modèle d\'import (CSV)')->icon('heroicon-m-document-arrow-down')
                    ->url(fn (): string => route('admin.registration-leads.template')),
            ])->label('Exporter')->icon('heroicon-m-arrow-down-tray')->button()->color('gray'),
        ];
    }
}
