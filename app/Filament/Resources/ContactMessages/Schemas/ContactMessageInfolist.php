<?php

namespace App\Filament\Resources\ContactMessages\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ContactMessageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make(fn ($record) => $record->subject ?: 'Message')
                    ->icon('heroicon-o-envelope-open')
                    ->columnSpan(2)
                    ->schema([
                        TextEntry::make('message')->hiddenLabel()->prose()->formatStateUsing(fn ($state) => nl2br(e($state)))->html(),
                        TextEntry::make('admin_note')->label('Note interne')->placeholder('Aucune note')->color('gray'),
                    ]),
                Section::make('Expéditeur')
                    ->icon('heroicon-o-user')
                    ->columnSpan(1)
                    ->schema([
                        TextEntry::make('name')->label('Nom')->weight('bold'),
                        TextEntry::make('email')->label('E-mail')->copyable()->placeholder('—'),
                        TextEntry::make('phone')->label('Téléphone')->copyable()->placeholder('—'),
                        TextEntry::make('status')->label('Statut')->badge(),
                        TextEntry::make('created_at')->label('Reçu le')->dateTime('d/m/Y à H:i'),
                        TextEntry::make('replied_at')->label('Répondu le')->dateTime('d/m/Y à H:i')->placeholder('—'),
                        TextEntry::make('handledBy.name')->label('Traité par')->placeholder('—'),
                    ]),
            ]);
    }
}
