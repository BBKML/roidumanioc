<?php

namespace App\Filament\Resources\CommunityPosts\Pages;

use App\Filament\Resources\CommunityPosts\CommunityPostResource;
use Filament\Resources\Pages\ViewRecord;

class ViewCommunityPost extends ViewRecord
{
    protected static string $resource = CommunityPostResource::class;

    public function getTitle(): string
    {
        return 'Question de '.$this->getRecord()->author_name;
    }

    protected function getHeaderActions(): array
    {
        return [
            CommunityPostResource::hideAction(),
            CommunityPostResource::showAction(),
            CommunityPostResource::deleteAction()->successRedirectUrl(CommunityPostResource::getUrl('index')),
        ];
    }
}
