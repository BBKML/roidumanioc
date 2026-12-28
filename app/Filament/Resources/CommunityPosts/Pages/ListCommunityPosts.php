<?php

namespace App\Filament\Resources\CommunityPosts\Pages;

use App\Enums\PostStatus;
use App\Filament\Resources\CommunityPosts\CommunityPostResource;
use App\Models\CommunityPost;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCommunityPosts extends ListRecords
{
    protected static string $resource = CommunityPostResource::class;

    public function getTabs(): array
    {
        $tabs = ['tous' => Tab::make('Toutes')];

        foreach ([PostStatus::Signale, PostStatus::Visible, PostStatus::Masque] as $status) {
            $count = CommunityPost::where('status', $status)->count();
            $tabs[$status->value] = Tab::make($status->label())
                ->badge($status === PostStatus::Signale ? ($count ?: null) : null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tabs;
    }
}
