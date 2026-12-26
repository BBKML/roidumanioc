<?php

namespace App\Filament\Resources\Reviews\Pages;

use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Review;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListReviews extends ListRecords
{
    protected static string $resource = ReviewResource::class;

    public function getTabs(): array
    {
        return [
            'tous' => Tab::make('Tous'),
            'visibles' => Tab::make('Visibles')->modifyQueryUsing(fn (Builder $query) => $query->whereNull('hidden_at')),
            'masques' => Tab::make('Masqués')
                ->badge(Review::whereNotNull('hidden_at')->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('hidden_at')),
        ];
    }
}
