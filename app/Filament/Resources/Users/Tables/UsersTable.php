<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Filament\Resources\Users\Actions\MemberActions;
use App\Filament\Support\InitialsAvatarProvider;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['producerProfile', 'buyerProfile'])
                ->withCount(['enrollments as validated_count' => fn ($q) => $q->where('status', EnrollmentStatus::Validee)]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('avatar')
                    ->label('')
                    ->state(fn (User $record): string => $record->avatarUrl() ?? InitialsAvatarProvider::for($record->initials()))
                    ->circular()
                    ->imageSize(36),
                TextColumn::make('name')
                    ->label('Membre')
                    ->searchable(['name', 'email', 'phone'])
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (User $record): ?string => collect([$record->phone, $record->email])->filter()->implode(' · ') ?: null),
                TextColumn::make('role')->label('Rôle')->badge()->color(fn (UserRole $state) => $state === UserRole::Admin ? 'primary' : 'gray'),
                TextColumn::make('spaces')
                    ->label('Espaces')
                    ->state(fn (User $record): array => array_values(array_filter([
                        $record->producerProfile ? 'Producteur' : null,
                        $record->buyerProfile ? 'Acheteur' : null,
                    ])))
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),
                TextColumn::make('city')->label('Ville')->searchable()->sortable()->toggleable(),
                TextColumn::make('validated_count')->label('Formations')->sortable()->alignCenter(),
                TextColumn::make('delivery_strikes')
                    ->label('Pénalités')
                    ->badge()
                    ->color(fn (int $state) => $state >= 2 ? 'danger' : ($state ? 'warning' : 'gray'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('created_at')->label('Inscrit le')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')->label('Rôle')->options(UserRole::class),
                SelectFilter::make('status')->label('Statut')->options(UserStatus::class),
                TernaryFilter::make('producer')
                    ->label('Producteur')
                    ->queries(
                        true: fn (Builder $query) => $query->whereHas('producerProfile'),
                        false: fn (Builder $query) => $query->whereDoesntHave('producerProfile'),
                    ),
                TernaryFilter::make('buyer')
                    ->label('Acheteur')
                    ->queries(
                        true: fn (Builder $query) => $query->whereHas('buyerProfile'),
                        false: fn (Builder $query) => $query->whereDoesntHave('buyerProfile'),
                    ),
            ])
            ->recordActions([
                ViewAction::make()->label('Fiche'),
                ActionGroup::make([
                    MemberActions::resetPassword(),
                    MemberActions::clearDeliveryStrikes(),
                    MemberActions::toggleRole(),
                    MemberActions::toggleSuspend(),
                    MemberActions::delete(),
                ]),
            ])
            ->emptyStateHeading('Aucun membre ne correspond')
            ->emptyStateIcon('heroicon-o-users');
    }
}
