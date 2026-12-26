<?php

namespace App\Filament\Resources\Activities\Pages;

use App\Filament\Resources\Activities\ActivityResource;
use Filament\Resources\Pages\ListRecords;

class ListActivities extends ListRecords
{
    protected static string $resource = ActivityResource::class;

    public function getSubheading(): ?string
    {
        return 'Trace des actions sensibles : paiements confirmés ou refusés, changements de rôle, suspensions, accès donnés à la main, litiges.';
    }
}
