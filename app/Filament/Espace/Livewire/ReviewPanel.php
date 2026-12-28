<?php

namespace App\Filament\Espace\Livewire;

use App\Actions\SubmitReview;
use App\Enums\ReviewDirection;
use App\Models\Collaboration;
use App\Models\CropOrder;
use App\Models\Review;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Évaluation d'une collaboration terminée ou d'une commande producteur livrée, dans « Mon
 * espace ». Critères selon qui note qui (`ReviewDirection::criteria()`) ; toute la règle
 * (une fois par partie, immuable, clés de critères filtrées) reste dans `SubmitReview`.
 */
class ReviewPanel extends Component implements HasSchemas
{
    use AuthorizesRequests;
    use InteractsWithSchemas;

    public Collaboration|CropOrder $subject;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(Collaboration|CropOrder $subject): void
    {
        $this->subject = $subject;

        $this->form->fill([
            'rating' => 5,
            'criteria' => array_fill_keys(array_keys($this->direction()->criteria()), 5),
        ]);
    }

    private function direction(): ReviewDirection
    {
        return $this->subject->isProducer(Auth::user())
            ? ReviewDirection::ProducteurVersAcheteur
            : ReviewDirection::AcheteurVersProducteur;
    }

    /** @return array<int, string> */
    private static function stars(): array
    {
        return [5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★'];
    }

    public function form(Schema $schema): Schema
    {
        $criteria = [];
        foreach ($this->direction()->criteria() as $key => $label) {
            $criteria[] = ToggleButtons::make("criteria.$key")
                ->label($label)
                ->options(array_map(fn ($n) => (string) $n, array_combine([1, 2, 3, 4, 5], [1, 2, 3, 4, 5])))
                ->inline()
                ->grouped()
                ->required();
        }

        return $schema
            ->statePath('data')
            ->components([
                ToggleButtons::make('rating')
                    ->label('Note globale')
                    ->options(self::stars())
                    ->colors(array_fill_keys(array_keys(self::stars()), 'warning'))
                    ->inline()
                    ->required(),
                Grid::make(['default' => 1, 'md' => 2])->schema($criteria),
                Textarea::make('comment')
                    ->label('Commentaire (facultatif)')
                    ->placeholder('Votre expérience…')
                    ->rows(3)
                    ->maxLength(1000),
            ]);
    }

    public function submit(): void
    {
        $this->authorize('create', [Review::class, $this->subject]);

        $data = $this->form->getState();

        try {
            app(SubmitReview::class)->handle(
                Auth::user(),
                $this->subject,
                (int) $data['rating'],
                array_map('intval', $data['criteria'] ?? []),
                filled($data['comment'] ?? null) ? $data['comment'] : null,
            );
        } catch (ValidationException $e) {
            Notification::make()->title($e->validator->errors()->first())->danger()->send();

            return;
        }

        Notification::make()->title('Merci pour votre évaluation !')->success()->send();
    }

    public function render()
    {
        $user = Auth::user();

        return view('filament.espace.livewire.review-panel', [
            'canReview' => $this->subject->canBeReviewedBy($user),
            'myReview' => $this->subject->reviews()->where('rater_id', $user->id)->first(),
            'theirReview' => $this->subject->reviews()->where('rater_id', '!=', $user->id)->first(),
            'criteriaLabels' => $this->direction()->criteria(),
        ]);
    }
}
