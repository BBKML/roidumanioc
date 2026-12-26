<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Models\Testimonial;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTestimonials extends ManageRecords
{
    protected static string $resource = TestimonialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->icon('heroicon-m-plus')
                // Nouvel élément = fin de liste (ordre d'affichage sur le site).
                ->mutateDataUsing(fn (array $data): array => $data + ['position' => (int) Testimonial::max('position') + 1])
                ->createAnother(false),
        ];
    }
}
