<x-mail::message>
# {{ $lessons->count() > 1 ? 'Nouvelles leçons disponibles' : 'Nouvelle leçon disponible' }}

Bonjour {{ $user->name }},

@if ($lessons->count() > 1)
De nouvelles leçons de **{{ $formation->title }}** sont ouvertes pour vous :
@else
Une nouvelle leçon de **{{ $formation->title }}** est ouverte pour vous :
@endif

@foreach ($lessons as $lesson)
- {{ $lesson->title }}
@endforeach

<x-mail::button :url="\App\Filament\Espace\Pages\CoursePlayer::getUrl(['formation' => $formation, 'lecon' => $lessons->first()->id])">
Continuer ma formation
</x-mail::button>

Bonne formation,<br>
L'équipe du Roi du Manioc
</x-mail::message>
