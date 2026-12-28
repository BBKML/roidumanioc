<?php

namespace App\Filament\Resources\LessonComments\Pages;

use App\Filament\Resources\LessonComments\LessonCommentResource;
use App\Models\LessonComment;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListLessonComments extends ListRecords
{
    protected static string $resource = LessonCommentResource::class;

    public function getTabs(): array
    {
        return [
            'a_repondre' => Tab::make('À répondre')
                ->badge(LessonComment::awaitingReply()->count() ?: null)->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->awaitingReply()),
            'tous' => Tab::make('Toutes'),
            'masques' => Tab::make('Masquées')->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('hidden_at')),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return LessonComment::awaitingReply()->exists() ? 'a_repondre' : 'tous';
    }
}
