<?php

namespace App\Filament\Resources\ContactMessages\Tables;

use App\Enums\ContactMessageStatus;
use App\Filament\Resources\ContactMessages\Actions\ContactMessageActions;
use App\Models\ContactMessage;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class ContactMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordClasses(fn (ContactMessage $record): ?string => $record->status === ContactMessageStatus::Nouveau ? 'rdm-row-unread' : null)
            ->columns([
                TextColumn::make('name')
                    ->label('De')
                    ->searchable(['name', 'email', 'phone'])
                    ->weight(fn (ContactMessage $record) => $record->status === ContactMessageStatus::Nouveau ? 'bold' : null)
                    ->description(fn (ContactMessage $record): ?string => $record->email ?: $record->phone),
                TextColumn::make('subject')
                    ->label('Message')
                    ->searchable(['subject', 'message'])
                    ->weight(fn (ContactMessage $record) => $record->status === ContactMessageStatus::Nouveau ? 'bold' : null)
                    ->description(fn (ContactMessage $record): string => $record->excerpt(90))
                    ->wrap(),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('created_at')->label('Reçu')->since()->sortable()
                    ->tooltip(fn (ContactMessage $record): string => $record->created_at->format('d/m/Y H:i')),
            ])
            ->recordActions([
                ViewAction::make()->label('Ouvrir'),
                ActionGroup::make([
                    ContactMessageActions::reply(),
                    ContactMessageActions::whatsapp(),
                    ContactMessageActions::markHandled(),
                    ContactMessageActions::markSpam(),
                    ContactMessageActions::reopen(),
                    ContactMessageActions::delete(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulkHandled')
                        ->label('Marquer traités')
                        ->icon('heroicon-m-check')
                        ->action(fn (Collection $records) => $records->each->markHandled(auth()->user()))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('bulkSpam')
                        ->label('Classer en spam')
                        ->icon('heroicon-m-no-symbol')
                        ->color('danger')
                        ->action(fn (Collection $records) => $records->each->markSpam(auth()->user()))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Aucun message dans cette vue')
            ->emptyStateIcon('heroicon-o-inbox');
    }
}
