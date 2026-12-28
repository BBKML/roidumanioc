<?php

namespace App\Filament\Resources\RegistrationForms\Pages\Concerns;

use App\Filament\Resources\RegistrationForms\Schemas\RegistrationFormForm;
use App\Models\RegistrationForm;
use Filament\Actions\Action;
use Filament\Support\Enums\Width;
use Illuminate\Support\ViewErrorBag;

/**
 * Aperçu de la page publique à partir de ce qui est en cours de saisie (même si rien n'est
 * encore enregistré) : réutilise le vrai gabarit public, formulaire désarmé (`preview`).
 */
trait PreviewsRegistrationForm
{
    protected function previewAction(): Action
    {
        return Action::make('preview')
            ->label('Aperçu')
            ->icon('heroicon-m-eye')
            ->color('gray')
            ->modalHeading('Aperçu de la page publique')
            ->modalWidth(Width::SevenExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Fermer')
            ->modalContent(fn () => view('filament.registration-forms.preview', ['html' => $this->previewHtml()]));
    }

    public function previewHtml(): string
    {
        $state = RegistrationFormForm::toText($this->form->getRawState());
        $record = $this->getRecord();

        // L'affiche n'est servie que pour un formulaire enregistré (route par lien public).
        $cover = $state['cover_image_path'] ?? null;
        $cover = is_array($cover) ? reset($cover) : $cover;
        $savedCover = $record instanceof RegistrationForm && is_string($cover) && $cover === $record->cover_image_path;

        $draft = new RegistrationForm([
            'title' => filled($state['title'] ?? null) ? $state['title'] : 'Titre de la formation',
            'slug' => $record instanceof RegistrationForm ? $record->slug : 'apercu',
            'subtitle' => $state['subtitle'] ?? null,
            'cover_image_path' => $savedCover ? $cover : null,
            'whatsapp_number' => $state['whatsapp_number'] ?? null,
            'intro' => $state['intro'] ?? null,
            'objectives' => $state['objectives'] ?? null,
            'schedule_info' => $state['schedule_info'] ?? null,
            'program' => $state['program'] ?? null,
            'certifications' => $state['certifications'] ?? null,
            'price_amount' => $state['price_amount'] ?? null,
            'price_note' => $state['price_note'] ?? null,
            'payment_methods' => $state['payment_methods'] ?? null,
            'early_bird_deadline' => blank($state['early_bird_deadline'] ?? null) ? null : $state['early_bird_deadline'],
            'deposit_amount' => $state['deposit_amount'] ?? null,
            'deposit_note' => $state['deposit_note'] ?? null,
        ]);

        return view('public.registration-form', [
            'form' => $draft,
            'preview' => true,
            'errors' => new ViewErrorBag,
        ])->render();
    }
}
